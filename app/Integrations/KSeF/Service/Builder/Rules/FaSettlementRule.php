<?php
/**
 * KSeF Builder FaSettlementRule rule class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Builder\Rules;

use App\Integrations\KSeF\Service\Mapper\MapperService;

/**
 * KSeF Builder FaSettlementRule rule class.
 */
class FaSettlementRule implements RuleInterface
{
	/** {@inheritDoc} */
	public function apply(array &$target, MapperService $mapperService): void
	{
		$settlementNode = [];
		/* Not implemented yet */

		$target['fa_rozliczenie'] = $settlementNode;
	}
}
