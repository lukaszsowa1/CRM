<?php

namespace App\TextParser;

/**
 * Products table correcting after class.
 *
 * @package TextParser
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mateusz Slominski <m.slominski@yetiforce.com>
 */
class ProductsTableCorrectingAfter extends ProductsTableCorrectingBefore
{
	/** @var string Class name */
	public $name = 'LBL_PRODUCTS_TABLE_CORRECTING_AFTER';

	/** @var mixed Parser type */
	public $type = 'pdf';

	/** {@inheritDoc} */
	protected function getRecordModel(): \Vtiger_Record_Model
	{
		return $this->textParser->recordModel;
	}
}
