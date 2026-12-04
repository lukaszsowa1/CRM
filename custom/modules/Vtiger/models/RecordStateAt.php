<?php
/**
 * Custom: „Stan rekordu na dzień” – odtwarzanie wartości pól rekordu na wybrany moment
 * na podstawie historii zmian ModTracker (cofanie zmian od stanu bieżącego wstecz).
 *
 * Zasada: stan(D) = stan bieżący, a następnie dla każdej zmiany zapisanej PO chwili D
 * (od najnowszej do najstarszej) polu przywracana jest wartość sprzed zmiany (prevalue).
 * Odtwarzanie wykonuje przeglądarka (Modals/RecordStateAt.tpl) – serwer przekazuje
 * bieżące wartości pól i listę zmian z gotowymi wartościami do wyświetlenia.
 *
 * Ograniczenia: odtwarzane są tylko pola śledzone przez ModTracker (zmiany zapisane z pominięciem
 * mechanizmu rekordów, np. bezpośrednio w bazie, nie są widoczne); pozycje produktowe (inventory)
 * i powiązania nie są odtwarzane.
 */
\Vtiger_Loader::includeOnce('~/modules/ModTracker/ModTracker.php');

class Vtiger_RecordStateAt_Model
{
	/** @var int Maksymalna liczba wpisów historii pobieranych dla rekordu. */
	public const MAX_ENTRIES = 3000;

	/** @var int[] Statusy ModTracker zmieniające stan rekordu (aktywny / kosz / archiwum). */
	public const STATE_STATUSES = [1 => 'Trash', 3 => 'Active', 8 => 'Archived'];

	/** @var Vtiger_Record_Model */
	protected $recordModel;

	/**
	 * Konstruktor.
	 *
	 * @param Vtiger_Record_Model $recordModel
	 */
	public function __construct(Vtiger_Record_Model $recordModel)
	{
		$this->recordModel = $recordModel;
	}

	/**
	 * Czy funkcja jest dostępna dla rekordu (śledzenie zmian włączone, relacyjna baza historii, prawo podglądu).
	 *
	 * @param Vtiger_Record_Model $recordModel
	 *
	 * @return bool
	 */
	public static function isAvailable(Vtiger_Record_Model $recordModel): bool
	{
		$moduleName = $recordModel->getModuleName();
		return $recordModel->getId()
			&& !\App\ModTracker\Repository::isUsingMongo()
			&& \ModTracker::isTrackingEnabledForModule($moduleName)
			&& \App\Privilege::isPermitted($moduleName, 'DetailView', $recordModel->getId());
	}

	/**
	 * Link do przycisku w nagłówku podglądu rekordu (Detail/HeaderButtons.tpl) albo null, gdy niedostępny.
	 *
	 * @param Vtiger_Record_Model|null $recordModel
	 *
	 * @return Vtiger_Link_Model|null
	 */
	public static function getDetailLink($recordModel): ?Vtiger_Link_Model
	{
		if (!$recordModel instanceof Vtiger_Record_Model || !self::isAvailable($recordModel)) {
			return null;
		}
		return Vtiger_Link_Model::getInstanceFromValues([
			'linktype' => 'DETAIL_VIEW_ADDITIONAL',
			'linkhint' => 'LBL_RECORD_STATE_AT',
			'linkdata' => ['url' => 'index.php?module=' . $recordModel->getModuleName() . '&view=RecordStateAtModal&record=' . $recordModel->getId()],
			'linkicon' => 'fas fa-history',
			'linkclass' => 'btn-light btn-sm',
			'modalView' => true,
		]);
	}

