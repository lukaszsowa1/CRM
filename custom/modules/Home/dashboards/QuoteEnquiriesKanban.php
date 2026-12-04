<?php
/**
 * Custom: widget „Zapytania ofertowe – kanban” – tablica rekordów SQuoteEnquiries w kolumnach statusów.
 *
 * - kolumny = wartości pola squoteenquiries_status dostępne dla roli użytkownika (kolejność z listy wyboru),
 * - przeciągnięcie karty do innej kolumny zmienia status (JS → SQuoteEnquiries SaveAjax, z kontrolą uprawnień),
 * - przycisk „+” w kolumnie otwiera szybkie tworzenie z ustawionym statusem.
 *
 * Konfiguracja w custom/config/dashboards.php:
 *   'filter'  nazwa filtra (widoku listy) modułu – zawęża rekordy (opcjonalnie),
 *   'limit'   maks. liczba kart w kolumnie (domyślnie 30; reszta pod linkiem do listy),
 *   'data'    ['module' => 'SQuoteEnquiries', 'statuses' => [...] (opcjonalnie, tylko te kolumny)].
 * Uwzględnia warunki filtra i uprawnienia użytkownika do rekordów (QueryGenerator).
 */
class Home_QuoteEnquiriesKanban_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var string Moduł źródłowy. */
	public const MODULE = 'SQuoteEnquiries';

	/** @var string Pole statusu. */
	public const STATUS_FIELD = 'squoteenquiries_status';

	/** @var string[] Status => wariant koloru kolumny. */
	private const STATUS_VARIANTS = [
		'PLL_DRAFT' => 'neutral',
		'PLL_IN_REALIZATION' => 'info',
		'PLL_FOR_VERIFICATION' => 'warning',
		'PLL_COMPLETED' => 'success',
		'PLL_CANCELLED' => 'danger',
	];

	/** @var Vtiger_Widget_Model */
	private $widget;

	/** @var array Parametry z kolumny data widgetu. */
	private $params = [];

	/**
	 * Kolumny: status => etykieta (wartości dostępne dla roli, w kolejności z listy wyboru).
	 *
	 * @return string[]
	 */
	public function getColumns(): array
	{
		$columns = [];
		$fieldModel = Vtiger_Module_Model::getInstance(self::MODULE)->getFieldByName(self::STATUS_FIELD);
		$allowed = $fieldModel ? $fieldModel->getPicklistValues() : [];
		$only = (array) ($this->params['statuses'] ?? []);
		foreach (\App\Fields\Picklist::getValues(self::STATUS_FIELD) as $row) {
			$value = $row['picklistValue'];
			if (isset($allowed[$value]) && (!$only || \in_array($value, $only, true))) {
				$columns[$value] = $allowed[$value];
			}
		}
		return $columns;
	}

	/**
	 * QueryGenerator z warunkami filtra.
	 *
	 * @return \App\QueryGenerator
	 */
	private function getQueryGenerator(): App\QueryGenerator
	{
		$queryGenerator = new \App\QueryGenerator(self::MODULE);
		if ($filterId = (int) $this->widget->get('filterid')) {
			$queryGenerator->initForCustomViewById($filterId);
		}
		$queryGenerator->setFields(['id', 'subject', 'squoteenquiries_no', self::STATUS_FIELD, 'accountid', 'assigned_user_id', 'createdtime']);
		return $queryGenerator;
	}

	/**
	 * Karty w kolumnach: status => ['label', 'variant', 'total', 'cards', 'listUrl'].
	 *
	 * @param string[] $columns
	 *
	 * @return array
	 */
	public function getBoard(array $columns): array
	{
		$limit = (int) ($this->widget->get('limit') ?: 30);
		$editable = $this->isStatusEditable();
		$lockedStatuses = self::getLockedStatuses();
		$board = [];
		foreach ($columns as $status => $label) {
			$locked = \in_array($status, $lockedStatuses, true);
			$queryGenerator = $this->getQueryGenerator();
			$queryGenerator->addCondition(self::STATUS_FIELD, $status, 'e');
			$total = (int) $queryGenerator->createQuery()->count();
			$cards = [];
			if ($total) {
				$query = $queryGenerator->createQuery();
				$query->orderBy(['vtiger_crmentity.modifiedtime' => SORT_DESC])->limit($limit)->offset(null);
				foreach ($query->all() as $row) {
					$id = (int) $row['id'];
					$ownerName = \App\Fields\Owner::getLabel((int) $row['assigned_user_id']) ?: '';
					$cards[] = [
						'id' => $id,
						'url' => 'index.php?module=' . self::MODULE . '&view=Detail&record=' . $id,
						'subject' => $row['subject'],
						'number' => $row['squoteenquiries_no'],
						'account' => $row['accountid'] ? (\App\Record::getLabel((int) $row['accountid']) ?: '') : '',
						'owner' => $ownerName,
						'initials' => $this->getInitials($ownerName),
						'date' => \App\Fields\DateTime::formatToViewDate($row['createdtime']),
						'locked' => $locked,
						'draggable' => !$locked && $editable && \App\Privilege::isPermitted(self::MODULE, 'EditView', $id),
					];
				}
			}
			$board[$status] = [
				'label' => $label,
				'variant' => self::STATUS_VARIANTS[$status] ?? 'neutral',
				'total' => $total,
				'cards' => $cards,
				'listUrl' => $this->getListUrl($status),
			];
		}
		return $board;
	}

	/**
	 * Statusy blokujące rekord (lockFields modułu, custom/modules/SQuoteEnquiries) – z nich nie można zmienić statusu.
	 *
	 * @return string[]
	 */
	public static function getLockedStatuses(): array
	{
		return (array) (\CRMEntity::getInstance(self::MODULE)->getLockFields()[self::STATUS_FIELD] ?? []);
	}

	/**
	 * Czy użytkownik może zmieniać pole statusu (uprawnienia profilu do pola).
	 *
	 * @return bool
	 */
	private function isStatusEditable(): bool
	{
		$fieldModel = Vtiger_Module_Model::getInstance(self::MODULE)->getFieldByName(self::STATUS_FIELD);
		return $fieldModel && $fieldModel->isEditable();
	}

	/**
	 * Inicjały z imienia i nazwiska.
	 *
	 * @param string $name
	 *
	 * @return string
	 */
	private function getInitials(string $name): string
	{
		$words = preg_split('/\s+/u', trim($name)) ?: [];
		return mb_strtoupper(mb_substr($words[0] ?? '', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
	}

	/**
	 * Link do listy modułu (ten sam filtr, jeden status).
	 *
	 * @param string $status
	 *
	 * @return string
	 */
	private function getListUrl(string $status): string
	{
		$url = Vtiger_Module_Model::getInstance(self::MODULE)->getListViewUrl();
		if ($filterId = (int) $this->widget->get('filterid')) {
			$url .= '&viewname=' . $filterId;
		}
		return $url . '&search_params=' . urlencode(\App\Json::encode([[[self::STATUS_FIELD, 'e', $status]]]));
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$this->widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$this->params = \App\Json::decode(\App\Purifier::decodeHtml((string) $this->widget->get('data'))) ?: [];
		$permitted = \App\Privilege::isPermitted(self::MODULE);
		$board = $permitted ? $this->getBoard($this->getColumns()) : [];
		$viewer->assign('WIDGET', $this->widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SOURCE_MODULE', self::MODULE);
		$viewer->assign('STATUS_FIELD', self::STATUS_FIELD);
		$viewer->assign('BOARD', $board);
		$viewer->assign('TOTAL', array_sum(array_column($board, 'total')));
		$viewer->assign('PERMITTED', $permitted);
		$viewer->assign('CAN_CREATE', $permitted && \App\Privilege::isPermitted(self::MODULE, 'CreateView'));
		$viewer->view($request->has('content') ? 'dashboards/QuoteEnquiriesKanbanContents.tpl' : 'dashboards/QuoteEnquiriesKanban.tpl', $moduleName);
	}
}
