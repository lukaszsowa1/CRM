<?php

/**
 * KSeF Full Name of company Value Resolver class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Mapper\Resolver;

use App\Integrations\KSeF\Model\Mapper\Pair;
use App\Json;

class NameValueResolver implements ValueResolverInterface
{
	public function supports(Pair $pair, array|\Vtiger_Record_Model|null $data): bool
	{
		return false;
	}

	public function resolve(
		Pair $pair,
		array|\Vtiger_Record_Model|null $data,
		ValueResolverRegistry $registry
	): string {
		$keys = ['name', 'surname', 'company'];

		extract(array_merge(array_fill_keys($keys, null), Json::decode($pair->getField()) ?: []));

		foreach ($keys as $key) {
			$fieldName = ${$key};
			if ($fieldName) {
				$newPair = clone $pair;
				$newPair->setField($fieldName);
				${$key} = trim((string) $registry->resolve($newPair, $data));
			}
		}

		$parts[] = $name . ' ' . $surname;
		$parts[] = $company;

		$parts = array_map('trim', $parts);
		$parts = array_filter($parts);

		return implode(', ', $parts);
	}
}
