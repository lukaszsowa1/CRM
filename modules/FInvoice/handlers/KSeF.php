<?php

/**
 * FInvoice / FCorrectingInvoice KSeF handler file.
 *
 * @package Handler
 *
 * @copyright	YetiForce S.A.
 * @license		YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author		Michał Stancelewski <m.stancelewski@yetiforce.com>
 * @author		Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

use App\EventHandler;
use App\Integrations\KSeF\Model\Client\InvoiceQueue;
use App\Integrations\KSeF\Model\Enum\Status;
use App\Integrations\KSeF\Service\Invoice\InvoiceService;
use App\Integrations\KSeF\Service\Mapper\MapperService;
use App\Language;

/**
 * FInvoice / FCorrectingInvoice KSeF handler class.
 */
class FInvoice_KSeF_Handler
{
	/**
	 * EditViewChangeValue handler function.
	 *
	 * @param EventHandler $eventHandler
	 */
	public function editViewChangeValue(EventHandler $eventHandler)
	{
		$response = [];
		$recordModel = $eventHandler->getRecordModel();

		$type = $recordModel->get('type_ksef');
		if ('PLL_ZAL' === $type) {
			$response['showFields'][] = 'prepayment';
		} else {
			$response['changeValues'][] = ['fieldName' => 'prepayment', 'value' => 0];
			$response['hideFields'][] = 'prepayment';
		}

		return $response;
	}

	public function vars(string $name, array $params, string $moduleName): ?array
	{
		return EventHandler::EDIT_VIEW_CHANGE_VALUE === $name ? [
			'type_ksef',
		] : null;
	}

	/**
	 * EditViewPreSave handler function.
	 *
	 * @param EventHandler $eventHandler
	 */
	public function editViewPreSave(EventHandler $eventHandler)
	{
		$recordModel = $eventHandler->getRecordModel();
		$response = ['result' => true];
		$hoverField = '';
		$type = $recordModel->get('type_ksef');
		$requiredFields = [
			'multicompanyid' => '',
			'addresslevel5a' => '',
		];

		if ('PLL_ZAL' === $type) {
			$requiredFields['finvoiceproformaid'] = '';
			if (FInvoice::class === $recordModel->getModuleName()) {
				$requiredFields['prepayment'] = '';
			}
		}

		$names = ['first_name_a', 'last_name_a'];
		$hasAllNames = array_filter($names, static fn ($field) => !$recordModel->isEmpty($field));
		if (!$hasAllNames || 2 !== \count($hasAllNames)) {
			$requiredFields['company_name_a'] = '';
		}

		foreach ($requiredFields as $field => &$label) {
			if (!$recordModel->get($field)) {
				$label = $recordModel->getField($field)?->getFullLabelTranslation() ?: $field;
				$hoverField = $field;
			} else {
				unset($requiredFields[$field]);
			}
		}

		if ($requiredFields) {
			$message = Language::translateArgs('LBL_KSEF_FIELDS_REQUIRED', $recordModel->getModuleName(), implode(', ', $requiredFields));
			$response = [
				'result' => false,
				'type' => 'notice',
				'notifyType' => 'notice',
				'message' => $message
			];
		}

		if ($hoverField) {
			$response['hoverField'] = $hoverField;
		}

		return $response;
	}

	/**
	 * InvoiceQueueAfterUpdate handler.
	 * Updates FInvoice / FCorrectingInvoice record with KSeF queue data.
	 *
	 * @param EventHandler $eventHandler
	 *
	 * @return void
	 */
	public function invoiceQueueAfterUpdate(EventHandler $eventHandler): void
	{
		/** @var InvoiceQueue $queueObject */
		$queueObject = $eventHandler->getParams()['queueObject'];

		if ($queueObject && $queueObject->getInvoiceRecordId()) {
			$this->updateRecord($queueObject->getInvoiceRecordId(), $queueObject);
		}
	}

