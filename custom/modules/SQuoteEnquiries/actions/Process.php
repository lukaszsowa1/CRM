<?php
/**
 * Custom: akcje zakładki „Proces” zapytania ofertowego (SQuoteEnquiries_Process_Model).
 *
 * POST index.php?module=SQuoteEnquiries&action=Process&record=ID&mode=...
 *   changeStatus      status, note (opcjonalnie; wymagana przy anulowaniu) – zmiana etapu
 *   toggleTask        step, task, done (0/1)                              – odhaczenie zadania etapu
 *   upload            step, files[] (multipart)                           – nowe dokumenty przypisane do etapu
 *   assignDocument    step, document                                      – przypisanie istniejącego dokumentu zapytania do etapu
 *   unassignDocument  document                                            – odpięcie dokumentu od etapu (dokument zostaje)
 *   addNote           step, note                                          – notatka etapu (komentarz zapytania)
 *
 * Wszystkie tryby wymagają prawa edycji zapytania i niezablokowanego rekordu (anulowane = tylko podgląd).
 */
class SQuoteEnquiries_Process_Action extends \App\Controller\Action
{
	use \App\Controller\ExposeMethod;

	/** @var Vtiger_Record_Model */
	private $record;

	/** @var SQuoteEnquiries_Process_Model */
	private $process;

	/** Konstruktor. */
	public function __construct()
	{
		parent::__construct();
		$this->exposeMethod('changeStatus');
		$this->exposeMethod('toggleTask');
		$this->exposeMethod('upload');
		$this->exposeMethod('assignDocument');
		$this->exposeMethod('unassignDocument');
		$this->exposeMethod('addNote');
	}

	/** {@inheritdoc} */
	public function checkPermission(App\Request $request)
	{
		$recordId = $request->getInteger('record');
		$moduleName = $request->getModule();
		if (!$recordId || $moduleName !== \App\Record::getType($recordId) || !\App\Privilege::isPermitted($moduleName, 'DetailView', $recordId)) {
			throw new \App\Exceptions\NoPermittedToRecord('ERR_NO_PERMISSIONS_FOR_THE_RECORD', 406);
		}
		$this->record = Vtiger_Record_Model::getInstanceById($recordId, $moduleName);
		$this->process = new SQuoteEnquiries_Process_Model($this->record);
		if ($this->record->isLockByFields()) {
			throw new \App\Exceptions\NoPermittedToRecord('Zapytanie jest zablokowane (anulowane) – proces jest dostępny tylko do podglądu.', 406);
		}
		if (!$this->process->isEditable()) {
			throw new \App\Exceptions\NoPermittedToRecord('ERR_NO_PERMISSIONS_FOR_THE_RECORD', 406);
		}
	}

	/**
	 * Klucz etapu z żądania.
	 *
	 * @param App\Request $request
	 *
	 * @return string
	 */
	private function getStep(App\Request $request): string
	{
		$step = $request->getByType('step', \App\Purifier::ALNUM);
		if (!isset(SQuoteEnquiries_Process_Model::STEPS[$step])) {
			throw new \App\Exceptions\IllegalValue('ERR_NOT_ALLOWED_VALUE||step||' . $step, 406);
		}
		return $step;
	}

	/**
	 * Odpowiedź JSON.
	 *
	 * @param array $result
	 *
	 * @return void
	 */
	private function emit(array $result): void
	{
		$response = new Vtiger_Response();
		$response->setResult($result);
		$response->emit();
	}

