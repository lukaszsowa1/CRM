<?php
/**
 * Custom: zakładka „Proces” w podglądzie zapytania ofertowego (SQuoteEnquiries).
 *
 * Proces = 4 etapy powiązane ze statusem zapytania:
 *   1. Przyjęcie zapytania  (PLL_DRAFT)
 *   2. Analiza i wycena     (PLL_IN_REALIZATION)
 *   3. Weryfikacja i oferta (PLL_FOR_VERIFICATION)
 *   4. Zakończenie          (PLL_COMPLETED)
 * oraz ścieżka przerwania – PLL_CANCELLED (rekord blokowany, zob. SQuoteEnquiries::$lockFields).
 *
 * Każdy etap ma:
 *   - punkty kontrolne liczone automatycznie z danych (kontrahent, karta wymagań, kalkulacja, oferta...),
 *   - zadania odhaczane ręcznie,
 *   - własne dokumenty (zwykłe rekordy Dokumentów powiązane z zapytaniem + przypisanie do etapu),
 *   - notatki (komentarze ModComments z przypisaniem do etapu).
 *
 * Przypisania do etapów trzyma tabela u_yf_squoteenquiries_process (tworzona automatycznie przy pierwszym użyciu):
 *   type = doc  → itemid = id dokumentu
 *   type = note → itemid = id komentarza
 *   type = task → content = klucz zadania (wiersz istnieje = zadanie wykonane)
 */
class SQuoteEnquiries_Process_Model
{
	/** @var string Moduł. */
	public const MODULE = 'SQuoteEnquiries';

	/** @var string Pole statusu. */
	public const STATUS_FIELD = 'squoteenquiries_status';

	/** @var string Status anulowania (przerywa proces). */
	public const STATUS_CANCELLED = 'PLL_CANCELLED';

	/** @var string Tabela przypisań dokumentów, notatek i zadań do etapów. */
	public const TABLE = 'u_yf_squoteenquiries_process';

	/** @var int Liczba dni w etapie, po której etap jest oznaczany jako „długo” (ostrzeżenie). */
	public const WARN_DAYS = 7;

	/** @var int Liczba dni w etapie, po której etap jest oznaczany jako „za długo” (alarm). */
	public const ALERT_DAYS = 14;

	/**
	 * Definicja etapów. Kolejność = kolejność procesu.
	 *
	 * checks: punkty kontrolne liczone z danych (klucze obsługuje getCheck()); required = wymagane przed przejściem dalej.
	 * tasks:  zadania odhaczane ręcznie (klucz => etykieta).
	 *
	 * @var array[]
	 */
	public const STEPS = [
		'intake' => [
			'status' => 'PLL_DRAFT',
			'label' => 'Przyjęcie zapytania',
			'short' => 'Przyjęcie',
			'icon' => 'fas fa-inbox',
			'color' => '#6b7a90',
			'hint' => 'Zarejestruj zapytanie klienta: wskaż kontrahenta i osobę kontaktową, opisz potrzeby klienta i dołącz materiały, które od niego otrzymałeś.',
			'docsHint' => 'np. treść zapytania, e-mail od klienta, rysunki, specyfikacje',
			'checks' => ['account' => true, 'contact' => false, 'description' => true, 'docs' => false],
			'tasks' => [
				'confirmed' => 'Potwierdzono klientowi przyjęcie zapytania',
				'deadline' => 'Ustalono z klientem termin odpowiedzi',
			],
		],
		'analysis' => [
			'status' => 'PLL_IN_REALIZATION',
			'label' => 'Analiza i wycena',
			'short' => 'Analiza',
			'icon' => 'fas fa-drafting-compass',
			'color' => '#2e78c7',
			'hint' => 'Przeanalizuj potrzeby klienta i zbierz wymagania w karcie wymagań. Na jej podstawie przygotuj kalkulację. W razie wątpliwości zaplanuj rozmowę lub spotkanie.',
			'docsHint' => 'np. notatki z analizy, specyfikacja techniczna, oferty podwykonawców',
			'checks' => ['activity' => false, 'requirements' => true, 'calculation' => true],
			'tasks' => [
				'requirementsConfirmed' => 'Wymagania potwierdzone z klientem',
				'costsCollected' => 'Zebrano koszty / ceny od dostawców',
			],
		],
		'verification' => [
			'status' => 'PLL_FOR_VERIFICATION',
			'label' => 'Weryfikacja i oferta',
			'short' => 'Oferta',
			'icon' => 'fas fa-file-signature',
			'color' => '#d98a0b',
			'hint' => 'Zweryfikuj kalkulację (marża, terminy, ryzyka), przygotuj ofertę i wyślij ją klientowi. Odnotuj odpowiedź klienta.',
			'docsHint' => 'np. oferta PDF, korespondencja z klientem, uwagi do oferty',
			'checks' => ['quote' => true],
			'tasks' => [
				'calculationApproved' => 'Kalkulacja zweryfikowana i zatwierdzona',
				'quoteSent' => 'Oferta wysłana do klienta',
				'decision' => 'Uzyskano decyzję klienta',
			],
		],
		'closing' => [
			'status' => 'PLL_COMPLETED',
			'label' => 'Zakończenie',
			'short' => 'Zakończenie',
			'icon' => 'fas fa-flag-checkered',
			'color' => '#12a150',
			'hint' => 'Zapytanie zakończone. Jeśli klient przyjął ofertę – utwórz zamówienie i dołącz dokumenty potwierdzające (zamówienie klienta, umowa).',
			'docsHint' => 'np. zamówienie klienta, podpisana umowa, protokół',
			'checks' => ['order' => false],
			'tasks' => [
				'handedOver' => 'Przekazano zamówienie do realizacji',
			],
		],
	];

