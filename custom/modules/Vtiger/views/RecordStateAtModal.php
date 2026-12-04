<?php
/**
 * Custom: okno „Stan rekordu na dzień” (przycisk z ikoną zegara w nagłówku podglądu rekordu).
 * Dostępne w każdym module ze śledzeniem zmian: index.php?module=<Moduł>&view=RecordStateAtModal&record=<id>.
 * Model: Vtiger_RecordStateAt_Model, szablon: custom/layouts/basic/modules/Vtiger/Modals/RecordStateAt.tpl.
 */
class Vtiger_RecordStateAtModal_View extends \App\Controller\Modal
{
	/** {@inheritdoc} */
	public $modalSize = 'modal-xl';

	/** {@inheritdoc} */
	public $showFooter = false;

	/** @var Vtiger_Record_Model */
	protected $recordModel;

	/** {@inheritdoc} */
	public function checkPermission(App\Request $request)
	{
		if ($request->isEmpty('record', true)) {
			throw new \App\Exceptions\NoPermittedToRecord('ERR_NO_PERMISSIONS_FOR_THE_RECORD', 406);
		}
		$this->recordModel = Vtiger_Record_Model::getInstanceById($request->getInteger('record'), $request->getModule());
		if (!Vtiger_RecordStateAt_Model::isAvailable($this->recordModel)) {
			throw new \App\Exceptions\NoPermittedToRecord('ERR_NO_PERMISSIONS_FOR_THE_RECORD', 406);
		}
	}

	/** {@inheritdoc} */
	public function preProcessAjax(App\Request $request)
	{
		$this->modalIcon = 'fas fa-history';
		parent::preProcessAjax($request);
	}

	/** {@inheritdoc} */
	public function getPageTitle(App\Request $request)
	{
		return \App\Language::translate('LBL_RECORD_STATE_AT', $request->getModule()) . ': ' . \App\Purifier::encodeHtml(\App\Purifier::decodeHtml((string) $this->recordModel->getDisplayName()));
	}

	/** {@inheritdoc} */
	public function process(App\Request $request)
	{
		$model = new Vtiger_RecordStateAt_Model($this->recordModel);
		$viewer = $this->getViewer($request);
		$viewer->assign('RECORD', $this->recordModel);
		$viewer->assign('STATE_DATA', $model->getData());
		$labels = [];
		foreach ([
			'notExisted' => 'LBL_RSA_NOT_EXISTED', 'created' => 'LBL_RSA_CREATED', 'diffCount' => 'LBL_RSA_DIFF_COUNT',
			'noDiff' => 'LBL_RSA_NO_DIFF', 'changedLater' => 'LBL_RSA_CHANGED_LATER', 'changedBefore' => 'LBL_RSA_CHANGED_BEFORE',
			'oldest' => 'LBL_RSA_OLDEST_KNOWN', 'now' => 'LBL_RSA_NOW', 'fieldsChanged' => 'LBL_RSA_FIELDS_CHANGED',
			'recordState' => 'LBL_RSA_RECORD_STATE', 'empty' => 'LBL_RSA_EMPTY', 'stateChange' => 'LBL_RSA_STATE_CHANGE',
			'Active' => 'LBL_RSA_STATE_ACTIVE', 'Trash' => 'LBL_RSA_STATE_TRASH', 'Archived' => 'LBL_RSA_STATE_ARCHIVED',
			'fieldCol' => 'LBL_RSA_FIELD', 'thenCol' => 'LBL_RSA_VALUE_THEN', 'nowCol' => 'LBL_RSA_VALUE_NOW',
		] as $key => $label) {
			$labels[$key] = \App\Language::translate($label, $request->getModule());
		}
		$viewer->assign('STATE_LABELS', $labels);
		$viewer->view('Modals/RecordStateAt.tpl', $request->getModule());
	}
}
