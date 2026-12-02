<?php

/**
 * KSeF Builder FaRule rule class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Builder\Rules;

use App\Integrations\KSeF\Model\Enum\Type;
use App\Integrations\KSeF\Service\Mapper\MapperService;
use App\Integrations\KSeF\Service\Mapper\Resolver\InventoryValueResolver;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\FaWiersz;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\P_PMarzyGroup;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\P_12;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\P_18;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\RodzajFaktury;

/**
 * KSeF Builder FaRule rule class.
 */
class FaRule implements RuleInterface
{
	/** {@inheritDoc} */
	public function apply(array &$target, MapperService $mapperService): void
	{
		$inventoryData = $mapperService->getRecord()->getInventoryData();
		$target['//Fa/KodWaluty'] = $mapperService->mapField('//Fa/KodWaluty', Type::STRING, current($inventoryData)) ?: 'PLN';

		$target['//Fa/P_1'] = $mapperService->mapField('//Fa/P_1', Type::DATE);
		$target['//Fa/P_1M'] = $mapperService->mapField('//Fa/P_1M', Type::STRING);
		$target['//Fa/P_2'] = $mapperService->mapField('//Fa/P_2', Type::STRING);

		$target['//Fa/P_15'] = $mapperService->mapField('//Fa/P_15', Type::FLOAT);

		$target['//Fa/P_6'] = $mapperService->mapField('//Fa/P_6', Type::DATE);
		$target['okresFa']['//Fa/P_6_Od'] = $mapperService->mapField('//Fa/P_6_Od', Type::DATE);
		$target['okresFa']['//Fa/P_6_Do'] = $mapperService->mapField('//Fa/P_6_Do', Type::DATE);
		$target['//Fa/TP'] = $mapperService->mapField('//Fa/TP', Type::INTEGER);

		$target['//Fa/P_13_1'] = $mapperService->mapField('//Fa/P_13_1', Type::FLOAT, null, InventoryValueResolver::class);
		$target['//Fa/P_14_1'] = $mapperService->mapField('//Fa/P_14_1', Type::FLOAT, null, InventoryValueResolver::class);
		$target['//Fa/P_13_2'] = $mapperService->mapField('//Fa/P_13_2', Type::FLOAT, null, InventoryValueResolver::class);
		$target['//Fa/P_14_2'] = $mapperService->mapField('//Fa/P_14_2', Type::FLOAT, null, InventoryValueResolver::class);
		$target['//Fa/P_13_3'] = $mapperService->mapField('//Fa/P_13_3', Type::FLOAT, null, InventoryValueResolver::class);
		$target['//Fa/P_14_3'] = $mapperService->mapField('//Fa/P_14_3', Type::FLOAT, null, InventoryValueResolver::class);
		if ('PLN' !== $target['//Fa/KodWaluty']) {
			$target['//Fa/P_14_1W'] = $mapperService->mapField('//Fa/P_14_1W', Type::FLOAT, null, InventoryValueResolver::class);
			$target['//Fa/P_14_2W'] = $mapperService->mapField('//Fa/P_14_2W', Type::FLOAT, null, InventoryValueResolver::class);
			$target['//Fa/P_14_3W'] = $mapperService->mapField('//Fa/P_14_3W', Type::FLOAT, null, InventoryValueResolver::class);
		}

		// Correcting Invoices are not supported by 0% tax yet.
		if (\FCorectingInvoice::class !== $mapperService->getRecord()->getModuleName()) {
			$target['//Fa/P_13_6_1'] = $this->getTotalExempt($target, P_12::Tax0Kr);
			$target['//Fa/P_13_6_2'] = $this->getTotalExempt($target, P_12::Tax0Wdt);
			$target['//Fa/P_13_6_3'] = $this->getTotalExempt($target, P_12::Tax0Ex);
			$target['//Fa/P_13_7'] = $this->getTotalExempt($target, P_12::Zw);
			$target['//Fa/P_13_8'] = $this->getTotalExempt($target, P_12::NpI);
			$target['//Fa/P_13_9'] = $this->getTotalExempt($target, P_12::NpII);
		}

		$target['//Fa/P_13_10'] = (P_18::OdwrotneObciazenie === $target['fa_adnotacje']?->p_18)
			? $target['//Fa/P_15']
			: null;
		$target['//Fa/P_13_11'] = ($target['fa_adnotacje']?->pMarzy?->p_PMarzyGroup instanceof P_PMarzyGroup)
			? $target['//Fa/P_15']
			: null;

		if (RodzajFaktury::Zal === $target['//Fa/RodzajFaktury']) {
			$target['fa_kursWalutyZ'] = $mapperService->mapField('//Fa/KursWalutyZ', Type::FLOAT, current($inventoryData));
		}
	}

	private function getTotalExempt(array $target, P_12 $taxType): ?float
	{
		$total = 0.00;
		$exists = false;

		/** @var FaWiersz $row */
		foreach ($target['faWiersz'] ?? [] as $row) {
			if ($taxType === $row->p_12) {
				$exists = true;
				$total += (float) $row->p_11->value;
			}
		}

		return $exists ? round($total, 2) : null;
	}
}
