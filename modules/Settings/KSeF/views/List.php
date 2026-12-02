<?php

/**
 * List View Class for KSeF Settings.
 *
 * @package Settings.View
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

use App\Integrations\KSeF\KSeF;
use App\Request;
use App\Viewer;

class Settings_KSeF_List_View extends Settings_Vtiger_List_View
{
	/** {@inheritdoc} */
	public function initializeListViewContents(Request $request, Viewer $viewer)
	{
		parent::initializeListViewContents($request, $viewer);
		$viewer->assign('KSEF', new KSeF());
	}
}
