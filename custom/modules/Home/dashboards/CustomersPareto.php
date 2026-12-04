<?php
/**
 * Custom: widget „Analiza ABC (Pareto)” – kontrahenci posortowani wg sprzedaży netto z 12 miesięcy:
 * słupki = sprzedaż klienta, linia = udział skumulowany. Klasy: A (do 80% sprzedaży), B (80–95%), C (reszta).
 */
class Home_CustomersPareto_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var array[] Klasa => [próg skumulowanego udziału, kolor]. */
	private const CLASSES = ['A' => [80, '#01374d'], 'B' => [95, '#2e78c7'], 'C' => [100, '#a9c8e8']];

	public function process(App\Request $request)
	{
		$data = 'Home_SalesData_Model';
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$sales = [];
		foreach ($data::getOrders(date('Y-m-d H:i:s', strtotime('-12 months'))) as $order) {
			if ($order['account']) {
				$sales[$order['account']] = ($sales[$order['account']] ?? 0) + $order['value'];
			}
		}
		arsort($sales);
		$total = array_sum($sales);
		$items = [];
		$counts = ['A' => 0, 'B' => 0, 'C' => 0];
		$cumulative = 0;
		foreach ($sales as $accountId => $value) {
			$before = $total ? $cumulative / $total * 100 : 0;
			$cumulative += $value;
			$class = 'C';
			foreach (self::CLASSES as $name => [$limit]) {
				if ($before < $limit) {
					$class = $name;
					break;
				}
			}
			++$counts[$class];
			$items[] = [
				'name' => $data::accountName($accountId),
				'value' => round($value),
				'cumulative' => $total ? round($cumulative / $total * 100, 1) : 0,
				'class' => $class,
				'color' => self::CLASSES[$class][1],
				'link' => 'index.php?module=Accounts&view=Detail&record=' . $accountId,
			];
		}
		$n = \count($items);
		$summary = $n ? '<b>' . $counts['A'] . '</b> z ' . $n . ' klientów (' . round($counts['A'] / $n * 100) . '%) daje 80% sprzedaży'
			. ' · klasa A: <b>' . $counts['A'] . '</b>, B: <b>' . $counts['B'] . '</b>, C: <b>' . $counts['C'] . '</b>'
			. ' · razem ' . $data::money($total) : '';
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', 'Sprzedaż netto z 12 miesięcy · klasa A = klienci dający 80% sprzedaży · kliknij słupek, aby otworzyć kontrahenta');
		$viewer->assign('DATA', ['items' => $items]);
		$viewer->assign('SUMMARY', $summary);
		$viewer->assign('LEGEND', array_map(fn ($c, $v) => ['label' => "Klasa {$c}", 'color' => $v[1]], array_keys(self::CLASSES), self::CLASSES));
		$viewer->assign('EMPTY', !$n);
		$viewer->assign('EMPTY_TEXT', 'Brak sprzedaży w ostatnich 12 miesiącach');
		$viewer->view($request->has('content') ? 'dashboards/AnalyticsContents.tpl' : 'dashboards/CustomersPareto.tpl', $moduleName);
	}
}
