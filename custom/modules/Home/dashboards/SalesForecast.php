<?php
/**
 * Custom: widget „Prognoza sprzedaży” – sprzedaż netto z ostatnich 12 pełnych miesięcy, bieżący miesiąc
 * (niepełny) i prognoza na bieżący + 3 kolejne miesiące: trend liniowy (metoda najmniejszych kwadratów)
 * z pasmem niepewności ~80% (±1,28 odchylenia reszt).
 *
 * Konfiguracja w custom/config/dashboards.php: 'data' => ['months' => 3].
 */
class Home_SalesForecast_Dashboard extends Vtiger_IndexAjax_View
{
	public function process(App\Request $request)
	{
		$data = 'Home_SalesData_Model';
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$params = \App\Json::decode(\App\Purifier::decodeHtml((string) $widget->get('data'))) ?: [];
		$ahead = max(1, min(6, (int) ($params['months'] ?? 3)));
		$monthNames = ['', 'sty', 'lut', 'mar', 'kwi', 'maj', 'cze', 'lip', 'sie', 'wrz', 'paź', 'lis', 'gru'];
		$label = fn (int $t) => $monthNames[(int) date('n', $t)] . ' ' . date('y', $t);

		$history = [];
		for ($i = 12; $i >= 1; --$i) {
			$history[date('Y-m', strtotime("first day of -{$i} months"))] = 0;
		}
		$currentMonth = date('Y-m');
		$current = 0;
		foreach ($data::getOrders(array_key_first($history) . '-01 00:00:00') as $order) {
			if (isset($history[$order['month']])) {
				$history[$order['month']] += $order['value'];
			} elseif ($order['month'] === $currentMonth) {
				$current += $order['value'];
			}
		}
		$values = array_values($history);
		$n = \count($values);
		$active = array_filter($values);
		$labels = $actual = $partial = $forecast = $lower = $band = [];
		$slope = $intercept = $sigma = 0;
		if (\count($active) >= 3) {
			$meanX = ($n - 1) / 2;
			$meanY = array_sum($values) / $n;
			$sxx = $sxy = 0;
			foreach ($values as $x => $y) {
				$sxx += ($x - $meanX) ** 2;
				$sxy += ($x - $meanX) * ($y - $meanY);
			}
			$slope = $sxx ? $sxy / $sxx : 0;
			$intercept = $meanY - $slope * $meanX;
			$residuals = 0;
			foreach ($values as $x => $y) {
				$residuals += ($y - ($intercept + $slope * $x)) ** 2;
			}
			$sigma = sqrt($residuals / max(1, $n - 2));
		}
		foreach (array_keys($history) as $x => $month) {
			$labels[] = $label(strtotime($month . '-01'));
			$actual[] = round($history[$month]);
			$partial[] = $forecast[] = $lower[] = $band[] = null;
		}
		// punkt styku: ostatni pełny miesiąc
		$forecast[$n - 1] = round($history[array_key_last($history)]);
		for ($k = 0; $k <= $ahead; ++$k) {
			$x = $n + $k;
			$labels[] = $label(strtotime("first day of +{$k} months"));
			$actual[] = null;
			$partial[] = 0 === $k ? round($current) : null;
			$value = max(0, $intercept + $slope * $x);
			$forecast[] = round($value);
			$lower[] = round(max(0, $value - 1.28 * $sigma));
			$band[] = round(($value + 1.28 * $sigma) - max(0, $value - 1.28 * $sigma));
		}
		$next = $forecast[$n + 1] ?? 0;
		$summary = \count($active) < 3 ? '' : 'Trend: <b>' . ($slope >= 0 ? '+' : '−') . $data::money(abs($slope)) . '</b> miesięcznie'
			. ' · prognoza na bieżący miesiąc: <b>' . $data::money($forecast[$n]) . '</b> (do dziś: ' . $data::money($current) . ')'
			. ' · następny miesiąc: <b>' . $data::money($next) . '</b> (±' . $data::money(1.28 * $sigma) . ')';
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', 'Sprzedaż netto miesięcznie · prognoza: trend z 12 miesięcy, pasmo ~80% · bez sezonowości (za mało historii)');
		$viewer->assign('DATA', ['labels' => $labels, 'actual' => $actual, 'partial' => $partial, 'forecast' => $forecast, 'lower' => $lower, 'band' => $band]);
		$viewer->assign('SUMMARY', $summary);
		$viewer->assign('EMPTY', \count($active) < 3);
		$viewer->assign('EMPTY_TEXT', 'Za mało historii sprzedaży do prognozy (potrzeba min. 3 miesięcy)');
		$viewer->view($request->has('content') ? 'dashboards/AnalyticsContents.tpl' : 'dashboards/SalesForecast.tpl', $moduleName);
	}
}
