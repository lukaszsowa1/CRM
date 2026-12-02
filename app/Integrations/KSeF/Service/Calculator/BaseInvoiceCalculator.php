<?php

/**
 * KSeF Invoice Calculator class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Calculator;

use App\Db;
use App\Exceptions\NoPermittedToRecord;
use App\Exceptions\NotAllowedMethod;
use App\Fields\Currency;
use App\Integrations\KSeF\Exception\KSeFMapperException;
use App\Json;
use App\QueryGenerator;
use App\Record;
use App\Relation;

class BaseInvoiceCalculator
{
	protected readonly \Vtiger_Record_Model $recordModel;
	protected readonly \Vtiger_Inventory_Model $inventoryModel;

	/** @var array<string, float|null> */
	protected array $prepaymentSumsByOrder = [];

	public function __construct(\Vtiger_Record_Model $recordModel)
	{
		$this->recordModel = $recordModel;
		$this->inventoryModel = \Vtiger_Inventory_Model::getInstance($recordModel->getModuleName());
	}

	/**
	 * Compute value for P_13_X (net amount for specific tax rate).
	 *
	 * @param int $taxRate
	 */
	public function computeP13(int $taxRate): float
	{
		return $this->computeNetAmountByTaxRate($taxRate);
	}

	/**
	 * Compute value for P_14_X (TAX amount for specific tax rate).
	 *
	 * @param int $taxRate
	 */
	public function computeP14(int $taxRate): float
	{
		return $this->computeTaxAmountByTaxRate($taxRate);
	}

	/**
	 * Compute value for P_15.
	 */
	public function computeP15(): float
	{
		return $this->computeGrossAmount();
	}

	/**
	 * Compute value for P_14_X (TAX amount for specific tax rate).
	 *
	 * @param int $taxRate
	 */
	public function computeP14W(int $taxRate): float
	{
		$invData = $this->recordModel->getInventoryData();
		$currencyRate = $this->getCurrencyRate(current($invData)) ?? 1.0;
		$taxAmount = $this->computeP14($taxRate);

		return round($taxAmount * $currencyRate, 2);
	}

	/**
	 * Get tax percent from inventory row.
	 *
	 * @param array $data
	 */
	public function getTaxPercent(array $data): ?float
	{
		$taxPercent = $data['tax_percent'] ?? null;
		if (null === $taxPercent) {
			$taxParam = Json::decode($data['taxparam'] ?? '[]');
			if ($taxParam) {
				$type = $taxParam['aggregationType'];
				if (\is_array($type)) {
					throw new KSeFMapperException('Not support multi aggregation in TAX.');
				}
				$taxPercent = (float) $taxParam["{$type}Tax"];
			}
		} else {
			$taxPercent = (float) $taxPercent;
		}

		return $taxPercent;
	}

	/**
	 * Get Tax amount for specific tax rate according to invoice type.
	 *
	 * @param int $taxRate
	 */
	public function computeTaxAmountByTaxRate(int $taxRate): float
	{
		$type = $this->getInvoiceType();
		$invData = $this->recordModel->getInventoryData();
		$totalSumByRate = $this->getSummaryByTaxRate($invData, $taxRate);

		if (null === $totalSumByRate) {
			return 0.0;
		}

		return match ($type) {
			'PLL_ZAL', 'PLL_ROZ' => ($grossForRate = $this->computeGrossAmountByTaxRate($taxRate)) == 0.0
				? 0.0
				: round(($grossForRate / (1 + $taxRate / 100)) * $taxRate / 100, 2),
			default => (float) $totalSumByRate['tax']
		};
	}

	/**
	 * Get net amount for specific tax rate according to invoice type.
	 *
	 * @param int $taxRate
	 */
	public function computeNetAmountByTaxRate(int $taxRate): float
	{
		$type = $this->getInvoiceType();
		$invData = $this->recordModel->getInventoryData();
		$totalSumByRate = $this->getSummaryByTaxRate($invData, $taxRate);

		if (null === $totalSumByRate) {
			return 0.0;
		}

		return match ($type) {
			'PLL_ZAL' => $this->calculateZalNetAmountByTaxRate($totalSumByRate, $taxRate),
			'PLL_ROZ' => $this->calculateRozNetAmountByTaxRate($totalSumByRate, $taxRate),
			default => $totalSumByRate['net']
		};
	}

	/**
	 * Get gross amount for specific tax rate according to invoice type.
	 *
	 * @param int $taxRate
	 */
	public function computeGrossAmountByTaxRate(int $taxRate): float
	{
		$type = $this->getInvoiceType();
		$invData = $this->recordModel->getInventoryData();
		$totalSumByRate = $this->getSummaryByTaxRate($invData, $taxRate);

		if (null === $totalSumByRate) {
			return 0.0;
		}

		return match ($type) {
			'PLL_ZAL' => $this->calculateZalGrossAmountByTaxRate($totalSumByRate, $taxRate),
			'PLL_ROZ' => $this->calculateRozGrossAmountByTaxRate($totalSumByRate, $taxRate),
			default => $totalSumByRate['gross']
		};
	}

	/**
	 * Total gross amount.
	 * For advance payments — gross advance payment amount.
	 * For settlement invoices — amount remaining due.
	 * For correction invoices — correction of the amount stated on the corrected invoice.
	 */
	public function computeGrossAmount(): float
	{
		$type = $this->getInvoiceType();

		return match ($type) {
			'PLL_ZAL' => (float) $this->recordModel->get('prepayment'),
			'PLL_ROZ' => $this->calculateRozGrossAmount(),
			default => $this->getGrossSummary()
		};
	}

	/**
	 * Total amount - net price before discounts.
	 */
	public function computeNetAmount(): float
	{
		$type = $this->getInvoiceType();

		return match ($type) {
			'PLL_ZAL' => $this->calculateZalNetAmount(),
			'PLL_ROZ' => $this->calculateRozNetAmount(),
			default => $this->getNetSummary()
		};
	}

	/**
	 * Get prepayment sum for related record (with cache).
	 *
	 * @param int $proformaId
	 */
	public function getPrepaymentSumForOrder(int $proformaId): float
	{
		if (!isset($this->prepaymentSumsByOrder[$proformaId])) {
			$this->prepaymentSumsByOrder[$proformaId] = $this->calculatePrepaymentSum($proformaId);
		}
		return $this->prepaymentSumsByOrder[$proformaId];
	}

	/**
	 * Get prepayment IDs.
	 *
	 * @param int|null $proformaId
	 *
	 * @return array<int>
	 */
	public function getPrepayments(?int $proformaId = null): array
	{
		if (null === $proformaId) {
			$proformaId = $this->getProformaId();
		}
		// Get prepayments from proforma invoice.
		$proforma = \Vtiger_Record_Model::getInstanceById($proformaId);
		$relId = Relation::getRelationId($proforma->getModuleName(), 'FInvoice', 'finvoiceproformaid');
		$relationModel = \Vtiger_Relation_Model::getInstanceById($relId);
		$relationModel->setParentRecord($proforma);
		$queryGenerator = $relationModel->getQuery()
			->clearFields()
			->setFields(['id'])
			->addCondition('type_ksef', 'PLL_ZAL', 'e')
			->addCondition('finvoice_status', 'PLL_ACCEPTED', 'e');
		$prepaymentIds = $queryGenerator->createQuery()->column();

		// Get Correction Invoices.
		$queryGenerator = (new QueryGenerator(\FCorectingInvoice::class));
		$queryGenerator->setFields(['id', 'finvoiceid'])
			->addCondition('finvoiceid', $prepaymentIds, 'eid')
			->addCondition('fcorectinginvoice_status', 'PLL_ACCEPTED', 'e')
			->setOrder('createdtime', Db::DESC);

		$dataReader = $queryGenerator->createQuery()->createCommand()->query();

		$prepaymentIds = array_combine($prepaymentIds, $prepaymentIds);
		while ($row = $dataReader->read()) {
			['id' => $cid, 'finvoiceid' => $iId] = $row;
			if (isset($prepaymentIds[$iId])) {
				unset($prepaymentIds[$iId]);
				$prepaymentIds[$cid] = $cid;
			}
		}
		$dataReader->close();

		return $prepaymentIds;
	}

	/**
	 * Get invoice type.
	 *
	 * @return string|null
	 */
	protected function getInvoiceType(): ?string
	{
		return $this->recordModel->get('type_ksef');
	}

	/**
	 * Get currency rate from inventory row data.
	 *
	 * @param array $data
	 */
	protected function getCurrencyRate(array $data): ?float
	{
		$currencyId = $data['currency'] ?? null;
		if (!$currencyId || 'PLN' === (Currency::getById((int) $currencyId)['currency_code'] ?? null)) {
			return null;
		}

		$currencyParams = $data['currencyparam'] ?? '[]';
		$decoded = Json::decode($currencyParams) ?: [];
		$currencyRate = $decoded[$currencyId]['value'] ?? null;

		return $currencyRate ? (float) $currencyRate : null;
	}

	/**
	 * Summarize inventory by tax rate.
	 *
	 * @param array $inventoryData
	 * @param ?int  $taxRate
	 */
	protected function getSummaryByTaxRate(array $inventoryData, ?int $taxRate = null): ?array
	{
		$summary = [];
		foreach ($inventoryData as $item) {
			$taxPercent = $this->getTaxPercent($item);
			$taxKey = null === $taxPercent ? 0 : (int) $taxPercent;

			if (!isset($summary[$taxKey])) {
				$summary[$taxKey] = ['net' => 0.0, 'gross' => 0.0, 'tax' => 0.0];
			}

			$summary[$taxKey]['net'] += (float) ($item['net'] ?? 0);
			$summary[$taxKey]['gross'] += (float) ($item['gross'] ?? 0);
			$summary[$taxKey]['tax'] += (float) ($item['tax'] ?? 0);
		}

		if (null === $taxRate) {
			return $summary;
		}

		return $summary[$taxRate] ?? null;
	}

	protected function calculateZalNetAmount(): float
	{
		$sum = 0.0;
		foreach ($this->getSummaryByTaxRate($this->recordModel->getInventoryData()) as $taxRate => $rateSummary) {
			$sum += $this->computeNetAmountByTaxRate((int) $taxRate);
		}

		return $sum;
	}

	/**
	 * Calculate Net amount by tax rate for ZAL (prepayment) type.
	 *
	 * @param array $totalSumByRate
	 * @param int   $taxRate
	 */
	protected function calculateZalNetAmountByTaxRate(array $totalSumByRate, int $taxRate): float
	{
		$gross = (float) $this->getGrossSummary();
		if ($gross <= 0.0) {
			return 0.0;
		}

		$proportion = $totalSumByRate['gross'] / $gross;
		$prepayment = (float) $this->recordModel->get('prepayment');
		$prepaymentGrossForRate = round($prepayment * $proportion, 2);

		if (0 === $taxRate) {
			return round($prepaymentGrossForRate, 2);
		}

		return round($prepaymentGrossForRate / (1 + ($taxRate / 100)), 2);
	}

	/**
	 * Calculate Gross amount by tax rate for ZAL (prepayment) type.
	 *
	 * @param array $totalSumByRate
	 * @param int   $taxRate
	 */
	protected function calculateZalGrossAmountByTaxRate(array $totalSumByRate, int $taxRate): float
	{
		$gross = (float) $this->getGrossSummary();
		if ($gross <= 0.0) {
			return 0.0;
		}

		$proportion = $totalSumByRate['gross'] / $gross;
		$prepayment = (float) $this->recordModel->get('prepayment');

		return round($prepayment * $proportion, 2);
	}

	/**
	 * Calculate Net amount by tax rate for ROZ (settlement) type.
	 *
	 * @param array $totalSumByRate
	 * @param int   $taxRate
	 */
	protected function calculateRozNetAmountByTaxRate(array $totalSumByRate, int $taxRate): float
	{
		$proformaId = $this->getProformaId();
		if (!$proformaId || !Record::isExists($proformaId)) {
			return 0.0;
		}

		$prepaymentSum = $this->getPrepaymentSumForOrder($proformaId);
		$gross = (float) $this->getGrossSummary();
		if ($gross <= 0.0) {
			return 0.0;
		}

		$toPay = round($gross - $prepaymentSum, 2);
		$proportion = $totalSumByRate['gross'] / $gross;
		$grossForRate = round($toPay * $proportion, 2);

		if (0 === $taxRate) {
			return $grossForRate;
		}

		return round($grossForRate / (1 + $taxRate / 100), 2);
	}

	/**
	 * Calculate Gross amount by tax rate for ROZ (settlement) type.
	 *
	 * @param array $totalSumByRate
	 * @param int   $taxRate
	 */
	protected function calculateRozGrossAmountByTaxRate(array $totalSumByRate, int $taxRate): float
	{
		$proformaId = $this->getProformaId();
		if (!$proformaId || !Record::isExists($proformaId)) {
			return 0.0;
		}

		$prepaymentSum = $this->getPrepaymentSumForOrder($proformaId);
		$gross = (float) $this->getGrossSummary();
		if ($gross <= 0.0) {
			return 0.0;
		}

		$toPay = round($gross - $prepaymentSum, 2);
		$proportion = $totalSumByRate['gross'] / $gross;

		return round($toPay * $proportion, 2);
	}

	/**
	 * Calculate Gross for ROZ.
	 */
	protected function calculateRozGrossAmount(): float
	{
		$proformaId = $this->getProformaId();
		if (!$proformaId || !Record::isExists($proformaId)) {
			return 0.0;
		}

		$prepaymentSum = $this->getPrepaymentSumForOrder($proformaId);
		$gross = $this->getGrossSummary();

		return round($gross - $prepaymentSum, 2);
	}

	/**
	 * Gets proforma ID.
	 *
	 * @return int
	 */
	protected function getProformaId(): int
	{
		return (int) $this->recordModel->get('finvoiceproformaid');
	}

	/**
	 * Calculate Net for ROZ.
	 */
	protected function calculateRozNetAmount(): float
	{
		$grossSummary = (float) $this->getGrossSummary();
		if ($grossSummary <= 0.0) {
			return 0.0;
		}

		$remainingGross = $this->calculateRozGrossAmount();
		if ($remainingGross <= 0.0) {
			return 0.0;
		}

		$remainingNet = 0.0;
		foreach ($this->getSummaryByTaxRate($this->recordModel->getInventoryData()) as $taxRate => $rateSummary) {
			$rateGross = (float) ($rateSummary['gross'] ?? 0.0);
			if ($rateGross <= 0.0) {
				continue;
			}

			$proportion = $rateGross / $grossSummary;
			$remainingGrossForRate = round($remainingGross * $proportion, 2);

			if (0 === (int) $taxRate) {
				$remainingNet += $remainingGrossForRate;
				continue;
			}

			$remainingNet += round($remainingGrossForRate / (1 + ((int) $taxRate / 100)), 2);
		}

		return round($remainingNet, 2);
	}

	/**
	 * Get cached gross summary from inventory.
	 */
	protected function getGrossSummary(): ?float
	{
		return $this->inventoryModel->getField('gross')?->getSummaryValuesFromData(
			$this->recordModel->getInventoryData()
		);
	}

	/**
	 * Get cached total summary from inventory.
	 */
	protected function getNetSummary(): ?float
	{
		return $this->inventoryModel->getField('net')?->getSummaryValuesFromData(
			$this->recordModel->getInventoryData()
		);
	}

	/**
	 * Calculate prepayment sum for proforma invoice.
	 *
	 * @param int $proformaId
	 */
	protected function calculatePrepaymentSum(int $proformaId): float
	{
		$sum = 0.0;
		$prepaymentIds = $this->getPrepayments($proformaId);
		foreach ($prepaymentIds as $prepaymentId) {
			$prepaymentSum = (float) \Vtiger_Record_Model::getInstanceById($prepaymentId)->get('prepayment');
			$sum += $prepaymentSum;
		}

		return $sum;
	}
}
