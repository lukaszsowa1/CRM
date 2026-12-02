<?php

/**
 * Mail server save action file.
 *
 * @package Settings.Action
 *
 * @copyright YetiForce S.A.
 * @license YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

use App\Exceptions\AppException;
use App\Exceptions\IllegalValue;
use App\Request;

/**
 * Mail server save action class.
 */
class Settings_MailServers_SaveAjax_Action extends Settings_Vtiger_Save_Action
{
	/** {@inheritdoc} */
	public function __construct()
	{
		parent::__construct();
		$this->exposeMethod('save');
		$this->exposeMethod('preSaveValidation');
	}

	/**
	 * PreSave validation function.
	 *
	 * @param Request $request
	 *
	 * @return void
	 */
	public function preSaveValidation(Request $request)
	{
		$response = new Vtiger_Response();

		try {
			$recordModel = $this->getRecordModelFromRequest($request);
			$response->setResult($recordModel->validate());
		} catch (IllegalValue $e) {
			$result[] = [
				'result' => false,
				'message' => $e->getDisplayMessage(),
			];
			$response->setResult($result);
		}

		$response->emit();
	}

	/**
	 * Save function.
	 *
	 * @param Request $request
	 *
	 * @return void
	 */
	public function save(Request $request)
	{
		try {
			$recordModel = $this->getRecordModelFromRequest($request);
			$recordId = $recordModel->getId();
			$recordModel->save();

			Settings_Vtiger_Tracker_Model::addDetail($recordModel->getPreviousValue(), $recordId ? array_intersect_key($recordModel->getData(), $recordModel->getPreviousValue()) : $recordModel->getData());
			$result = ['success' => true, 'url' => $recordModel->getModule()->getDefaultUrl()];
		} catch (AppException $e) {
			$result = ['success' => false, 'message' => $e->getDisplayMessage()];
		}
		$response = new Vtiger_Response();
		$response->setResult($result);
		$response->emit();
	}

	/**
	 * Function to get the record model based on the request parameters.
	 *
	 * @param Request $request
	 *
	 * @return Settings_MailServers_Record_Model
	 */
	protected function getRecordModelFromRequest(Request $request)
	{
		if ($request->isEmpty('record')) {
			$recordModel = Settings_MailServers_Record_Model::getCleanInstance();
		} else {
			$recordModel = Settings_MailServers_Record_Model::getInstanceById($request->getInteger('record'));
		}
		$recordModel->setDataFromRequest($request);

		return $recordModel;
	}
}
