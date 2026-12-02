<?php

/**
 * KSeF Reader Summary Rule class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Reader\RecordBuilder\Rules;

use App\Integrations\KSeF\Service\Reader\RecordBuilder\AbstractRecordBuilder;

/**
 * KSeF Reader Summary Rule class.
 */
final class SummaryRule implements RuleInterface
{
	private AbstractRecordBuilder $builder;

	/** {@inheritDoc} */
	public function __construct(AbstractRecordBuilder $builder)
	{
		$this->builder = $builder;
	}

	/** {@inheritDoc} */
	public function apply(
		\Vtiger_Record_Model $record,
		array $context = [],
	): void {
		$grossSum = $this->builder->getOptionalDecimal('//Fa/P_15') ?? 0.0;
		$this->builder->setFieldIfMapped($record, '//Fa/P_15', $grossSum);

		$netSum = 0.0;
		$netXMLFields = ['//Fa/P_13_1', '//Fa/P_13_2', '//Fa/P_13_3', '//Fa/P_13_4', '//Fa/P_13_5'];
		foreach ($netXMLFields as $xpath) {
			$netSum += $this->builder->getOptionalDecimal($xpath);
		}
		$this->builder->setFieldIfMapped($record, 'yf_net_sum', round($netSum, 2));
	}
}
