<?php
/**
 * Custom: widget „Produkty kupowane razem” – pary produktów występujące w tych samych zamówieniach
 * (12 miesięcy). Węzły = produkty (wielkość = liczba zamówień z produktem), połączenia = liczba wspólnych
 * zamówień. Reguły „kto kupił A, w X% kupił też B” (pewność) – najsilniejsze w podsumowaniu i dymkach.
 *
 * Konfiguracja w custom/config/dashboards.php: 'data' => ['minOrders' => 3] – min. wspólnych zamówień dla pary.
 */
class Home_ProductPairs_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var string[] Kolory produktów. */
	private const COLORS = ['#2e78c7', '#12a150', '#d98a0b', '#9e48c4', '#0e9aa7', '#d92d20', '#667085', '#c2410c', '#4f46e5', '#0a6b35'];

	public function process(App\Request $request)
	{
		$data = 'Home_SalesData_Model';
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$params = \App\Json::decode(\App\Purifier::decodeHtml((string) $widget->get('data'))) ?: [];
		$minOrders = max(1, (int) ($params['minOrders'] ?? 3));

		$orders = $data::getOrders(date('Y-m-d H:i:s', strtotime('-12 months')));
		$baskets = $data::getOrderProducts(array_column($orders, 'id'));
		$single = $pairs = [];
		foreach ($baskets as $products) {
			$ids = array_keys($products);
			sort($ids);
			foreach ($ids as $i => $a) {
				$single[$a] = ($single[$a] ?? 0) + 1;
				for ($j = $i + 1, $n = \count($ids); $j < $n; ++$j) {
					$pairs[$a . '-' . $ids[$j]] = ($pairs[$a . '-' . $ids[$j]] ?? 0) + 1;
				}
			}
		}
		$pairs = array_filter($pairs, fn ($c) => $c >= $minOrders);
		$names = $data::getProductNames(array_keys($single));
		$used = [];
		$links = $rules = [];
		foreach ($pairs as $key => $count) {
			[$a, $b] = array_map('intval', explode('-', $key));
			$used[$a] = $used[$b] = true;
			$confAB = $count / $single[$a] * 100;
			$confBA = $count / $single[$b] * 100;
			$links[] = [
				'source' => (string) $a, 'target' => (string) $b, 'value' => $count,
				'text' => 'Kto kupił „' . ($names[$a] ?? $a) . '”, w ' . round($confAB) . '% kupił też „' . ($names[$b] ?? $b) . '”',
				'text2' => 'Kto kupił „' . ($names[$b] ?? $b) . '”, w ' . round($confBA) . '% kupił też „' . ($names[$a] ?? $a) . '”',
			];
			$rules[] = ['from' => $names[$a] ?? $a, 'to' => $names[$b] ?? $b, 'conf' => $confAB, 'count' => $count];
			$rules[] = ['from' => $names[$b] ?? $b, 'to' => $names[$a] ?? $a, 'conf' => $confBA, 'count' => $count];
		}
		usort($rules, fn ($x, $y) => [$y['conf'], $y['count']] <=> [$x['conf'], $x['count']]);
		$nodes = [];
		$i = 0;
		arsort($single);
		foreach ($single as $id => $count) {
			if (isset($used[$id])) {
				$nodes[] = ['id' => (string) $id, 'name' => $names[$id] ?? (string) $id, 'value' => $count, 'itemStyle' => ['color' => self::COLORS[$i++ % \count(self::COLORS)]]];
			}
		}
		$top = \array_slice(array_filter($rules, fn ($r) => $r['count'] >= $minOrders), 0, 2);
		$summary = $top ? 'Najsilniejsze zależności: ' . implode(' · ', array_map(fn ($r) => 'kto kupuje <b>' . \App\Purifier::encodeHtml($r['from']) . '</b>, w ' . round($r['conf']) . '% bierze też <b>' . \App\Purifier::encodeHtml($r['to']) . '</b>', $top)) : '';
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', \count($baskets) . ' zamówień z 12 miesięcy · grubość linii = liczba wspólnych zamówień (min. ' . $minOrders . ') · najedź na linię, aby zobaczyć regułę');
		$viewer->assign('DATA', ['nodes' => $nodes, 'links' => $links, 'maxLink' => $links ? max(array_column($links, 'value')) : 1]);
		$viewer->assign('SUMMARY', $summary);
		$viewer->assign('EMPTY', !$links);
		$viewer->assign('EMPTY_TEXT', 'Za mało zamówień z kilkoma produktami');
		$viewer->view($request->has('content') ? 'dashboards/AnalyticsContents.tpl' : 'dashboards/ProductPairs.tpl', $moduleName);
	}
}
