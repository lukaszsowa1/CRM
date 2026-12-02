<?php

use App\Request;

/**
 * Save action.
 *
 * @package   Actions
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Adrian Kon <a.kon@yetiforce.com>
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
class ReportTemplate_Save_Action extends Vtiger_Save_Action
{
	/** {@inheritdoc} */
	public function getRecordModelFromRequest(Request $request): Vtiger_Record_Model
	{
		parent::getRecordModelFromRequest($request);

		if ($request->has('query')) {
			$this->record->setQueryDataFromRequest($request);
		}

		return $this->record;
	}
}
