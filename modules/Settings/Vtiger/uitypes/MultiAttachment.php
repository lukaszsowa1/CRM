<?php
/**
 * UIType Multi Attachment Field File.
 *
 * @package   UIType
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

/**
 * UIType Multi Attachment Field Class.
 */
class Settings_Vtiger_MultiAttachment_UIType extends Vtiger_MultiAttachment_UIType
{
	public function getFileUrl($key, $record)
	{
		return '';
	}

	/** {@inheritDoc} */
	public function getStorageFileDir(): string
	{
		return static::FILE_ACTION_NAME . DIRECTORY_SEPARATOR . 'Settings';
	}
}