	/** @var array Łańcuch sprzedaży: poziom => [moduł, pole wskazujące poziom wyżej, pole statusu, etykieta]. */
	public const CHAIN = [
		'requirements' => ['module' => 'SRequirementsCards', 'parentField' => 'quoteenquiryid', 'statusField' => 'srequirementscards_status', 'label' => 'Karta wymagań', 'icon' => 'yfm-SRequirementsCards'],
		'calculation' => ['module' => 'SCalculations', 'parentField' => 'srequirementscardsid', 'statusField' => 'scalculations_status', 'label' => 'Kalkulacja', 'icon' => 'yfm-SCalculations'],
		'quote' => ['module' => 'SQuotes', 'parentField' => 'scalculationsid', 'statusField' => 'squotes_status', 'label' => 'Oferta', 'icon' => 'yfm-SQuotes'],
		'order' => ['module' => 'SSingleOrders', 'parentField' => 'squotesid', 'statusField' => 'ssingleorders_status', 'label' => 'Zamówienie', 'icon' => 'yfm-SSingleOrders'],
	];

	/** @var bool Tabela sprawdzona w tym żądaniu. */
	private static $tableReady = false;

	/** @var Vtiger_Record_Model */
	private $record;

	/** @var array|null Pamięć podręczna łańcucha sprzedaży. */
	private $chain;

	/** @var array|null Pamięć podręczna przypisań. */
	private $items;

	/**
	 * Konstruktor.
	 *
	 * @param Vtiger_Record_Model $record
	 */
	public function __construct(Vtiger_Record_Model $record)
	{
		$this->record = $record;
	}

	/**
	 * Tekst do wyświetlenia (zdekodowany; szablon koduje go przy wypisywaniu).
	 *
	 * @param mixed $value
	 *
	 * @return string
	 */
	public static function text($value): string
	{
		return \App\Purifier::decodeHtml((string) $value);
	}

	/**
	 * Utworzenie tabeli przypisań, jeśli jeszcze jej nie ma (zmiana bazy nie jest przenoszona przez git).
	 *
	 * @return void
	 */
	public static function ensureTable(): void
	{
		if (self::$tableReady) {
			return;
		}
		$db = \App\Db::getInstance();
		if (!$db->getTableSchema(self::TABLE, true)) {
			$db->createCommand()->createTable(self::TABLE, [
				'id' => 'pk',
				'crmid' => 'integer NOT NULL',
				'step' => 'string(30) NOT NULL',
				'type' => 'string(10) NOT NULL',
				'itemid' => 'integer NULL',
				'content' => 'string(100) NULL',
				'userid' => 'integer NOT NULL',
				'createdtime' => 'datetime NOT NULL',
			], 'mysql' === $db->getDriverName() ? 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : null)->execute();
			$db->createCommand()->createIndex(self::TABLE . '_crmid_idx', self::TABLE, ['crmid', 'type'])->execute();
			$db->createCommand()->createIndex(self::TABLE . '_item_idx', self::TABLE, ['itemid'])->execute();
		}
		self::$tableReady = true;
	}

	/**
	 * Klucz etapu dla statusu (null = status spoza procesu, np. anulowane).
	 *
	 * @param string $status
	 *
	 * @return string|null
	 */
	public static function getStepByStatus(string $status): ?string
	{
		foreach (self::STEPS as $key => $step) {
			if ($step['status'] === $status) {
				return $key;
			}
		}
		return null;
	}

	/**
	 * Czy można zmieniać rekord z poziomu procesu (status, zadania, dokumenty, notatki).
	 *
	 * @return bool
	 */
	public function isEditable(): bool
	{
		return $this->record->isEditable() && !$this->record->isLockByFields();
	}

	/**
	 * Czy użytkownik może zmienić status.
	 *
	 * @return bool
	 */
	public function canChangeStatus(): bool
	{
		$field = $this->record->getModule()->getFieldByName(self::STATUS_FIELD);
		return $this->isEditable() && $field && $field->isEditable();
	}

	/**
	 * Dozwolone (wg roli) wartości statusu.
	 *
	 * @return string[]
	 */
	public function getAllowedStatuses(): array
	{
		$field = $this->record->getModule()->getFieldByName(self::STATUS_FIELD);
		return $field ? array_keys($field->getPicklistValues()) : [];
	}

	/**
	 * Czy użytkownik może dodawać dokumenty.
	 *
	 * @return bool
	 */
	public function canAddDocuments(): bool
	{
		return $this->isEditable() && \App\Privilege::isPermitted('Documents', 'CreateView');
	}

