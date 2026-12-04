<?php
/**
 * Custom: widget „Drzewo przychodów” – treemap sprzedaży netto z zamówień (pozycje zamówień):
 * kategoria produktu → kontrahent → produkt. Kliknięcie prostokąta przybliża poziom, pasek na dole wraca wyżej.
 *
 * Okres: przełącznik w nagłówku (12 miesięcy / 90 dni / bieżący rok). Bez zamówień anulowanych.
 * Kategoria: pole „Kategoria” produktu (drzewo); produkty bez kategorii trafiają do „Bez kategorii”.
 * Uwzględnia uprawnienia użytkownika do zamówień (QueryGenerator).
 */
class Home_RevenueTreemap_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var string[] Okres => etykieta. */
	private const PERIODS = ['12m' => 'ostatnie 12 miesięcy', '90d' => 'ostatnie 90 dni', 'year' => 'bieżący rok'];

	/** @var string[] Kolory kategorii (poziom 1). */
	private const COLORS = ['#2e78c7', '#12a150', '#d98a0b', '#9e48c4', '#0e9aa7', '#d92d20', '#667085'];

	/**
	 * Początek okresu.
	 *
	 * @param string $period
	 *
	 * @return string Y-m-d H:i:s
	 */
	private function getFrom(string $period): string
	{
		switch ($period) {
			case '90d':
				return date('Y-m-d H:i:s', strtotime('-90 days'));
			case 'year':
				return date('Y') . '-01-01 00:00:00';
			default:
				return date('Y-m-d H:i:s', strtotime('-12 months'));
		}
	}

	/**
	 * Drzewo: kategoria → kontrahent → produkt (wartości netto).
	 *
	 * @param string $from
	 *
	 * @return array ['tree' => [...], 'total' => float, 'orders' => int]
	 */
	public function getTree(string $from): array
	{
		$queryGenerator = new \App\QueryGenerator('SSingleOrders');
		$queryGenerator->setFields(['id', 'accountid']);
		$query = $queryGenerator->createQuery();
		$query->andWhere(['>=', 'vtiger_crmentity.createdtime', $from])
			->andWhere(['<>', 'u_yf_ssingleorders.ssingleorders_status', 'PLL_CANCELLED']);
		$orders = [];
		foreach ($query->all() as $row) {
			$orders[(int) $row['id']] = (int) $row['accountid'];
		}
		if (!$orders) {
			return ['tree' => [], 'total' => 0, 'orders' => 0];
		}
		$categoryField = Vtiger_Module_Model::getInstance('Products')->getFieldByName('pscategory');
		$categoryNames = $categoryField ? \App\Fields\Tree::getPicklistValue((int) $categoryField->getFieldParams(), 'Products') : [];
		$rows = (new \App\Db\Query())
			->select(['i.crmid', 'i.name', 'net' => new \yii\db\Expression('SUM(i.net)'), 'p.productname', 'p.pscategory'])
			->from(['i' => 'u_yf_ssingleorders_inventory'])
			->leftJoin(['p' => 'vtiger_products'], 'p.productid = i.name')
			->where(['i.crmid' => array_keys($orders)])
			->groupBy(['i.crmid', 'i.name', 'p.productname', 'p.pscategory'])
			->all();
		$data = [];
		$total = 0;
		foreach ($rows as $row) {
			$value = (float) $row['net'];
			if ($value <= 0) {
				continue;
			}
			$category = $categoryNames[$row['pscategory']] ?? 'Bez kategorii';
			$accountId = $orders[(int) $row['crmid']];
			$product = \App\Purifier::decodeHtml((string) ($row['productname'] ?: ('#' . $row['name'])));
			$data[$category][$accountId][$product] = ($data[$category][$accountId][$product] ?? 0) + $value;
			$total += $value;
		}
		$tree = [];
		uasort($data, fn ($a, $b) => array_sum(array_map('array_sum', $b)) <=> array_sum(array_map('array_sum', $a)));
		$i = 0;
		foreach ($data as $category => $accounts) {
			$accountNodes = [];
			foreach ($accounts as $accountId => $products) {
				arsort($products);
				$accountNodes[] = [
					'name' => $accountId ? \App\Purifier::decodeHtml(\App\Record::getLabel($accountId)) : 'Bez kontrahenta',
					'url' => $accountId ? 'index.php?module=Accounts&view=Detail&record=' . $accountId : '',
					'children' => array_map(fn ($name, $value) => ['name' => $name, 'value' => round($value, 2)], array_keys($products), array_values($products)),
				];
			}
			$tree[] = ['name' => $category, 'itemStyle' => ['color' => self::COLORS[$i++ % \count(self::COLORS)]], 'children' => $accountNodes];
		}
		return ['tree' => $tree, 'total' => $total, 'orders' => \count($orders)];
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$period = $request->getByType('period', \App\Purifier::ALNUM);
		if (!isset(self::PERIODS[$period])) {
			$period = '12m';
		}
		$data = \App\Privilege::isPermitted('SSingleOrders') ? $this->getTree($this->getFrom($period)) : ['tree' => [], 'total' => 0, 'orders' => 0];
		$summary = '';
		if ($data['tree']) {
			$top = $data['tree'][0];
			$topValue = array_sum(array_map(fn ($a) => array_sum(array_column($a['children'], 'value')), $top['children']));
			$summary = 'Sprzedaż netto: <b>' . \App\Purifier::encodeHtml(number_format($data['total'], 0, ',', ' ')) . ' zł</b>'
				. ' · zamówienia: <b>' . $data['orders'] . '</b>'
				. ' · największa kategoria: <b>' . \App\Purifier::encodeHtml($top['name']) . '</b> (' . round($topValue / max(1, $data['total']) * 100) . '%)'
				. ' · kliknij prostokąt, aby przybliżyć';
		}
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', 'Kategoria produktu → kontrahent → produkt · powierzchnia = sprzedaż netto');
		$viewer->assign('FILTERS', [['name' => 'period', 'label' => 'Okres:', 'options' => self::PERIODS, 'selected' => $period]]);
		$viewer->assign('DATA', ['tree' => $data['tree'], 'total' => $data['total']]);
		$viewer->assign('SUMMARY', $summary);
		$viewer->assign('EMPTY', !$data['tree']);
		$viewer->assign('EMPTY_TEXT', 'Brak sprzedaży w wybranym okresie');
		$viewer->view($request->has('content') ? 'dashboards/AnalyticsContents.tpl' : 'dashboards/RevenueTreemap.tpl', $moduleName);
	}
}
