<?php
/**
 * Custom: „Przypomnij” w widgecie „Wiszące zapytania” – powiadomienie (moduł Notification) dla opiekuna
 * zapytania ofertowego, powiązane z zapytaniem.
 *
 * POST index.php?module=Home&action=StaleEnquiryRemind&record=<id zapytania>
 * Wymaga dostępu do podglądu zapytania.
 */
class Home_StaleEnquiryRemind_Action extends \App\Controller\Action
{
	/** @var string Moduł zapytań ofertowych. */
	private const MODULE = 'SQuoteEnquiries';

	/** {@inheritdoc} */
	public function checkPermission(App\Request $request)
	{
		$recordId = $request->getInteger('record');
		if (!$recordId || self::MODULE !== \App\Record::getType($recordId) || !\App\Privilege::isPermitted(self::MODULE, 'DetailView', $recordId)) {
			throw new \App\Exceptions\NoPermittedToRecord('ERR_NO_PERMISSIONS_FOR_THE_RECORD', 406);
		}
	}

	/** {@inheritdoc} */
	public function process(App\Request $request)
	{
		$record = Vtiger_Record_Model::getInstanceById($request->getInteger('record'), self::MODULE);
		$ownerId = (int) $record->get('assigned_user_id');
		$sender = \App\User::getCurrentUserModel()->getName();
		$notification = Vtiger_Record_Model::getCleanInstance('Notification');
		$notification->set('assigned_user_id', $ownerId);
		$notification->set(\App\ModuleHierarchy::getMappingRelatedField(self::MODULE) ?: 'link', $record->getId());
		$notification->set('title', 'Przypomnienie: zapytanie ' . $record->get('squoteenquiries_no') . ' czeka na obsłużenie');
		$notification->set('description', \App\Purifier::encodeHtml($sender . ' przypomina o zapytaniu „' . \App\Purifier::decodeHtml($record->get('subject')) . '” – status od dłuższego czasu bez zmian.'));
		$notification->set('notification_type', 'PLL_USERS');
		$notification->set('notification_status', 'PLL_UNREAD');
		$notification->save();
		$response = new Vtiger_Response();
		$response->setResult(['owner' => \App\Fields\Owner::getLabel($ownerId)]);
		$response->emit();
	}
}