	/**
	 * Czy użytkownik może dodawać notatki.
	 *
	 * @return bool
	 */
	public function canAddNotes(): bool
	{
		return $this->isEditable() && \App\Privilege::isPermitted('ModComments', 'CreateView');
	}

	/**
	 * Przypisania rekordu: type => [step => [wiersze]] (tylko istniejące dokumenty/komentarze).
	 *
	 * @return array
	 */
	public function getItems(): array
	{
		if (null !== $this->items) {
			return $this->items;
		}
		self::ensureTable();
		$id = $this->record->getId();
		$items = ['doc' => [], 'note' => [], 'task' => []];
		$docs = (new \App\Db\Query())
			->select(['p.id', 'p.step', 'p.itemid', 'p.userid', 'p.createdtime'])
			->from(['p' => self::TABLE])
			->innerJoin(['e' => 'vtiger_crmentity'], 'e.crmid = p.itemid AND e.deleted = 0')
			->innerJoin(['r' => 'vtiger_senotesrel'], 'r.notesid = p.itemid AND r.crmid = p.crmid')
			->where(['p.crmid' => $id, 'p.type' => 'doc'])
			->orderBy(['p.createdtime' => SORT_DESC, 'p.id' => SORT_DESC])
			->all();
		foreach ($docs as $row) {
			$items['doc'][$row['step']][(int) $row['itemid']] = $row;
		}
		$notes = (new \App\Db\Query())
			->select(['p.id', 'p.step', 'p.itemid', 'p.userid', 'p.createdtime', 'c.commentcontent'])
			->from(['p' => self::TABLE])
			->innerJoin(['e' => 'vtiger_crmentity'], 'e.crmid = p.itemid AND e.deleted = 0')
			->innerJoin(['c' => 'vtiger_modcomments'], 'c.modcommentsid = p.itemid')
			->where(['p.crmid' => $id, 'p.type' => 'note'])
			->orderBy(['p.createdtime' => SORT_DESC, 'p.id' => SORT_DESC])
			->all();
		foreach ($notes as $row) {
			$items['note'][$row['step']][] = $row;
		}
		$tasks = (new \App\Db\Query())
			->select(['id', 'step', 'content', 'userid', 'createdtime'])
			->from(self::TABLE)
			->where(['crmid' => $id, 'type' => 'task'])
			->all();
		foreach ($tasks as $row) {
			$items['task'][$row['step']][$row['content']] = $row;
		}
		return $this->items = $items;
	}

	/**
	 * Łańcuch sprzedaży (z uprawnieniami): poziom => lista rekordów [id, label, status, statusLabel, url, createdtime].
	 *
	 * @return array
	 */
	public function getChain(): array
	{
		if (null !== $this->chain) {
			return $this->chain;
		}
		$chain = [];
		$parentIds = [$this->record->getId()];
		foreach (self::CHAIN as $key => $level) {
			$chain[$key] = [];
			if (!$parentIds || !\App\Module::isModuleActive($level['module']) || !\App\Privilege::isPermitted($level['module'])) {
				$parentIds = [];
				continue;
			}
			$moduleModel = Vtiger_Module_Model::getInstance($level['module']);
			$parentField = $moduleModel->getFieldByName($level['parentField']);
			if (!$parentField || !$parentField->isActiveField()) {
				$parentIds = [];
				continue;
			}
			$queryGenerator = new \App\QueryGenerator($level['module']);
			$queryGenerator->setFields(['id', 'createdtime']);
			$queryGenerator->addNativeCondition([$parentField->getTableName() . '.' . $parentField->getColumnName() => $parentIds]);
			$statusField = $moduleModel->getFieldByName($level['statusField']);
			$withStatus = $statusField && $statusField->isViewable();
			if ($withStatus) {
				$queryGenerator->setField($level['statusField']);
			}
			if ('quote' === $key || 'order' === $key) {
				$sumField = $moduleModel->getFieldByName('sum_gross');
				if ($sumField && $sumField->isViewable()) {
					$queryGenerator->setField('sum_gross');
				}
			}
			$rows = $queryGenerator->createQuery()->orderBy(['vtiger_crmentity.createdtime' => SORT_DESC])->all();
			$parentIds = [];
			foreach ($rows as $row) {
				$recordId = (int) $row['id'];
				$parentIds[] = $recordId;
				$status = $withStatus ? (string) ($row[$level['statusField']] ?? '') : '';
				$chain[$key][] = [
					'id' => $recordId,
					'label' => self::text(\App\Record::getLabel($recordId)) ?: ('#' . $recordId),
					'status' => $status,
					'statusLabel' => '' !== $status ? \App\Language::translate($status, $level['module']) : '',
					'url' => 'index.php?module=' . $level['module'] . '&view=Detail&record=' . $recordId,
					'createdtime' => $row['createdtime'],
					'sum' => isset($row['sum_gross']) && '' !== (string) $row['sum_gross'] ? \App\Fields\Double::formatToDisplay($row['sum_gross']) : '',
				];
			}
		}
		return $this->chain = $chain;
	}

