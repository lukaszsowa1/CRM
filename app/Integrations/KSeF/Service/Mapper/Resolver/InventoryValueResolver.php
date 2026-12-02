<?php

/**
 * KSeF Inventory Value Resolver class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Mapper\Resolver;

use App\Fields\Currency;
use App\Integrations\KSeF\Model\Mapper\Pair;
use App\Json;

class InventoryValueResolver implements ValueResolverInterface
{
	private ValueResolverRegistry $registry;

	public function supports(Pair $pair, array|\Vtiger_Record_Model|null $data): bool
	{
		return \is_array($data);
	}

	public function resolve(
		Pair $pair,
		array|\Vtiger_Record_Model|null $data,
		ValueResolverRegistry $registry
	): mixed {
		$this->registry = $registry;

		$moduleName = $registry->getMapper()->getRecord()->getModuleName();
		$inventory = \Vtiger_Inventory_Model::getInstance($moduleName);

		if (($fn = $pair->getField()) && method_exists($this, $fn)) {
			return $this->{$fn}($data, $pair);
		}

		$fieldModel = $inventory->getField($pair->getInventoryField() ?? '');
		if (!$fieldModel) {
			return $data[$pair->getInventoryField()] ?? null;
		}

		$value = $data[$fieldModel->getName()] ?? null;

		return match ($fieldModel->getType()) {
			'Currency' => $value ? Currency::getById((int) $value)['currency_code'] : 'PLN',
			'Name' => $fieldModel->getDisplayValue($value, $data, true),
			default => $value,
		};
	}

	private function getTaxPercent(array $data)
	{
		$calculator = $this->registry->getMapper()->getCalculator();

		return $calculator->getTaxPercent($data);
	}

	/**
	 * Get currency rate from inventory data.
	 *
	 * @param array $data
	 *
	 * @return float|null Null if currency is PLN or not set
	 */
	private function getCurrencyRate(array $data): ?float
	{
		$currencyRate = null;
		$currencyId = $data['currency'] ?? null;
		if ($currencyId && 'PLN' !== (Currency::getById($currencyId)['currency_code'] ?? null)) {
			$currencyParams = $data['currencyparam'] ?? '[]';
			$currencyRate = Json::decode($currencyParams)[$currencyId]['value'] ?? null;
		}

		return $currencyRate;
	}

	private function getP131(): float
	{
		return $this->registry->getMapper()->getCalculator()->computeP13(23);
	}

	private function getP132(): float
	{
		return $this->registry->getMapper()->getCalculator()->computeP13(8);
	}

	private function getP133(): float
	{
		return $this->registry->getMapper()->getCalculator()->computeP13(5);
	}

	private function getP141(): float
	{
		return $this->registry->getMapper()->getCalculator()->computeP14(23);
	}

	private function getP142(): float
	{
		return $this->registry->getMapper()->getCalculator()->computeP14(8);
	}

	private function getP143(): float
	{
		return $this->registry->getMapper()->getCalculator()->computeP14(5);
	}

	private function getP141W(): float
	{
		return $this->registry->getMapper()->getCalculator()->computeP14W(23);
	}

	private function getP142W(): float
	{
		return $this->registry->getMapper()->getCalculator()->computeP14W(8);
	}

	private function getP143W(): float
	{
		return $this->registry->getMapper()->getCalculator()->computeP14W(5);
	}

	private function getDisplayValue(array $data, Pair $pair): ?string
	{
		$invField = $pair->getInventoryField();
		$value = $data[$invField] ?? '';
		$moduleName = $this->registry->getMapper()->getRecord()->getModuleName();
		$inventoryModel = \Vtiger_Inventory_Model::getInstance($moduleName);

		return $inventoryModel->getField($invField)?->getDisplayValue($value, $data, true);
	}

	private function getSummary(array $data, Pair $pair): float|int|null
	{
		$data = $data ?: $this->registry->getMapper()->getRecord()->getInventoryData();
		$invField = $pair->getInventoryField();
		$moduleName = $this->registry->getMapper()->getRecord()->getModuleName();
		$inventoryModel = \Vtiger_Inventory_Model::getInstance($moduleName);

		return $inventoryModel->getField($invField)?->getSummaryValuesFromData($data);
	}
}
