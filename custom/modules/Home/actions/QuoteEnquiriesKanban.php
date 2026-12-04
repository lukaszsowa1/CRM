<?php
/**
 * Custom: zmiana statusu zapytania ofertowego z kanbana na pulpicie (widget QuoteEnquiriesKanban),
 * z opcjonalną uwagą dopisywaną do pola „Uwagi” (attention).
 *
 * POST index.php?module=Home&action=QuoteEnquiriesKanban
 *   record  id zapytania (SQuoteEnquiries)
 *   status  nowa wartość pola squoteenquiries_status
 *   note    (opcjonalnie) tekst uwagi – dopisywany na końcu pola „Uwagi” jako akapit:
 *           „data · użytkownik · stary status → nowy status” + treść.
 * Wymaga uprawnień do edycji rekordu i pól (status, a przy uwadze także „Uwagi”).
 */
class Home_QuoteEnquiriesKanban_Action extends \App\Controller\Action
{
	/** @var string Moduł zapytań ofertowych. */
	private const MODULE = 'SQuoteEnquiries';

	/** @var string Pole statusu. */
	private const STATUS_FIELD = 'squoteenquiries_status';

	/** @var string Pole uwag. */
	private const NOTE_FIELD = 'attention';

	/** @var Vtiger_Record_Model */
	private $record;

	/** {@inheritdoc} */
	public function checkPermission(App\Request $request)
	{
		$recordId = $request->getInteger('record');
		if (!$recordId || self::MODULE !== \App\Record::getType($recordId) || !\App\Privilege::isPermitted(self::MODULE, 'EditView', $recordId)) {
			throw new \App\Exceptions\NoPermittedToRecord('ERR_NO_PERMISSIONS_FOR_THE_RECORD', 406);
		}
		$this->record = Vtiger_Record_Model::getInstanceById($recordId, self::MODULE);
		if ($this->record->isLockByFields()) {
			throw new \App\Exceptions\NoPermittedToRecord('Rekord jest zablokowany – nie można zmienić statusu.', 406);
		}
		$statusField = $this->record->getModule()->getFieldByName(self::STATUS_FIELD);
		if (!$this->record->isEditable() || !$statusField || !$statusField->isEditable()) {
			throw new \App\Exceptions\NoPermittedToRecord('ERR_NO_PERMISSIONS_FOR_THE_RECORD', 406);
		}
	}

	/** {@inheritdoc} */
	public function process(App\Request $request)
	{
		$module = $this->record->getModule();
		$statusField = $module->getFieldByName(self::STATUS_FIELD);
		$status = $request->getByType('status', \App\Purifier::TEXT);
		if (!isset($statusField->getPicklistValues()[$status])) {
			throw new \App\Exceptions\IllegalValue('ERR_NOT_ALLOWED_VALUE||' . self::STATUS_FIELD . '||' . $status, 406);
		}
		$note = trim(\App\Purifier::decodeHtml((string) $request->getByType('note', \App\Purifier::TEXT)));
		$oldStatus = (string) $this->record->get(self::STATUS_FIELD);
		$this->record->set(self::STATUS_FIELD, $status);
		if ('' !== $note) {
			$noteField = $module->getFieldByName(self::NOTE_FIELD);
			if (!$noteField || !$noteField->isEditable()) {
				throw new \App\Exceptions\NoPermittedToRecord('ERR_NO_PERMISSIONS_FOR_THE_RECORD', 406);
			}
			$this->record->set(self::NOTE_FIELD, $this->appendNote((string) $this->record->get(self::NOTE_FIELD), $note, $oldStatus, $status));
		}
		$this->record->save();
		$response = new Vtiger_Response();
		$response->setResult([
			'id' => $this->record->getId(),
			'status' => $status,
			'statusLabel' => \App\Language::translate($status, self::MODULE),
			'noteSaved' => '' !== $note,
		]);
		$response->emit();
	}

	/**
	 * Dopisanie uwagi na końcu pola „Uwagi” (HTML) z nagłówkiem: data · użytkownik · zmiana statusu.
	 *
	 * @param string $current   obecna treść pola
	 * @param string $note      tekst uwagi (zwykły tekst)
	 * @param string $oldStatus
	 * @param string $newStatus
	 *
	 * @return string
	 */
	private function appendNote(string $current, string $note, string $oldStatus, string $newStatus): string
	{
		$header = \App\Fields\DateTime::formatToDisplay(date('Y-m-d H:i:s'))
			. ' · ' . \App\User::getCurrentUserModel()->getName()
			. ' · ' . \App\Language::translate($oldStatus ?: 'LBL_NONE', self::MODULE)
			. ' → ' . \App\Language::translate($newStatus, self::MODULE);
		$paragraph = '<p><strong>' . \App\Purifier::encodeHtml($header) . '</strong><br />'
			. nl2br(\App\Purifier::encodeHtml($note), false) . '</p>';
		return \App\Purifier::purifyHtml(trim(\App\Purifier::decodeHtml($current)) . $paragraph);
	}
}
