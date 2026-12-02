<?php
/**
 * Mailbox password uitype file.
 *
 * @package UIType
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
/**
 * Mailbox password uitype class.
 */
class OSSMailScanner_Password_UIType extends Vtiger_Password_UIType
{
	/** {@inheritdoc} */
	public function getDBValue($value, $recordModel = false)
	{
		$encryptInstance = \App\Encryption::getInstance();
		if ($encryptInstance->isActive()) {
			$value = $encryptInstance->encrypt($value);
		}

		return $value;
	}
}
