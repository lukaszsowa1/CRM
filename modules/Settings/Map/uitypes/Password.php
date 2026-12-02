<?php
/**
 * UIType Password field file.
 *
 * @package   Settings.UIType
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Adrian Kon <a.kon@yetiforce.com>
 */

/**
 * UIType Password Field Class.
 */
class Settings_Map_Password_UIType extends Vtiger_Password_UIType
{
	/** {@inheritdoc} */
	public function getActionsUrl(): array
	{
		$fieldModel = $this->getFieldModel();
		return [
			'display' => "index.php?module=Map&parent=Settings&action=Password&mode=getPwd&tab={$fieldModel->get('tab')}&driver={$fieldModel->get('driver')}",
		];
	}
}
