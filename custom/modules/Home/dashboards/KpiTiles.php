<?php
/**
 * Custom: widget „Kluczowe liczby” – kafelki: sprzedaż netto, liczba zamówień, średnia wartość zamówienia
 * (bieżący miesiąc do dziś vs ten sam okres poprzedniego miesiąca) i skuteczność zapytań ofertowych
 * (zamknięte w ostatnich 90 dniach vs poprzednie 90). Każdy kafelek ma wykres trendu z 12 miesięcy (SVG).
 */
class Home_KpiTiles_Dashboard extends Vtiger_IndexAjax_View
{
	/**
	 * Wykres trendu (SVG) – linia z wypełnieniem.
	 *
	 * @param float[] $values
	 * @param string  $color
	 *
	 * @return string
	 */
	private function sparkline(array $values, string $color): string
	{
		$values = array_values($values);
		$n = \count($values);
		if ($n < 2) {
			return '';
		}
		$min = min($values);
		$max = max($values);
		$range = ($max - $min) ?: 1;
		$points = [];
		foreach ($values as $i => $v) {
			$points[] = round($i / ($n - 1) * 100, 2) . ',' . round(30 - ($v - $min) / $range * 26, 2);
		}
		$line = implode(' ', $points);
		return '<svg class="c-kpi__spark" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true">'
			. '<polygon points="0,32 ' . $line . ' 100,32" fill="' . $color . '" fill-opacity="0.1"/>'
			. '<polyline points="' . $line . '" fill="none" stroke="' . $color . '" stroke-width="1.5" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>'
			. '</svg>';
	}

	/**
	 * Skuteczność zapytań w oknie: wykonane / (wykonane + anulowane), wg daty ostatniej modyfikacji.
	 *
	 * @param string $from
	 * @param string $to
	 *
	 * @return array [skuteczność %|null, liczba zamkniętych]
	 */
	private function winRate(string $from, string $to): array
	{
		$history = 'Home_QuoteEnquiriesHistory_Model';
		if (!\App\Privilege::isPermitted($history::MODULE)) {
			return [null, 0];
		}
		$queryGenerator = new \App\QueryGenerator($history::MODULE);
		$queryGenerator->setFields(['id']);
		$query = $queryGenerator->createQuery();
		$column = 'u_yf_squoteenquiries.' . $history::STATUS_FIELD;
		$query->select(['status' => $column, 'n' => new \yii\db\Expression('COUNT(*)')])
			->andWhere([$column => $history::CLOSED])
			->andWhere(['>=', 'vtiger_crmentity.modifiedtime', $from])->andWhere(['<', 'vtiger_crmentity.modifiedtime', $to])
			->groupBy([$column])->orderBy([]);
		$counts = $query->createCommand()->queryAllByGroup();
		$won = (int) ($counts['PLL_COMPLETED'] ?? 0);
		$closed = $won + (int) ($counts['PLL_CANCELLED'] ?? 0);
		return [$closed ? $won / $closed * 100 : null, $closed];
	}

	public function process(App\Request $request)
	{
		$data = 'Home_SalesData_Model';
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());

		$today = (int) date('j');
		$monthStart = date('Y-m-01');
		$prevStart = date('Y-m-01', strtotime('first day of last month'));
		$prevEnd = date('Y-m-d', min(strtotime($prevStart . ' +' . ($today - 1) . ' days'), strtotime('last day of last month')));
		$orders = $data::getOrders(date('Y-m-01 00:00:00', strtotime('first day of -12 months')));
		$current = $previous = ['sales' => 0, 'count' => 0];
		$months = [];
		foreach ($orders as $order) {
			$months[$order['month']]['sales'] = ($months[$order['month']]['sales'] ?? 0) + $order['value'];
			$months[$order['month']]['count'] = ($months[$order['month']]['count'] ?? 0) + 1;
			if ($order['date'] >= $monthStart) {
				$current['sales'] += $order['value'];
				++$current['count'];
			} elseif ($order['date'] >= $prevStart && $order['date'] <= $prevEnd) {
				$previous['sales'] += $order['value'];
				++$previous['count'];
			}
		}
		$monthKeys = [];
		for ($i = 11; $i >= 0; --$i) {
			$monthKeys[] = date('Y-m', strtotime("first day of -{$i} months"));
		}
		$series = fn ($key) => array_map(fn ($m) => $months[$m][$key] ?? 0, $monthKeys);
		$avgSeries = array_map(fn ($m) => ($months[$m]['count'] ?? 0) ? $months[$m]['sales'] / $months[$m]['count'] : 0, $monthKeys);
		$avgCurrent = $current['count'] ? $current['sales'] / $current['count'] : 0;
		$avgPrevious = $previous['count'] ? $previous['sales'] / $previous['count'] : 0;