	/**
	 * Link „utwórz” dla poziomu łańcucha: pełny formularz (moduły z produktami nie mają szybkiego tworzenia)
	 * z relacją do rekordu poziom wyżej – pola kontrahenta/procesu uzupełnią się z hierarchii.
	 *
	 * @param string $key poziom łańcucha
	 *
	 * @return string|null URL albo null, gdy brak rekordu nadrzędnego lub uprawnień
	 */
	public function getChainCreateUrl(string $key): ?string
	{
		$level = self::CHAIN[$key];
		if (!\App\Module::isModuleActive($level['module']) || !\App\Privilege::isPermitted($level['module'], 'CreateView')) {
			return null;
		}
		$keys = array_keys(self::CHAIN);
		$position = array_search($key, $keys, true);
		if (0 === $position) {
			$sourceModule = self::MODULE;
			$sourceRecord = $this->record->getId();
		} else {
			$parentKey = $keys[$position - 1];
			$parents = $this->getChain()[$parentKey];
			if (!$parents) {
				return null;
			}
			$sourceModule = self::CHAIN[$parentKey]['module'];
			$sourceRecord = $parents[0]['id'];
		}
		return 'index.php?module=' . $level['module'] . '&view=Edit&sourceModule=' . $sourceModule
			. '&sourceRecord=' . $sourceRecord . '&relationOperation=true&' . $level['parentField'] . '=' . $sourceRecord;
	}

	/**
	 * Liczba rekordów powiązanych relacją (Kontakty, Kalendarz) – z uprawnieniami.
	 *
	 * @param string $relatedModule
	 *
	 * @return int
	 */
	private function getRelatedCount(string $relatedModule): int
	{
		if (!\App\Privilege::isPermitted($relatedModule)) {
			return 0;
		}
		$relationListView = Vtiger_RelationListView_Model::getInstance($this->record, $relatedModule);
		return $relationListView ? (int) $relationListView->getRelatedEntriesCount() : 0;
	}

	/**
	 * Punkt kontrolny liczony z danych.
	 *
	 * @param string $key
	 * @param string $stepKey
	 * @param bool   $required
	 *
	 * @return array [key, label, done, detail, required, action]
	 *               action: [type: edit|quickCreate|create|link, label, ...]
	 */
	private function getCheck(string $key, string $stepKey, bool $required): array
	{
		$record = $this->record;
		$editable = $this->isEditable();
		$check = ['key' => $key, 'required' => $required, 'done' => false, 'detail' => '', 'action' => null];
		switch ($key) {
			case 'account':
				$accountId = (int) $record->get('accountid');
				$check['label'] = 'Wskazany kontrahent';
				$check['done'] = $accountId && \App\Record::isExists($accountId);
				$check['detail'] = $check['done'] ? self::text(\App\Record::getLabel($accountId)) : 'Uzupełnij pole „Kontrahent”';
				if ($editable) {
					$check['action'] = ['type' => 'edit', 'label' => $check['done'] ? 'Zmień' : 'Uzupełnij', 'fields' => ['accountid', 'subject', 'category']];
				}
				break;
			case 'description':
				$text = trim(strip_tags(\App\Purifier::decodeHtml((string) $record->get('description'))));
				$check['label'] = 'Opisane potrzeby klienta';
				$check['done'] = '' !== $text;
				$check['detail'] = $check['done'] ? \App\TextUtils::textTruncate($text, 90) : 'Uzupełnij pole „Opis”';
				if ($editable) {
					$check['action'] = ['type' => 'edit', 'label' => $check['done'] ? 'Edytuj' : 'Uzupełnij', 'fields' => ['description', 'attention']];
				}
				break;
			case 'contact':
				$count = $this->getRelatedCount('Contacts');
				$check['label'] = 'Powiązana osoba kontaktowa';
				$check['done'] = $count > 0;
				$check['detail'] = $count ? $this->plural($count, 'osoba', 'osoby', 'osób') : 'Dodaj osobę po stronie klienta';
				if ($editable && \App\Privilege::isPermitted('Contacts', 'CreateView')) {
					$check['action'] = ['type' => 'quickCreate', 'label' => 'Dodaj kontakt', 'module' => 'Contacts', 'values' => array_filter(['parent_id' => (int) $record->get('accountid')])];
				}
				break;
			case 'docs':
				$count = \count($this->getItems()['doc'][$stepKey] ?? []);
				$check['label'] = 'Załączone materiały od klienta';
				$check['done'] = $count > 0;
				$check['detail'] = $count ? $this->plural($count, 'dokument', 'dokumenty', 'dokumentów') : 'Przeciągnij pliki do sekcji „Dokumenty etapu”';
				break;
			case 'activity':
				$count = $this->getRelatedCount('Calendar');
				$check['label'] = 'Zaplanowany kontakt / spotkanie z klientem';
				$check['done'] = $count > 0;
				$check['detail'] = $count ? $this->plural($count, 'działanie', 'działania', 'działań') : 'Opcjonalnie – rozmowa doprecyzowująca wymagania';
				if ($editable && \App\Privilege::isPermitted('Calendar', 'CreateView')) {
					$check['action'] = ['type' => 'quickCreate', 'label' => 'Zaplanuj', 'module' => 'Calendar', 'values' => []];
				}
				break;
			case 'requirements':
			case 'calculation':
			case 'quote':
			case 'order':
				$rows = $this->getChain()[$key];
				$level = self::CHAIN[$key];
				$check['label'] = [
					'requirements' => 'Przygotowana karta wymagań',
					'calculation' => 'Przygotowana kalkulacja',
					'quote' => 'Przygotowana oferta dla klienta',
					'order' => 'Utworzone zamówienie',
				][$key];
				$check['done'] = !empty($rows);
				if ($rows) {
					$check['detail'] = $rows[0]['label'] . ('' !== $rows[0]['statusLabel'] ? ' · ' . $rows[0]['statusLabel'] : '');
					$check['link'] = $rows[0]['url'];
				} else {
					$check['detail'] = [
						'requirements' => 'Zbierz wymagania klienta w karcie wymagań',
						'calculation' => $this->getChain()['requirements'] ? 'Utwórz kalkulację na podstawie karty wymagań' : 'Najpierw przygotuj kartę wymagań',
						'quote' => $this->getChain()['calculation'] ? 'Utwórz ofertę na podstawie kalkulacji' : 'Najpierw przygotuj kalkulację',
						'order' => $this->getChain()['quote'] ? 'Po akceptacji oferty utwórz zamówienie' : 'Najpierw przygotuj ofertę',
					][$key];
				}
				if (!$this->record->isLockByFields() && ($url = $this->getChainCreateUrl($key))) {
					$check['action'] = ['type' => 'create', 'label' => $rows ? 'Utwórz kolejną' : 'Utwórz', 'url' => $url, 'module' => $level['module']];
				}
				break;
		}
		return $check;
	}

