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

class CorrectingInvoiceCalculator extends BaseInvoiceCalculator
{
	private ?BaseInvoiceCalculator $orgInvoiceCalculator = null;

	public function __construct(\Vtiger_Record_Model $recordModel, ?BaseInvoiceCalculator $orgInvoiceCalculator = null)
	{
		parent::__construct($recordModel);
		$this->orgInvoiceCalculator = $orgInvoiceCalculator;
	}

	public function setOrgInvoiceCalculator(BaseInvoiceCalculator $orgInvoiceCalculator): void
	{
		$this->orgInvoiceCalculator = $orgInvoiceCalculator;
	}

	/** {@inheritDoc} */
	public function computeP13(int $taxRate): float
	{
		$org = $this->getOrgInvoiceCalculator()->computeNetAmountByTaxRate($taxRate);
		$corr = $this->computeNetAmountByTaxRate($taxRate);

		return round($corr - $org, 2);
	}

	/** {@inheritDoc} */
	public function computeP14(int $taxRate): float
	{
		$org = $this->getOrgInvoiceCalculator()->computeTaxAmountByTaxRate($taxRate);
		$corr = $this->computeTaxAmountByTaxRate($taxRate);

		return round($corr - $org, 2);
	}

	/** {@inheritDoc} */
	public function computeGrossAmount(): float
	{
		$org = $this->getOrgInvoiceCalculator()->computeGrossAmount();
		$corr = parent::computeGrossAmount();

		return round($corr - $org, 2);
	}

	public function computeNetAmount(): float
	{
		$org = $this->getOrgInvoiceCalculator()->computeNetAmount();
		$corr = parent::computeNetAmount();

		return round($corr - $org, 2);
	}

	/** {@inheritDoc} */
	public function computeP14W(int $taxRate): float
	{
		$org = $this->getOrgInvoiceCalculator()->computeP14W($taxRate);

		$invData = $this->recordModel->getInventoryData();
		$currencyRate = $this->getCurrencyRate(current($invData)) ?? 1.0;
		$taxAmount = $this->computeTaxAmountByTaxRate($taxRate);
		$curr = round($taxAmount * $currencyRate, 2);

		return round($curr - $org, 2);
	}

	private function getOrgInvoiceCalculator(): BaseInvoiceCalculator
	{
		if (null === $this->orgInvoiceCalculator) {
			throw new \LogicException('Original invoice calculator has not been initialized.');
		}

		return $this->orgInvoiceCalculator;
	}
}
