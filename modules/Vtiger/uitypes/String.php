<?php

/**
 * String UIType field file.
 *
 * @package   UIType
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Adrian Kon <a.kon@yetiforce.com>
 */

/**
 * String UIType field class.
 */
class Vtiger_String_UIType extends Vtiger_Base_UIType
{
	/** {@inheritdoc} */
	protected $isResizableColumn = true;

	/** {@inheritdoc} */
	public function getDefaultOperator()
	{
		return 'a';
	}

	/** {@inheritdoc} */
	public function compare($value, $prevValue): bool
	{
		return (string) $value === (string) $prevValue;
	}
}
