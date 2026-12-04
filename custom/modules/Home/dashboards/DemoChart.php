<?php
/**
 * Custom: widget „Sprzedaż miesięczna” – suma pola „Razem Netto” (sum_total) z modułu Zamówienia (SSingleOrders)
 * za ostatnie 12 pełnych miesięcy, wg daty rozpoczęcia realizacji.
 * Rekordy: wszystkie z filtra ustawionego w custom/config/dashboards.php (pole 'filter'),
 * bez dodatkowych warunków (np. także anulowane, jeśli filtr ich nie wyklucza).
 * Uwzględnia uprawnienia użytkownika do rekordów (jak lista zamówień).
 */
class Home_DemoChart_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var string Moduł źródłowy. */
	private const MODULE = 'SSingleOrders';

	/** @var string[] Skróty miesięcy. */
	private const MONTHS = [1 => 'Sty', 'Lut', 'Mar', 'Kwi', 'Maj', 'Cze', 'Lip', 'Sie', 'Wrz', 'Paź', 'Lis', 'Gru'];

	/** @var array|null Sprzedaż netto wg miesiąca: 'Y-m' => kwota. */
	private $sales;

	/** @var int Id filtra (widoku listy) Zamówień; 0 = wszystkie rekordy. */
	private $filterId = 0;

	/** @var string[] Statusy wybrane w nagłówku widgetu; pusto = wszystkie. */
	private $statuses = [];

	/**
	 * Ostatnie 12 pełnych miesięcy: 'Y-m' => DateTimeImmutable (1. dzień miesiąca).
	 *
	 * @return DateTimeImmutable[]
	 */
	private function getMonths(): array
	{
		$first = (new DateTimeImmutable('first day of this month'))->setTime(0, 0);
		$months = [];
		for ($i = 12; $i >= 1; --$i) {
			$month = $first->modify("-{$i} months");
			$months[$month->format('Y-m')] = $month;
		}
		return $months;
	}

	/**
	 * Suma pola „Razem Netto” (sum_total) wg miesiąca daty rozpoczęcia realizacji.
	 *
	 * @return float[]
	 */
	private function getSales(): array
	{
		if (null !== $this->sales) {
			return $this->sales;
		}
		$months = $this->getMonths();
		$from = reset($months)->format('Y-m-d');
		$to = end($months)->modify('last day of this month')->format('Y-m-d');
		// Warunki filtra + uprawnienia użytkownika (QueryGenerator), potem własne grupowanie po miesiącu.
		$queryGenerator = new \App\QueryGenerator(self::MODULE);
		if ($this->filterId) {
			$queryGenerator->initForCustomViewById($this->filterId);
		}
		if ($this->statuses) {
			$queryGenerator->addCondition('ssingleorders_status', implode('##', $this->statuses), 'e');
		}
		$dateColumn = $queryGenerator->getColumnName('date_start');
		$totalColumn = $queryGenerator->getColumnName('sum_total');
		$query = $queryGenerator->createQuery();
		$query->select([
			'month' => new \yii\db\Expression("DATE_FORMAT({$dateColumn}, '%Y-%m')"),
			'net' => new \yii\db\Expression("SUM(COALESCE({$totalColumn}, 0))"),
		])
			->andWhere(['between', $dateColumn, $from, $to])
			->groupBy(['month'])
			->orderBy([])
			->limit(null)
			->offset(null);
		$rows = $query->createCommand()->queryAll();
		$this->sales = array_fill_keys(array_keys($months), 0.0);
		foreach ($rows as $row) {
			if (isset($this->sales[$row['month']])) {
				$this->sales[$row['month']] = (float) $row['net'];
			}
		}
		return $this->sales;
	}

	/**
	 * Link do listy zamówień z danego miesiąca (w tym samym filtrze).
	 *
	 * @param DateTimeImmutable $month
	 *
	 * @return string
	 */
	private function getListLink(DateTimeImmutable $month): string
	{
		$range = \App\Fields\Date::formatToDisplay($month->format('Y-m-d')) . ','
			. \App\Fields\Date::formatToDisplay($month->modify('last day of this month')->format('Y-m-d'));
		$conditions = [['date_start', 'bw', $range]];
		if ($this->statuses) {
			$conditions[] = ['ssingleorders_status', 'e', implode('##', $this->statuses)];
		}
		$params = [$conditions];
		return Vtiger_Module_Model::getInstance(self::MODULE)->getListViewUrl()
			. ($this->filterId ? '&viewname=' . $this->filterId : '')
			. '&search_params=' . urlencode(\App\Json::encode($params));
	}

	/**
	 * Dane wykresu (ECharts dataset), kwoty w tysiącach.
	 *
	 * @return array
	 */
	public function getData(): array
	{
		$months = $this->getMonths();
		$sales = $this->getSales();
		$data = ['dataset' => ['source' => []], 'show_chart' => array_sum($sales) > 0, 'unit' => $this->getUnit()];
		foreach ($months as $key => $month) {
			$label = self::MONTHS[(int) $month->format('n')] . ' ' . $month->format('y');
			$data['dataset']['source'][] = [$label, round($sales[$key] / 1000, 1), ['link' => $this->getListLink($month)]];
		}
		return $data;
	}

	/**
	 * Jednostka kwot, np. „tys. €”.
	 *
	 * @return string
	 */
	public function getUnit(): string
	{
		$currency = \App\Fields\Currency::getDefault();
		return 'tys. ' . ($currency['currency_symbol'] ?? $currency['currency_code'] ?? '');
	}

	/**
	 * Wszystkie statusy zamówienia: wartość => etykieta.
	 *
	 * @return string[]
	 */
	public function getStatuses(): array
	{
		$statuses = [];
		foreach (\App\Fields\Picklist::getValuesName('ssingleorders_status') as $value) {
			$statuses[$value] = \App\Language::translate($value, self::MODULE);
		}
		return $statuses;
	}

	/**
	 * Statusy wybrane w nagłówku widgetu (parametr status[]); tylko dozwolone wartości.
	 *
	 * @param App\Request $request
	 *
	 * @return string[]
	 */
	private function getSelectedStatuses(App\Request $request): array
	{
		if ($request->isEmpty('status', true)) {
			return [];
		}
		return array_values(array_intersect((array) $request->getArray('status', 'Standard'), array_keys($this->getStatuses())));
	}

	/**
	 * Nazwa filtra do podpisu widgetu.
	 *
	 * @return string
	 */
	public function getFilterName(): string
	{
		if (!$this->filterId) {
			return 'wszystkie zamówienia';
		}
		$info = \App\CustomView::getInstance(self::MODULE)->getFilterInfo($this->filterId);
		return 'filtr ' . \App\Language::translate($info['viewname'] ?? '', self::MODULE);
	}

	/**
	 * Wskaźniki nad wykresem.
	 *
	 * @return array
	 */
	public function getKpi(): array
	{
		$sales = array_values($this->getSales());
		$months = array_values($this->getMonths());
		$last = end($sales);
		$prev = prev($sales);
		$change = $prev > 0 ? ($last - $prev) / $prev * 100 : null;
		$format = fn (float $v): string => number_format($v / 1000, 0, ',', ' ');
		return [
			'total' => $format(array_sum($sales)),
			'average' => $format(array_sum($sales) / \count($sales)),
			'change' => null === $change ? '—' : (($change >= 0 ? '+' : '−') . number_format(abs($change), 1, ',', ' ') . '%'),
			'changeUp' => null === $change || $change >= 0,
			'lastLabel' => self::MONTHS[(int) end($months)->format('n')],
			'unit' => $this->getUnit(),
		];
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$this->filterId = (int) $widget->get('filterid');
		$this->statuses = $this->getSelectedStatuses($request);
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('FILTER_NAME', $this->getFilterName());
		$viewer->assign('STATUSES', $this->getStatuses());
		$viewer->assign('SELECTED_STATUSES', $this->statuses);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('DATA', $this->getData());
		$viewer->assign('KPI', $this->getKpi());
		if ($request->has('content')) {
			$viewer->view('dashboards/DemoChartContents.tpl', $moduleName);
		} else {
			$viewer->view('dashboards/DemoChart.tpl', $moduleName);
		}
	}
}