	/**
	 * Liczba z odmianą (1 dokument, 2–4 dokumenty, 5+ dokumentów).
	 *
	 * @param int    $count
	 * @param string $one
	 * @param string $few
	 * @param string $many
	 *
	 * @return string
	 */
	public function plural(int $count, string $one, string $few, string $many): string
	{
		if (1 === $count) {
			return '1 ' . $one;
		}
		$isFew = \in_array($count % 10, [2, 3, 4], true) && !\in_array($count % 100, [12, 13, 14], true);
		return $count . ' ' . ($isFew ? $few : $many);
	}

	/**
	 * Czas trwania czytelnie: „3 dni”, „5 godz.”, „12 min”.
	 *
	 * @param int $seconds
	 *
	 * @return string
	 */
	public function formatDuration(int $seconds): string
	{
		if ($seconds >= 86400) {
			$days = (int) floor($seconds / 86400);
			return 1 === $days ? '1 dzień' : $days . ' dni';
		}
		if ($seconds >= 3600) {
			return (int) floor($seconds / 3600) . ' godz.';
		}
		return max(1, (int) floor($seconds / 60)) . ' min';
	}

	/**
	 * Historia statusów: status => [first (pierwsze wejście), seconds (łączny czas)] + zamknięcie.
	 *
	 * @return array ['statuses' => [...], 'closed' => [...]|null, 'lastOpenStatus' => string|null, 'currentSince' => string]
	 */
	private function getHistory(): array
	{
		$now = date('Y-m-d H:i:s');
		$id = $this->record->getId();
		$row = ['createdtime' => $this->record->get('createdtime'), self::STATUS_FIELD => (string) $this->record->get(self::STATUS_FIELD)];
		$changes = Home_QuoteEnquiriesHistory_Model::getChanges([$id])[$id] ?? [];
		$data = Home_QuoteEnquiriesHistory_Model::getSegments($row, $changes, $now);
		$statuses = [];
		foreach ($data['segments'] as $segment) {
			$status = $segment['status'];
			if (!isset($statuses[$status])) {
				$statuses[$status] = ['first' => $segment['start'], 'seconds' => 0];
			}
			$statuses[$status]['seconds'] += max(0, strtotime($segment['end']) - strtotime($segment['start']));
		}
		if ($data['closed'] && !isset($statuses[$data['closed']['status']])) {
			$statuses[$data['closed']['status']] = ['first' => $data['closed']['time'], 'seconds' => 0];
		}
		$last = end($data['segments']);
		return [
			'statuses' => $statuses,
			'closed' => $data['closed'],
			'lastOpenStatus' => $last ? $last['status'] : null,
			'currentSince' => $data['closed']['time'] ?? ($last['start'] ?? $row['createdtime']),
		];
	}