	/**
	 * Zmiana etapu (statusu) zapytania, z opcjonalną notatką.
	 *
	 * @param App\Request $request
	 *
	 * @return void
	 */
	public function changeStatus(App\Request $request): void
	{
		if (!$this->process->canChangeStatus()) {
			throw new \App\Exceptions\NoPermittedToRecord('ERR_NO_PERMISSIONS_FOR_THE_RECORD', 406);
		}
		$status = $request->getByType('status', \App\Purifier::TEXT);
		if (!\in_array($status, $this->process->getAllowedStatuses(), true)) {
			throw new \App\Exceptions\IllegalValue('ERR_NOT_ALLOWED_VALUE||' . SQuoteEnquiries_Process_Model::STATUS_FIELD . '||' . $status, 406);
		}
		$note = trim(\App\Purifier::decodeHtml((string) $request->getByType('note', \App\Purifier::TEXT)));
		$cancel = SQuoteEnquiries_Process_Model::STATUS_CANCELLED === $status;
		if ($cancel && '' === $note) {
			throw new \App\Exceptions\IllegalValue('Podaj powód anulowania zapytania.', 406);
		}
		$oldStatus = (string) $this->record->get(SQuoteEnquiries_Process_Model::STATUS_FIELD);
		if ($oldStatus === $status) {
			$this->emit(['changed' => false]);
			return;
		}
		$oldStep = SQuoteEnquiries_Process_Model::getStepByStatus($oldStatus) ?? array_key_first(SQuoteEnquiries_Process_Model::STEPS);
		$newStep = SQuoteEnquiries_Process_Model::getStepByStatus($status);
		// Notatkę zapisujemy przed zmianą statusu – po anulowaniu rekord jest już zablokowany.
		$header = ($cancel ? 'Anulowano zapytanie' : 'Zmiana etapu')
			. ': ' . \App\Language::translate($oldStatus, $this->record->getModuleName())
			. ' → ' . \App\Language::translate($status, $this->record->getModuleName());
		if ('' !== $note || $cancel) {
			$this->createNote($cancel ? $oldStep : ($newStep ?? $oldStep), $note, $header);
		}
		$this->record->set(SQuoteEnquiries_Process_Model::STATUS_FIELD, $status);
		$this->record->save();
		$this->emit([
			'changed' => true,
			'status' => $status,
			'statusLabel' => \App\Language::translate($status, $this->record->getModuleName()),
			'step' => $newStep,
		]);
	}

	/**
	 * Odhaczenie / cofnięcie zadania etapu.
	 *
	 * @param App\Request $request
	 *
	 * @return void
	 */
	public function toggleTask(App\Request $request): void
	{
		$step = $this->getStep($request);
		$task = $request->getByType('task', \App\Purifier::ALNUM);
		if (!isset(SQuoteEnquiries_Process_Model::STEPS[$step]['tasks'][$task])) {
			throw new \App\Exceptions\IllegalValue('ERR_NOT_ALLOWED_VALUE||task||' . $task, 406);
		}
		$this->process->removeItems(['type' => 'task', 'step' => $step, 'content' => $task]);
		if ($request->getBoolean('done')) {
			$this->process->addItem($step, 'task', null, $task);
		}
		$this->emit(['done' => $request->getBoolean('done')]);
	}

	/**
	 * Wgranie plików jako nowe dokumenty powiązane z zapytaniem i przypisane do etapu.
	 *
	 * @param App\Request $request
	 *
	 * @return void
	 */
	public function upload(App\Request $request): void
	{
		if (!$this->process->canAddDocuments()) {
			throw new \App\Exceptions\NoPermitted('LBL_PERMISSION_DENIED', 406);
		}
		$step = $this->getStep($request);
		$files = $_FILES['files'] ?? null;
		if (!$files || !\is_array($files['name'])) {
			throw new \App\Exceptions\IllegalValue('Nie przesłano żadnego pliku.', 406);
		}
		$relation = Vtiger_Relation_Model::getInstance($this->record->getModule(), Vtiger_Module_Model::getInstance('Documents'));
		if (!$relation) {
			throw new \App\Exceptions\AppException('Brak relacji zapytania z modułem Dokumenty.');
		}
		$titleField = Vtiger_Module_Model::getInstance('Documents')->getFieldByName('notes_title');
		$maxLength = (int) ($titleField->get('maximumlength') ?: 255);
		$added = $errors = [];
		foreach (array_keys($files['name']) as $i) {
			$name = (string) $files['name'][$i];
			if (UPLOAD_ERR_OK !== (int) $files['error'][$i] || !(int) $files['size'][$i]) {
				$errors[] = $name . ': ' . \App\Fields\File::getErrorMessage((int) $files['error'][$i]);
				continue;
			}
			$title = trim(pathinfo(\App\Purifier::decodeHtml(\App\Purifier::purify($name)), PATHINFO_FILENAME)) ?: 'Dokument';
			$title = mb_substr($title, 0, $maxLength);
			try {
				$document = Vtiger_Record_Model::getCleanInstance('Documents');
				$document->set('notes_title', $titleField->getUITypeModel()->getDBValue($title, $document));
				$document->set('assigned_user_id', \App\User::getCurrentUserId());
				$document->set('filelocationtype', 'I');
				$document->set('filestatus', true);
				$document->file = [
					'name' => $name,
					'type' => $files['type'][$i],
					'tmp_name' => $files['tmp_name'][$i],
					'error' => $files['error'][$i],
					'size' => $files['size'][$i],
				];
				$document->save();
				if (!$document->get('filename')) {
					// Plik odrzucony przy walidacji (np. niedozwolony typ) – nie zostawiamy pustego dokumentu.
					$document->delete();
					$errors[] = $name . ': plik odrzucony (niedozwolony typ lub uszkodzony plik)';
					continue;
				}
				$relation->addRelation($this->record->getId(), $document->getId());
				$this->process->addItem($step, 'doc', $document->getId());
				$added[] = $document->getName();
			} catch (\Throwable $e) {
				\App\Log::error('SQuoteEnquiries process upload: ' . $e->getMessage());
				$errors[] = $name . ': ' . $e->getMessage();
			}
		}
		$this->emit(['added' => $added, 'errors' => $errors]);
	}

