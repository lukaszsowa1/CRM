<?php

/**
 * Settings OSSMailView index view class.
 *
 * @copyright YetiForce S.A.
 * @license YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 */
class Settings_OSSMailView_Index_View extends Settings_Vtiger_Index_View
{
	public function process(App\Request $request)
	{
		$moduleName = $request->getModule();

		$viewer = $this->getViewer($request);
		$viewer->assign('MODULENAME', $moduleName);
		echo $viewer->view('index.tpl', $moduleName, true);
	}
}