	/**
	 * EntityBeforeSave function.
	 *
	 * @param EventHandler $eventHandler
	 */
	public function entityBeforeSave(EventHandler $eventHandler)
	{
		$recordModel = $eventHandler->getRecordModel();
		$calculationModel = (new MapperService())->buildMapper($recordModel)->getMapper()->getCalculator();

		$fieldModel = $recordModel->getField('sum_gross');
		if ($fieldModel && $fieldModel->isActiveField()) {
			$value = $calculationModel->computeGrossAmount();
			$recordModel->set($fieldModel->getName(), $value);
			$recordModel->setDataForSave([$fieldModel->getTableName() => [$fieldModel->getColumnName() => $value]]);
		}

		$fieldModel = $recordModel->getField('sum_total');
		if ($fieldModel && $fieldModel->isActiveField()) {
			$value = $calculationModel->computeNetAmount();
			$recordModel->set($fieldModel->getName(), $value);
			$recordModel->setDataForSave([$fieldModel->getTableName() => [$fieldModel->getColumnName() => $value]]);
		}
	}

	/**
	 * DetailViewBefore handler function.
	 *
	 * @param EventHandler $eventHandler
	 */
	public function detailViewBefore(EventHandler $eventHandler): void
	{
		$recordModel = $eventHandler->getRecordModel();
		$invoiceService = new InvoiceService($recordModel);
		if ($recordModel->isPermitted('KSeF')) {
			$link = [];
			if ($invoiceService->isAllowedToSend()) {
				$link = $this->getLinkData($recordModel);
			} elseif ($invoiceService->isAllowedToReSend()) {
				$link = $this->getLinkData($recordModel);
				$link['linkclass'] = 'btn-warning btn-sm js-record-action';
				$link['linklabel'] = 'LBL_RESEND_TO_KSEF';
			}
			if ($link) {
				$links = $eventHandler->getParam('viewLinks');
				$links['DETAIL_VIEW_CUSTOM_GROUP_BUTTONS']['KSeF'][] = Vtiger_Link_Model::getInstanceFromValues($link);
				$eventHandler->addParams('viewLinks', $links);
			}
		}
	}

	public function editViewDuplicate(EventHandler $eventHandler)
	{
		$recordModel = $eventHandler->getRecordModel();
		$recordModel->set('issue_time', date('Y-m-d'));
	}

	/**
	 * Get link data for KSeF actions.
	 *
	 * @param Vtiger_Record_Model $recordModel
	 *
	 * @return array
	 */
	private function getLinkData(Vtiger_Record_Model $recordModel): array
	{
		return [
			'linktype' => 'DETAIL_VIEW_ADDITIONAL',
			'linklabel' => 'LBL_SEND_TO_KSEF',
			'dataUrl' => 'index.php?module=' . $recordModel->getModuleName() . '&action=SendToKSeF&record=' . $recordModel->getId(),
			'linkdata' => ['confirm' => Language::translate('LBL_ADD_TO_KSEF_QUEUE_CONFIRM', $recordModel->getModuleName())],
			'linkclass' => 'btn-success btn-sm js-record-action',
			'showLabel' => 1,
		];
	}

	/**
	 * Update record function.
	 *
	 * @param int          $recordId    Record ID to update
	 * @param InvoiceQueue $queueObject Queue object with data
	 *
	 * @return void
	 */
	private function updateRecord(int $recordId, InvoiceQueue $queueObject): void
	{
		$recordModel = Vtiger_Record_Model::getInstanceById($recordId);

		$statusEnum = Status::tryFrom($queueObject->getStatus());
		$statusLabel = $statusEnum ? $statusEnum->getLabel() : '';

		$statusField = $recordModel->getField('ksef_status');
		$numberField = $recordModel->getField('ksef_number');
		$dateField = $recordModel->getField('ksef_date');

		$recordModel->set($statusField->getName(), $statusLabel);
		$recordModel->set($numberField->getName(), $queueObject->getKsefNumber());
		$recordModel->set($dateField->getName(), $queueObject->getDateAcquisition());

		$dataForSave = [];
		$dataForSave[$statusField->getTableName()][$statusField->getColumnName()] = $statusLabel;
		$dataForSave[$numberField->getTableName()][$numberField->getColumnName()] = $queueObject->getKsefNumber();
		$dataForSave[$dateField->getTableName()][$dateField->getColumnName()] = $queueObject->getDateAcquisition();
		$recordModel->setDataForSave($dataForSave);

		$recordModel->save();
	}
}
