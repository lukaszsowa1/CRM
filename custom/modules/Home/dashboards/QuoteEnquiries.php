<?php
/**
 * Custom: widget „Zapytania ofertowe” – lista rekordów z modułu SQuoteEnquiries.
 *
 * Konfiguracja w custom/config/dashboards.php:
 *   'filter'  nazwa filtra (widoku listy) modułu,
 *   'limit'   liczba wierszy (domyślnie 8),
 *   'data'    ['statuses' => [...] (opcjonalnie, tylko te statusy),
 *              'emptyText' => komunikat przy pustej liście, 'emptyIcon' => klasa ikony].
 * Uwzględnia warunki filtra i uprawnienia użytkownika do rekordów (QueryGenerator).
 */
class Home_QuoteEnquiries_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var string Moduł źródłowy. */
	private const MODULE = 'SQuoteEnquiries';

	/** @var string Pole statusu. */
	private const STATUS_FIELD = 'squoteenquiries_status';

	/** @var string[] Status => wariant etykiety (klasy c-demo-pill--*). */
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
	 * QueryGenerator z warunkami filtra i opcjonalnym zawężeniem statusów.
	 *
	 * @return \App\QueryGenerator
	 */
	private function getQueryGenerator(): App\QueryGenerator
	{
		$queryGenerator = new \App\QueryGenerator(self::MODULE);
		if ($filterId = (int) $this->widget->get('filterid')) {
			$queryGenerator->initForCustomViewById($filterId);
		}
		$queryGenerator->setFields(['id', 'subject', 'squoteenquiries_no', self::STATUS_FIELD, 'assigned_user_id', 'createdtime']);
		if (!empty($this->params['statuses'])) {
			$queryGenerator->addCondition(self::STATUS_FIELD, implode('##', (array) $this->params['statuses']), 'e');
		}
		return $queryGenerator;
	}

	/**
	 * Rekordy do wyświetlenia (najnowsze najpierw).
	 *
	 * @return array
	 */
	public function getRows(): array
	{
		$limit = (int) ($this->widget->get('limit') ?: 8);
		$query = $this->getQueryGenerator()->createQuery();
		$query->orderBy(['vtiger_crmentity.createdtime' => SORT_DESC])->limit($limit)->offset(null);
		$rows = [];
		foreach ($query->all() as $row) {
			$ownerId = (int) $row['assigned_user_id'];
			$ownerName = \App\Fields\Owner::getLabel($ownerId) ?: '';
			$rows[] = [
				'url' => 'index.php?module=' . self::MODULE . '&view=Detail&record=' . (int) $row['id'],
				'subject' => $row['subject'],
				'number' => $row['squoteenquiries_no'],
				'status' => \App\Language::translate($row[self::STATUS_FIELD] ?? '', self::MODULE),
				'variant' => self::STATUS_VARIANTS[$row[self::STATUS_FIELD] ?? ''] ?? 'neutral',
				'owner' => $ownerName,
				'initials' => $this->getInitials($ownerName),
				'date' => \App\Fields\DateTime::formatToViewDate($row['createdtime']),
			];
		}
		return $rows;
	}

	/**
	 * Liczba wszystkich rekordów spełniających warunki (do podtytułu).
	 *
	 * @return int
	 */
	public function getTotal(): int
	{
		return (int) $this->getQueryGenerator()->createQuery()->count();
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
	 * Link „Pokaż wszystkie” – lista modułu w tym samym filtrze i statusach.
	 *
	 * @return string
	 */
	public function getListUrl(): string
	{
		$url = Vtiger_Module_Model::getInstance(self::MODULE)->getListViewUrl();
		if ($filterId = (int) $this->widget->get('filterid')) {
			$url .= '&viewname=' . $filterId;
		}
		if (!empty($this->params['statuses'])) {
			$url .= '&search_params=' . urlencode(\App\Json::encode([[[self::STATUS_FIELD, 'e', implode('##', (array) $this->params['statuses'])]]]));
		}
		return $url;
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$this->widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$this->params = \App\Json::decode(\App\Purifier::decodeHtml((string) $this->widget->get('data'))) ?: [];
		$total = $this->getTotal();
		$viewer->assign('WIDGET', $this->widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('ROWS', $total ? $this->getRows() : []);
		$viewer->assign('TOTAL', $total);
		$viewer->assign('LIST_URL', $this->getListUrl());
		$viewer->assign('EMPTY_TEXT', $this->params['emptyText'] ?? \App\Language::translate('LBL_NO_RECORDS_MATCHED_THIS_CRITERIA'));
		$viewer->assign('EMPTY_ICON', $this->params['emptyIcon'] ?? 'ti ti-confetti');
		$viewer->view($request->has('content') ? 'dashboards/QuoteEnquiriesContents.tpl' : 'dashboards/QuoteEnquiries.tpl', $moduleName);
	}
}