	/**
	 * Dane dla widoku: bloki z polami (wartość bieżąca), lista zmian, data utworzenia.
	 *
	 * @return array
	 */
	public function getData(): array
	{
		$recordModel = $this->recordModel;
		$recordId = $recordModel->getId();
		$fields = $blocks = [];
		$structure = Vtiger_RecordStructure_Model::getInstanceFromRecordModel($recordModel, Vtiger_RecordStructure_Model::RECORD_STRUCTURE_MODE_DETAIL)->getStructure();
		foreach ($structure as $blockLabel => $blockFields) {
			$names = [];
			foreach ($blockFields as $fieldName => $fieldModel) {
				if (!$fieldModel->isViewableInDetailView()) {
					continue;
				}
				$names[] = $fieldName;
				$fields[$fieldName] = [
					'label' => \App\Language::translate($fieldModel->getFieldLabel(), $recordModel->getModuleName()),
					'current' => $this->getDisplayValue($fieldModel, $recordModel->get($fieldName)),
				];
			}
			if ($names) {
				$blocks[] = ['label' => \App\Language::translate($blockLabel, $recordModel->getModuleName()), 'fields' => $names];
			}
		}

		$rows = (new \App\Db\Query())
			->select(['b.id', 'b.changedon', 'b.whodid', 'b.status', 'd.fieldname', 'd.prevalue', 'd.postvalue'])
			->from(['b' => 'vtiger_modtracker_basic'])
			->leftJoin(['d' => 'vtiger_modtracker_detail'], 'd.id = b.id')
			->where(['b.crmid' => $recordId])
			->andWhere(['b.status' => array_merge([\ModTracker::$UPDATED, \ModTracker::$CREATED, \ModTracker::$TRANSFER_EDIT], array_keys(self::STATE_STATUSES))])
			->orderBy(['b.id' => SORT_DESC])
			->limit(self::MAX_ENTRIES)
			->all();

		$events = [];
		$createdDb = null;
		foreach ($rows as $row) {
			$id = (int) $row['id'];
			$status = (int) $row['status'];
			if (\ModTracker::$CREATED === $status) {
				$createdDb = $row['changedon'];
			}
			if (!isset($events[$id])) {
				$events[$id] = [
					'id' => $id,
					'ts' => $this->toUserTime($row['changedon']),
					'date' => \App\Fields\DateTime::formatToDisplay($row['changedon']),
					'user' => \App\Fields\Owner::getUserLabel($row['whodid']) ?: '-',
					'status' => $status,
					'state' => self::STATE_STATUSES[$status] ?? null,
					'changes' => [],
				];
			}
			$fieldName = $row['fieldname'];
			if (\ModTracker::$CREATED === $status || null === $fieldName || !isset($fields[$fieldName])) {
				continue;
			}
			$fieldModel = $recordModel->getField($fieldName);
			$events[$id]['changes'][$fieldName] = [
				'pre' => $this->getDisplayValue($fieldModel, $row['prevalue']),
				'post' => $this->getDisplayValue($fieldModel, $row['postvalue']),
			];
		}
		// Zostają tylko wpisy, które coś zmieniają w odtwarzanym stanie.
		$events = array_values(array_filter($events, fn ($e) => $e['changes'] || $e['state'] || \ModTracker::$CREATED === $e['status']));
		$createdDb = $createdDb ?: ($recordModel->get('createdtime') ?: null);
		return [
			'blocks' => $blocks,
			'fields' => $fields,
			'events' => $events,
			'createdAt' => $createdDb ? $this->toUserTime($createdDb) : null,
			'createdAtDisplay' => $createdDb ? \App\Fields\DateTime::formatToDisplay($createdDb) : '',
			'currentState' => \App\Record::getStateLabel($recordId) ?: 'Active',
			'truncated' => \count($rows) >= self::MAX_ENTRIES,
			'now' => $this->toUserTime(date('Y-m-d H:i:s')),
		];
	}

	/**
	 * Wartość pola do wyświetlenia (jak w zakładce Historia zmian: anonimizacja, skracanie długich tekstów).
	 *
	 * @param Vtiger_Field_Model $fieldModel
	 * @param mixed              $value
	 *
	 * @return string
	 */
	protected function getDisplayValue(Vtiger_Field_Model $fieldModel, $value): string
	{
		if ('' === $value || null === $value) {
			return '';
		}
		try {
			return (string) $fieldModel->getUITypeModel()->getHistoryDisplayValue($value, $this->recordModel);
		} catch (\Throwable $e) {
			\App\Log::warning('RecordStateAt: ' . $fieldModel->getName() . ': ' . $e->getMessage());
			return \App\Purifier::encodeHtml((string) $value);
		}
	}

	/**
	 * Data z bazy → czas użytkownika w formacie „Y-m-d\TH:i:s” (porównywany tekstowo z polem datetime-local).
	 *
	 * @param string $dbDateTime
	 *
	 * @return string
	 */
	protected function toUserTime(string $dbDateTime): string
	{
		return \DateTimeField::convertToUserTimeZone($dbDateTime)->format('Y-m-d\TH:i:s');
	}
}