	/**
	 * Kompletne dane widoku procesu.
	 *
	 * @param string|null $viewStep etap wybrany przez użytkownika (null = bieżący)
	 *
	 * @return array
	 */
	public function getData(?string $viewStep = null): array
	{
		$record = $this->record;
		$status = (string) $record->get(self::STATUS_FIELD);
		$history = $this->getHistory();
		$stepKeys = array_keys(self::STEPS);
		$cancelled = self::STATUS_CANCELLED === $status;
		$currentKey = self::getStepByStatus($status);
		if (null === $currentKey) {
			// Anulowane (lub status spoza procesu): etap, na którym proces się zatrzymał.
			$currentKey = self::getStepByStatus((string) $history['lastOpenStatus']) ?? $stepKeys[0];
			if ('closing' === $currentKey) {
				$currentKey = 'verification';
			}
		}
		$currentIndex = array_search($currentKey, $stepKeys, true);
		$completed = 'closing' === $currentKey && !$cancelled;
		if (!$viewStep || !isset(self::STEPS[$viewStep])) {
			$viewStep = $currentKey;
		}
		$items = $this->getItems();
		$allowedStatuses = $this->getAllowedStatuses();
		$canChangeStatus = $this->canChangeStatus();

		$steps = [];
		$doneTotal = $countTotal = 0;
		foreach (self::STEPS as $key => $definition) {
			$index = array_search($key, $stepKeys, true);
			if ($cancelled) {
				$state = $index < $currentIndex ? 'done' : ($index === $currentIndex ? 'stopped' : 'skipped');
			} elseif ($completed) {
				$state = 'done';
			} else {
				$state = $index < $currentIndex ? 'done' : ($index === $currentIndex ? 'active' : 'todo');
			}
			$checks = [];
			foreach ($definition['checks'] as $checkKey => $required) {
				$checks[] = $this->getCheck($checkKey, $key, $required);
			}
			$tasks = [];
			foreach ($definition['tasks'] as $taskKey => $label) {
				$row = $items['task'][$key][$taskKey] ?? null;
				$tasks[] = [
					'key' => $taskKey,
					'label' => $label,
					'done' => null !== $row,
					'detail' => $row ? self::text(\App\Fields\Owner::getUserLabel($row['userid'])) . ' · ' . \App\Fields\DateTime::formatToDisplay($row['createdtime']) : '',
				];
			}
			$done = \count(array_filter($checks, fn ($c) => $c['done'])) + \count(array_filter($tasks, fn ($t) => $t['done']));
			$count = \count($checks) + \count($tasks);
			$missingRequired = array_values(array_map(fn ($c) => $c['label'], array_filter($checks, fn ($c) => $c['required'] && !$c['done'])));
			if ('done' === $state || 'active' === $state || 'stopped' === $state) {
				$doneTotal += $done;
				$countTotal += $count;
			} else {
				$countTotal += $count;
			}
			$statusInfo = $history['statuses'][$definition['status']] ?? null;
			$seconds = $statusInfo['seconds'] ?? 0;
			$days = (int) floor($seconds / 86400);
			$steps[$key] = [
				'key' => $key,
				'index' => $index + 1,
				'label' => $definition['label'],
				'short' => $definition['short'],
				'icon' => $definition['icon'],
				'color' => $definition['color'],
				'hint' => $definition['hint'],
				'docsHint' => $definition['docsHint'],
				'status' => $definition['status'],
				'statusLabel' => \App\Language::translate($definition['status'], self::MODULE),
				'state' => $state,
				'checks' => $checks,
				'tasks' => $tasks,
				'done' => $done,
				'count' => $count,
				'percent' => $count ? (int) round($done * 100 / $count) : 100,
				'missingRequired' => $missingRequired,
				'enteredAt' => $statusInfo ? \App\Fields\DateTime::formatToDisplay($statusInfo['first']) : '',
				'duration' => $statusInfo && $seconds > 0 && 'closing' !== $key ? $this->formatDuration($seconds) : '',
				'durationLevel' => 'active' === $state ? ($days >= self::ALERT_DAYS ? 'danger' : ($days >= self::WARN_DAYS ? 'warning' : '')) : '',
				'docsCount' => \count($items['doc'][$key] ?? []),
				'notesCount' => \count($items['note'][$key] ?? []),
				'canSetStatus' => $canChangeStatus && \in_array($definition['status'], $allowedStatuses, true),
			];
		}

		// Przejścia z etapu bieżącego.
		$next = $prev = null;
		if (!$cancelled && $canChangeStatus) {
			$nextKey = $stepKeys[$currentIndex + 1] ?? null;
			$prevKey = $stepKeys[$currentIndex - 1] ?? null;
			if ($nextKey && $steps[$nextKey]['canSetStatus']) {
				$next = ['key' => $nextKey, 'status' => self::STEPS[$nextKey]['status'], 'label' => self::STEPS[$nextKey]['label']];
			}
			if ($prevKey && $steps[$prevKey]['canSetStatus']) {
				$prev = ['key' => $prevKey, 'status' => self::STEPS[$prevKey]['status'], 'label' => self::STEPS[$prevKey]['label']];
			}
		}
		$canCancel = !$cancelled && !$completed && $canChangeStatus && \in_array(self::STATUS_CANCELLED, $allowedStatuses, true);

		$createdTime = (string) $record->get('createdtime');
		$endTime = ($cancelled || $completed) && $history['closed'] ? $history['closed']['time'] : date('Y-m-d H:i:s');
		$currentSeconds = max(0, time() - strtotime($history['currentSince']));
		$currentDays = (int) floor($currentSeconds / 86400);
		$accountId = (int) $record->get('accountid');
		$salesProcessId = (int) $record->get('salesprocessid');
		$assignedId = (int) $record->get('assigned_user_id');

		return [
			'recordId' => $record->getId(),
			'status' => $status,
			'statusLabel' => \App\Language::translate($status, self::MODULE),
			'steps' => $steps,
			'currentKey' => $currentKey,
			'viewKey' => $viewStep,
			'view' => $steps[$viewStep],
			'isCurrentView' => $viewStep === $currentKey,
			'cancelled' => $cancelled,
			'cancelledAt' => $cancelled && $history['closed'] ? \App\Fields\DateTime::formatToDisplay($history['closed']['time']) : '',
			'completed' => $completed,
			'locked' => $record->isLockByFields(),
			'editable' => $this->isEditable(),
			'next' => $next,
			'prev' => $prev,
			'canCancel' => $canCancel,
			'cancelStatus' => self::STATUS_CANCELLED,
			'canAddDocuments' => $this->canAddDocuments(),
			'canAddNotes' => $this->canAddNotes(),
			'progress' => $completed ? 100 : ($countTotal ? (int) round($doneTotal * 100 / $countTotal) : 0),
			'totalDuration' => $this->formatDuration(max(60, strtotime($endTime) - strtotime($createdTime))),
			'currentDuration' => $this->formatDuration(max(60, $currentSeconds)),
			'currentLevel' => ($cancelled || $completed) ? '' : ($currentDays >= self::ALERT_DAYS ? 'danger' : ($currentDays >= self::WARN_DAYS ? 'warning' : 'ok')),
			'createdTime' => \App\Fields\DateTime::formatToDisplay($createdTime),
			'account' => $accountId && \App\Record::isExists($accountId) ? ['id' => $accountId, 'label' => self::text(\App\Record::getLabel($accountId)), 'url' => 'index.php?module=Accounts&view=Detail&record=' . $accountId] : null,
			'salesProcess' => $salesProcessId && \App\Record::isExists($salesProcessId) ? ['id' => $salesProcessId, 'label' => self::text(\App\Record::getLabel($salesProcessId)), 'url' => 'index.php?module=SSalesProcesses&view=Detail&record=' . $salesProcessId] : null,
			'owner' => $assignedId ? self::text(\App\Fields\Owner::getLabel($assignedId)) : '',
			'chain' => $this->getChainView(),
			'documents' => $this->getDocumentsView($viewStep),
			'unassigned' => $this->getUnassignedDocuments(),
			'notes' => $this->getNotesView($viewStep),
			'maxUploadMb' => \App\Config::getMaxUploadSize(true, true),
			'stepOptions' => array_map(fn ($s) => $s['label'], self::STEPS),
		];
	}

