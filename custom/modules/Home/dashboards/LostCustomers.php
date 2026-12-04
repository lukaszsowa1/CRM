<?php
/**
 * Custom: widget „Klienci, którzy przestali zamawiać” – kontrahenci z regularnymi zamówieniami (min. 4),
 * u których od ostatniego zamówienia minęło wyraźnie więcej niż ich zwykły odstęp
 * (> 2× mediana odstępów, min. mediana + 21 dni i 30 dni). Sortowanie: szacowana utracona sprzedaż
 * (pominięte zamówienia × średnia wartość zamówienia).
 *
 * Konfiguracja w custom/config/dashboards.php: 'limit' (domyślnie 15).
 */
class Home_LostCustomers_Dashboard extends Vtiger_IndexAjax_View
{
	/**
	 * Mediana.
	 *
	 * @param float[] $values
	 *
	 * @return float
	 */
	private function median(array $values): float
	{
		sort($values);
		$n = \count($values);
		return $n % 2 ? $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
	}

	public function process(App\Request $request)
	{
		$data = 'Home_SalesData_Model';
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$limit = (int) ($widget->get('limit') ?: 15);
		$byAccount = [];
		foreach ($data::getOrders(date('Y-m-d H:i:s', strtotime('-2 years'))) as $order) {
			if ($order['account']) {
				$byAccount[$order['account']][] = $order;
			}
		}
		$now = time();
		$rows = [];
		foreach ($byAccount as $accountId => $orders) {
			if (\count($orders) < 4) {
				continue;
			}
			$intervals = [];
			for ($i = 1, $n = \count($orders); $i < $n; ++$i) {
				$intervals[] = ($orders[$i]['time'] - $orders[$i - 1]['time']) / 86400;
			}
			$rhythm = max(1, $this->median($intervals));
			$last = end($orders);
			$since = ($now - $last['time']) / 86400;
			if ($since <= max(2 * $rhythm, $rhythm + 21, 30)) {
				continue;
			}
			$avg = array_sum(array_column($orders, 'value')) / \count($orders);
			$missed = max(1, (int) floor($since / $rhythm) - 1);
			$rows[] = [
				'url' => 'index.php?module=Accounts&view=Detail&record=' . $accountId,
				'name' => $data::accountName($accountId),
				'rhythm' => (int) round($rhythm),
				'since' => (int) floor($since),
				'lastDate' => \App\Fields\Date::formatToDisplay($last['date']),
				'orders' => \count($orders),
				'avg' => $data::money($avg),
				'missed' => $missed,
				'lost' => $missed * $avg,
				'lostText' => $data::money($missed * $avg),
			];
		}
		usort($rows, fn ($a, $b) => $b['lost'] <=> $a['lost']);
		$total = \count($rows);
		$lostSum = array_sum(array_column($rows, 'lost'));
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', $total
			? "{$total} klientów zamawiało regularnie, a teraz milczy · szacowana utracona sprzedaż: " . $data::money($lostSum)
			: 'Klienci z regularnymi zamówieniami, którzy przestali zamawiać');
		$viewer->assign('ROWS', \array_slice($rows, 0, $limit));
		$viewer->assign('CONTENTS_TPL', 'dashboards/LostCustomersContents.tpl');
		$viewer->view($request->has('content') ? 'dashboards/LostCustomersContents.tpl' : 'dashboards/AnalyticsHeader.tpl', $moduleName);
	}
}