		[$rate, $closed] = $this->winRate(date('Y-m-d H:i:s', strtotime('-90 days')), date('Y-m-d H:i:s', strtotime('+1 day')));
		[$ratePrev] = $this->winRate(date('Y-m-d H:i:s', strtotime('-180 days')), date('Y-m-d H:i:s', strtotime('-90 days')));
		$rateSeries = [];
		foreach ($monthKeys as $m) {
			[$r] = $this->winRate($m . '-01 00:00:00', date('Y-m-01 00:00:00', strtotime($m . '-01 +1 month')));
			$rateSeries[] = $r ?? 0;
		}

		$period = '1–' . $today . ' ' . $this->monthName((int) date('n', strtotime($prevStart)));
		$tiles = [
			$this->tile('Sprzedaż netto w tym miesiącu', $data::money($current['sales']), $data::change($current['sales'], $previous['sales']), 'vs ' . $period . ': ' . $data::money($previous['sales']), $this->sparkline($series('sales'), '#2e78c7')),
			$this->tile('Zamówienia w tym miesiącu', (string) $current['count'], $data::change($current['count'], $previous['count']), 'vs ' . $period . ': ' . $previous['count'], $this->sparkline($series('count'), '#12a150')),
			$this->tile('Średnia wartość zamówienia', $data::money($avgCurrent), $data::change($avgCurrent, $avgPrevious), 'vs ' . $period . ': ' . $data::money($avgPrevious), $this->sparkline($avgSeries, '#9e48c4')),
			$this->tile('Skuteczność zapytań (90 dni)', null === $rate ? '—' : round($rate) . '%', null === $rate || null === $ratePrev ? null : $rate - $ratePrev, 'wykonane / zamknięte: ' . $closed . ' zapytań · zmiana w pkt %', $this->sparkline($rateSeries, '#d98a0b'), true),
		];
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', 'Bieżący miesiąc do dziś w porównaniu z tym samym okresem poprzedniego miesiąca · wykresy: ostatnie 12 miesięcy');
		$viewer->assign('TILES', $tiles);
		$viewer->assign('CONTENTS_TPL', 'dashboards/KpiTilesContents.tpl');
		$viewer->view($request->has('content') ? 'dashboards/KpiTilesContents.tpl' : 'dashboards/AnalyticsHeader.tpl', $moduleName);
	}

	/**
	 * Kafelek.
	 *
	 * @param string     $label
	 * @param string     $value
	 * @param float|null $change   zmiana w % (albo w pkt %, gdy $points)
	 * @param string     $compare
	 * @param string     $spark    SVG
	 * @param bool       $points
	 *
	 * @return array
	 */
	private function tile(string $label, string $value, ?float $change, string $compare, string $spark, bool $points = false): array
	{
		return [
			'label' => $label,
			'value' => $value,
			'change' => null === $change ? '' : (($change >= 0 ? '▲ +' : '▼ ') . number_format($change, $points ? 0 : 1, ',', ' ') . ($points ? ' pkt' : '%')),
			'direction' => null === $change ? '' : ($change >= 0 ? 'up' : 'down'),
			'compare' => $compare,
			'spark' => $spark,
		];
	}

	/**
	 * Nazwa miesiąca w dopełniaczu (1–4 listopada).
	 *
	 * @param int $month
	 *
	 * @return string
	 */
	private function monthName(int $month): string
	{
		return ['', 'stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia'][$month];
	}
}
