<?php
/**
 * CUSTOM: Accounts list view - loads the script of the "Add record (custom)" button.
 */

/**
 * Accounts list view class.
 */
class Accounts_List_View extends Vtiger_List_View
{
	/** {@inheritdoc} */
	public function getFooterScripts(App\Request $request)
	{
		return array_merge(parent::getFooterScripts($request), $this->checkAndConvertJsScripts([
			'modules.Accounts.resources.MandatoryCreate',
		]));
	}
}
