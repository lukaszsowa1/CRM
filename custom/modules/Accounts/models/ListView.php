<?php
/* +***********************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is:  vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 * Contributor(s): YetiForce S.A.
 * *********************************************************************************** */

/**
 * CUSTOM: copy of modules/Accounts/models/ListView.php (custom/ takes precedence over modules/).
 * Added: "Add record (custom)" button next to "Add record", see getBasicLinks().
 * When updating YetiForce, compare this file with the original and merge changes.
 */
class Accounts_ListView_Model extends Vtiger_ListView_Model
{
	/**
	 * CUSTOM: adds the "Add record (custom)" button right after the standard "Add record" button.
	 *
	 * @return array
	 */
	public function getBasicLinks()
	{
		$basicLinks = parent::getBasicLinks();
		if ($this->getModule()->isPermitted('CreateView')) {
			$position = 0;
			foreach ($basicLinks as $index => $link) {
				if ('LBL_ADD_RECORD' === ($link['linklabel'] ?? '')) {
					$position = $index + 1;
					break;
				}
			}
			array_splice($basicLinks, $position, 0, [[
				'linktype' => 'LISTVIEWBASIC',
				'linklabel' => 'LBL_ADD_RECORD_CUSTOM',
				'linkclass' => 'btn-outline-primary js-mandatory-create',
				'linkicon' => 'fas fa-plus-circle',
				'showLabel' => 1,
			]]);
		}
		return $basicLinks;
	}

	/** {@inheritdoc} */
	public function getListViewMassActions($linkParams)
	{
		$links = parent::getListViewMassActions($linkParams);
		$moduleModel = $this->getModule();
		$massActionLinks = [];
		if ($moduleModel->isPermitted('MassComposeEmail') && App\Config::main('isActiveSendingMails') && App\Mail::getDefaultSmtp()) {
			$massActionLinks[] = [
				'linktype' => 'LISTVIEWMASSACTION',
				'linklabel' => 'LBL_MASS_SEND_EMAIL',
				'linkurl' => 'javascript:Vtiger_List_Js.triggerSendEmail()',
				'linkicon' => 'fas fa-envelope',
			];
		}
		foreach ($massActionLinks as $massActionLink) {
			$links['LISTVIEWMASSACTION'][] = Vtiger_Link_Model::getInstanceFromValues($massActionLink);
		}
		return $links;
	}
}