	/**
	 * Przypisanie istniejącego dokumentu zapytania do etapu (lub przeniesienie do innego etapu).
	 *
	 * @param App\Request $request
	 *
	 * @return void
	 */
	public function assignDocument(App\Request $request): void
	{
		$step = $this->getStep($request);
		$documentId = $request->getInteger('document');
		$related = (new \App\Db\Query())->from('vtiger_senotesrel')->where(['crmid' => $this->record->getId(), 'notesid' => $documentId])->exists();
		if (!$related || !\App\Privilege::isPermitted('Documents', 'DetailView', $documentId)) {
			throw new \App\Exceptions\NoPermittedToRecord('ERR_NO_PERMISSIONS_FOR_THE_RECORD', 406);
		}
		$this->process->removeItems(['type' => 'doc', 'itemid' => $documentId]);
		$this->process->addItem($step, 'doc', $documentId);
		$this->emit(['step' => $step]);
	}

	/**
	 * Odpięcie dokumentu od etapu – dokument pozostaje powiązany z zapytaniem.
	 *
	 * @param App\Request $request
	 *
	 * @return void
	 */
	public function unassignDocument(App\Request $request): void
	{
		$removed = $this->process->removeItems(['type' => 'doc', 'itemid' => $request->getInteger('document')]);
		$this->emit(['removed' => $removed]);
	}

	/**
	 * Notatka etapu.
	 *
	 * @param App\Request $request
	 *
	 * @return void
	 */
	public function addNote(App\Request $request): void
	{
		if (!$this->process->canAddNotes()) {
			throw new \App\Exceptions\NoPermitted('LBL_PERMISSION_DENIED', 406);
		}
		$step = $this->getStep($request);
		$note = trim(\App\Purifier::decodeHtml((string) $request->getByType('note', \App\Purifier::TEXT)));
		if ('' === $note) {
			throw new \App\Exceptions\IllegalValue('Treść notatki jest pusta.', 406);
		}
		$this->createNote($step, $note);
		$this->emit(['step' => $step]);
	}

	/**
	 * Komentarz zapytania z oznaczeniem etapu „[Etap] …” + przypisanie do etapu.
	 *
	 * @param string $step
	 * @param string $note   zwykły tekst
	 * @param string $header opcjonalny nagłówek (np. zmiana etapu)
	 *
	 * @return void
	 */
	private function createNote(string $step, string $note, string $header = ''): void
	{
		if (!\App\Privilege::isPermitted('ModComments', 'CreateView')) {
			return;
		}
		$html = '[' . \App\Purifier::encodeHtml(SQuoteEnquiries_Process_Model::STEPS[$step]['label']) . '] ';
		if ('' !== $header) {
			$html .= '<strong>' . \App\Purifier::encodeHtml($header) . '</strong>' . ('' !== $note ? '<br />' : '');
		}
		$html .= nl2br(\App\Purifier::encodeHtml($note), false);
		$comment = Vtiger_Record_Model::getCleanInstance('ModComments');
		$comment->set('commentcontent', \App\Purifier::purifyHtml($html));
		$comment->set('related_to', $this->record->getId());
		$comment->set('assigned_user_id', \App\User::getCurrentUserRealId());
		$comment->save();
		$this->process->addItem($step, 'note', $comment->getId());
	}
}
