<?php
/**
 * Custom: widget „Segmentacja klientów (RFM)” – R: dni od ostatniego zamówienia, F: liczba zamówień
 * w 12 miesiącach, M: sprzedaż netto w 12 miesiącach. Oceny 1–5 (kwintyle) i segmenty:
 * Nowi (pierwsze zamówienie < 60 dni), Najlepsi, Lojalni, Obiecujący, Zagrożeni odejściem, Uśpieni, Do obserwacji.
 * Wykres punktowy: oś X = dni od ostatniego zamówienia, oś Y = liczba zamówień, wielkość = sprzedaż.
 */
class Home_CustomersRfm_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var array[] Segment => [kolor, opis]. */
	private const SEGMENTS = [
		'Najlepsi' => ['#0a6b35', 'kupują często, dużo i niedawno'],
		'Lojalni' => ['#12a150', 'kupują regularnie'],
		'Obiecujący' => ['#2e78c7', 'kupili niedawno, ale rzadko'],
		'Nowi' => ['#0e9aa7', 'pierwsze zamówienie w ostatnich 60 dniach'],
		'Do obserwacji' => ['#98a2b3', 'przeciętni'],
		'Zagrożeni odejściem' => ['#d98a0b', 'kupowali często, ale dawno'],
		'Uśpieni' => ['#d92d20', 'dawno i rzadko'],
	];

	/**
	 * Ocena 1–5 wg pozycji wartości wśród wszystkich (kwintyle).
	 *
	 * @param float   $value
	 * @param float[] $sorted rosnąco
	 *
	 * @return int
	 */
	private function score(float $value, array $sorted): int
	{
		$n = \count($sorted);
		$below = 0;
		foreach ($sorted as $v) {
			if ($v < $value) {
				++$below;
			}
		}
		return min(5, 1 + (int) floor($below / max(1, $n) * 5));
	}

	public function process(App\Request $request)
	{
		$data = 'Home_SalesData_Model';
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$now = time();
		$yearAgo = strtotime('-12 months');
		$customers = [];
		foreach ($data::getOrders(date('Y-m-d H:i:s', strtotime('-2 years'))) as $order) {
			if (!$order['account']) {
				continue;
			}
			$c = &$customers[$order['account']];
			$c['first'] = min($c['first'] ?? PHP_INT_MAX, $order['time']);
			$c['last'] = max($c['last'] ?? 0, $order['time']);
			if ($order['time'] >= $yearAgo) {
				$c['f'] = ($c['f'] ?? 0) + 1;
				$c['m'] = ($c['m'] ?? 0) + $order['value'];
			}
			unset($c);
		}
		foreach ($customers as &$c) {
			$c['r'] = (int) floor(($now - $c['last']) / 86400);
			$c['f'] = $c['f'] ?? 0;
			$c['m'] = $c['m'] ?? 0;
		}
		unset($c);
		$recencies = array_column($customers, 'r');
		$frequencies = array_column($customers, 'f');
		sort($recencies);
		sort($frequencies);
		$points = $counts = [];
		foreach ($customers as $accountId => $c) {
			$r = 6 - $this->score($c['r'], $recencies); // mniej dni = lepiej
			$f = $this->score($c['f'], $frequencies);
			if ($now - $c['first'] < 60 * 86400) {
				$segment = 'Nowi';
			} elseif ($r >= 4 && $f >= 4) {
				$segment = 'Najlepsi';
			} elseif ($f >= 4 && $r >= 3) {
				$segment = 'Lojalni';
			} elseif ($r >= 4) {
				$segment = 'Obiecujący';
			} elseif ($r <= 2 && $f >= 3) {
				$segment = 'Zagrożeni odejściem';
			} elseif ($r <= 2) {
				$segment = 'Uśpieni';
			} else {
				$segment = 'Do obserwacji';
			}
			$counts[$segment] = ($counts[$segment] ?? 0) + 1;
			$points[$segment][] = [
				'value' => [$c['r'], $c['f'], round($c['m'])],
				'name' => $data::accountName($accountId),
				'link' => 'index.php?module=Accounts&view=Detail&record=' . $accountId,
			];
		}
		$series = [];
		foreach (self::SEGMENTS as $name => [$color, $description]) {
			if (!empty($points[$name])) {
				$series[] = ['name' => $name . ' (' . $counts[$name] . ')', 'segment' => $name, 'color' => $color, 'description' => $description, 'data' => $points[$name]];
			}
		}
		$summary = $customers ? implode(' · ', array_map(fn ($s) => \App\Purifier::encodeHtml($s['segment']) . ': <b>' . $counts[$s['segment']] . '</b>', $series)) : '';
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', 'Oś X: dni od ostatniego zamówienia · oś Y: zamówienia w 12 mies. · wielkość: sprzedaż · kliknij punkt, aby otworzyć kontrahenta');
		$viewer->assign('DATA', ['series' => $series, 'maxM' => $customers ? max(array_column($customers, 'm')) : 1]);
		$viewer->assign('SUMMARY', $summary);
		$viewer->assign('EMPTY', !$customers);
		$viewer->assign('EMPTY_TEXT', 'Brak klientów z zamówieniami');
		$viewer->view($request->has('content') ? 'dashboards/AnalyticsContents.tpl' : 'dashboards/CustomersRfm.tpl', $moduleName);
	}
}