	/**
	 * Podsumowanie całego procesu do PDF: dane widoku + dokumenty i notatki każdego etapu (notatki jako zwykły tekst).
	 *
	 * @return array
	 */
	public function getSummary(): array
	{
		$data = $this->getData();
		$record = $this->record;
		foreach ($data['steps'] as $key => &$step) {
			$step['documents'] = $this->getDocumentsView($key);
			$step['notes'] = [];
			foreach ($this->getNotesView($key) as $note) {
				$text = preg_replace('/<br\s*\/?>|<\/p>/i', "\n", $note['content']);
				$note['text'] = trim(self::text(strip_tags($text)));
				$step['notes'][] = $note;
			}
			$step['notes'] = array_reverse($step['notes']);
		}
		unset($step);
		$checksDone = array_sum(array_column($data['steps'], 'done'));
		$checksCount = array_sum(array_column($data['steps'], 'count'));
		$data['checklistDone'] = $checksDone;
		$data['checklistCount'] = $checksCount;
		$data['checklistPercent'] = $checksCount ? (int) round($checksDone * 100 / $checksCount) : 0;
		$description = trim(preg_replace("/\n{3,}/", "\n\n", self::text(strip_tags(preg_replace('/<br\s*\/?>|<\/p>/i', "\n", (string) $record->get('description'))))));
		$data['number'] = self::text($record->get('squoteenquiries_no'));
		$data['subject'] = self::text($record->getName());
		$data['description'] = $description;
		$data['category'] = $record->get('category') ? self::text($record->getDisplayValue('category', false, true)) : '';
		$data['allChains'] = $this->getChain();
		$data['chainLabels'] = array_map(fn ($level) => $level['label'], self::CHAIN);
		$data['generatedAt'] = \App\Fields\DateTime::formatToDisplay(date('Y-m-d H:i:s'));
		$data['generatedBy'] = self::text(\App\User::getCurrentUserModel()->getName());
		$data['company'] = self::text(\App\Company::getCompany()['name'] ?? '');
		return $data;
	}

	/**
	 * Łańcuch sprzedaży do panelu bocznego.
	 *
	 * @return array
	 */
	private function getChainView(): array
	{
		$view = [];
		foreach (self::CHAIN as $key => $level) {
			$rows = $this->getChain()[$key];
			$view[$key] = [
				'label' => $level['label'],
				'icon' => $level['icon'],
				'count' => \count($rows),
				'rows' => \array_slice($rows, 0, 3),
				'more' => max(0, \count($rows) - 3),
			];
		}
		return $view;
	}

