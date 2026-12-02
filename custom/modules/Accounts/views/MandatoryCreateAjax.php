<?php
/**
 * CUSTOM: "Add record (custom)" modal - create form with mandatory fields only.
 *
 * URL: index.php?module=Accounts&view=MandatoryCreateAjax
 */

/**
 * Accounts mandatory create modal view class.
 */
class Accounts_MandatoryCreateAjax_View extends Vtiger_QuickCreateAjax_View
{
	/** {@inheritdoc} */
	public function getRecordStructure(): Vtiger_RecordStructure_Model
	{
		return Vtiger_RecordStructure_Model::getInstanceFromRecordModel($this->recordModel, 'MandatoryCreate');
	}

	/** {@inheritdoc} */
	public function postProcessAjax(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$viewer->view('MandatoryCreate.tpl', $request->getModule());
	}
}
