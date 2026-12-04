<?php
/**
 * Custom: widget „Kohorty klientów” – klienci pogrupowani wg miesiąca pierwszego zamówienia (ostatnie
 * 12 miesięcy); komórka = % klientów z kohorty, którzy złożyli zamówienie w N-tym miesiącu po pierwszym.
 * Pierwsze zamówienie liczone z całej historii (klient sprzed okna nie trafia do kohorty).
 */
class Home_CustomerCohorts_Dashboard extends Vtiger_IndexAjax_View
{
	public function process(App\Request $request)
	{
		$data = 'Home_SalesData_Model';
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$monthIndex = fn (string $ym) => (int) substr($ym, 0, 4) * 12 + (int) substr($ym, 5, 2) - 1;
		$first = $active = [];
		foreach ($data::getOrders() as $order) {
			if (!$order['account']) {
				continue;
			}
			$m = $monthIndex($order['month']);
			$first[$order['account']] = min($first[$order['account']] ?? PHP_INT_MAX, $m);
			$active[$order['account']][$m] = true;
		}
		$current = $monthIndex(date('Y-m'));
		$start = $current - 11;
		$cohorts = [];
		foreach ($first as $accountId => $m) {
			if ($m >= $start) {
				$cohorts[$m][] = $accountId;
			}
		}
		ksort($cohorts);
		$monthNames = ['sty', 'lut', 'mar', 'kwi', 'maj', 'cze', 'lip', 'sie', 'wrz', 'paź', 'lis', 'gru'];
		$rows = $cells = [];
		$retention = [];
		foreach ($cohorts as $m => $accounts) {
			$row = \count($rows);
			$size = \count($accounts);
			$rows[] = $monthNames[$m % 12] . ' ' . substr((string) intdiv($m, 12), 2) . ' (' . $size . ')';
			for ($offset = 0; $m + $offset <= $current && $offset <= 11; ++$offset) {
				$buyers = 0;
				foreach ($accounts as $accountId) {
					$buyers += isset($active[$accountId][$m + $offset]) ? 1 : 0;
				}
				$percent = round($buyers / $size * 100);
				$cells[] = [$offset, $row, $percent, $buyers, $size];
				if ($offset >= 1 && $offset <= 3) {
					$retention[$offset][] = $percent;
				}
			}
		}
		$avg = fn (int $k) => empty($retention[$k]) ? null : round(array_sum($retention[$k]) / \count($retention[$k]));
		$summary = $cohorts ? 'Nowych klientów w 12 mies.: <b>' . array_sum(array_map('count', $cohorts)) . '</b>'
			. ' · średnio wraca po 1 mies.: <b>' . ($avg(1) ?? '—') . '%</b>, po 2: <b>' . ($avg(2) ?? '—') . '%</b>, po 3: <b>' . ($avg(3) ?? '—') . '%</b>' : '';
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', 'Wiersz = miesiąc pierwszego zamówienia (liczba klientów) · kolumna = miesiąc po pierwszym zamówieniu · % klientów, którzy wtedy zamówili');
		$viewer->assign('DATA', ['rows' => $rows, 'columns' => array_map(fn ($k) => 0 === $k ? 'start' : '+' . $k, range(0, 11)), 'cells' => $cells]);
		$viewer->assign('SUMMARY', $summary);
		$viewer->assign('EMPTY', !$cohorts);
		$viewer->assign('EMPTY_TEXT', 'Brak nowych klientów w ostatnich 12 miesiącach');
		$viewer->view($request->has('content') ? 'dashboards/AnalyticsContents.tpl' : 'dashboards/CustomerCohorts.tpl', $moduleName);
	}
}