	/**
	 * Dane dokumentu do wyświetlenia (null = brak dostępu).
	 *
	 * @param int $documentId
	 *
	 * @return array|null
	 */
	private function getDocumentView(int $documentId): ?array
	{
		if (!\App\Privilege::isPermitted('Documents', 'DetailView', $documentId)) {
			return null;
		}
		$document = Vtiger_Record_Model::getInstanceById($documentId, 'Documents');
		$isFile = 'I' === $document->get('filelocationtype');
		$size = (int) $document->get('filesize');
		return [
			'id' => $documentId,
			'title' => self::text($document->getName()),
			'filename' => self::text($document->get('filename')),
			'icon' => $isFile ? \App\Layout\Icon::getIconByFileType((string) $document->get('filetype')) : 'fas fa-link',
			'size' => $size ? vtlib\Functions::showBytes($size) : '',
			'url' => $document->getDetailViewUrl(),
			'download' => $document->get('filename') ? $document->getDownloadFileURL() : '',
			'isFile' => $isFile,
		];
	}

	/**
	 * Dokumenty etapu.
	 *
	 * @param string $stepKey
	 *
	 * @return array
	 */
	private function getDocumentsView(string $stepKey): array
	{
		$view = [];
		foreach ($this->getItems()['doc'][$stepKey] ?? [] as $documentId => $row) {
			if ($document = $this->getDocumentView($documentId)) {
				$document['addedBy'] = self::text(\App\Fields\Owner::getUserLabel($row['userid']));
				$document['addedAt'] = \App\Fields\DateTime::formatToDisplay($row['createdtime']);
				$view[] = $document;
			}
		}
		return $view;
	}

	/**
	 * Dokumenty powiązane z zapytaniem, ale nieprzypisane do żadnego etapu (np. dodane z zakładki Dokumenty).
	 *
	 * @return array
	 */
	private function getUnassignedDocuments(): array
	{
		$assigned = [];
		foreach ($this->getItems()['doc'] as $docs) {
			$assigned += $docs;
		}
		$ids = (new \App\Db\Query())
			->select(['r.notesid'])
			->from(['r' => 'vtiger_senotesrel'])
			->innerJoin(['e' => 'vtiger_crmentity'], 'e.crmid = r.notesid AND e.deleted = 0')
			->where(['r.crmid' => $this->record->getId()])
			->orderBy(['e.createdtime' => SORT_DESC])
			->limit(30)
			->column();
		$view = [];
		foreach ($ids as $documentId) {
			if (!isset($assigned[(int) $documentId]) && ($document = $this->getDocumentView((int) $documentId))) {
				$view[] = $document;
			}
		}
		return $view;
	}

	/**
	 * Notatki etapu.
	 *
	 * @param string $stepKey
	 *
	 * @return array
	 */
	private function getNotesView(string $stepKey): array
	{
		$view = [];
		foreach ($this->getItems()['note'][$stepKey] ?? [] as $row) {
			$view[] = [
				'id' => (int) $row['itemid'],
				// Bez prefiksu „[Etap] ” dodawanego dla zakładki Komentarze.
				'content' => preg_replace('/^\[[^\]<]{1,80}\]\s*/u', '', \App\Utils\Completions::decode(\App\Purifier::purifyHtml((string) $row['commentcontent']))),
				'user' => self::text(\App\Fields\Owner::getUserLabel($row['userid'])),
				'initials' => $this->initials(self::text(\App\Fields\Owner::getUserLabel($row['userid']))),
				'time' => \App\Fields\DateTime::formatToDisplay($row['createdtime']),
			];
		}
		return $view;
	}

	/**
	 * Inicjały użytkownika do awatara.
	 *
	 * @param string $name
	 *
	 * @return string
	 */
	private function initials(string $name): string
	{
		$parts = preg_split('/\s+/u', trim($name)) ?: [];
		$initials = '';
		foreach (\array_slice($parts, 0, 2) as $part) {
			$initials .= mb_strtoupper(mb_substr($part, 0, 1));
		}
		return $initials ?: '?';
	}

	/**
	 * Zapis przypisania.
	 *
	 * @param string      $step
	 * @param string      $type
	 * @param int|null    $itemId
	 * @param string|null $content
	 *
	 * @return void
	 */
	public function addItem(string $step, string $type, ?int $itemId, ?string $content = null): void
	{
		self::ensureTable();
		\App\Db::getInstance()->createCommand()->insert(self::TABLE, [
			'crmid' => $this->record->getId(),
			'step' => $step,
			'type' => $type,
			'itemid' => $itemId,
			'content' => $content,
			'userid' => \App\User::getCurrentUserRealId(),
			'createdtime' => date('Y-m-d H:i:s'),
		])->execute();
		$this->items = null;
	}

	/**
	 * Usunięcie przypisań (warunek dodatkowy, np. ['type' => 'doc', 'itemid' => 5]).
	 *
	 * @param array $where
	 *
	 * @return int liczba usuniętych wierszy
	 */
	public function removeItems(array $where): int
	{
		self::ensureTable();
		$this->items = null;
		return \App\Db::getInstance()->createCommand()->delete(self::TABLE, array_merge(['crmid' => $this->record->getId()], $where))->execute();
	}
}
