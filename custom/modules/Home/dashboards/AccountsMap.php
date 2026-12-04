<?php
/**
 * Custom: widget „Mapa kontrahentów” – kontrahenci jako punkty na mapie (Leaflet + grupowanie punktów),
 * kolor według sprzedaży netto z ostatnich 12 miesięcy albo według opiekuna (przełącznik w nagłówku).
 *
 * Współrzędne: tabela u_yf_openstreetmap (YetiForce wypełnia ją z adresów kontrahentów – moduł OpenStreetMap,
 * zadanie cron aktualizacji współrzędnych). Kontrahenci bez współrzędnych są liczeni w podsumowaniu.
 * Kafelki mapy: serwer z Ustawienia → Mapy (App\Map\Layer).
 */
class Home_AccountsMap_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var array[] Progi sprzedaży (zł netto, 12 mies.) => kolor. */
	private const SALES_BUCKETS = [
		['min' => 150000, 'label' => 'ponad 150 tys. zł', 'color' => '#01374d'],
		['min' => 50000, 'label' => '50–150 tys. zł', 'color' => '#2e78c7'],
		['min' => 10000, 'label' => '10–50 tys. zł', 'color' => '#7eb0d9'],
		['min' => 0.01, 'label' => 'do 10 tys. zł', 'color' => '#b9d3e8'],
		['min' => 0, 'label' => 'brak sprzedaży', 'color' => '#98a2b3'],
	];

	/** @var string[] Kolory opiekunów. */
	private const OWNER_COLORS = ['#2e78c7', '#12a150', '#d98a0b', '#9e48c4', '#d92d20', '#0e9aa7', '#6b7280', '#c2410c'];

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$colorBy = 'owner' === $request->getByType('colorBy', \App\Purifier::ALNUM) ? 'owner' : 'sales';

		$points = $legend = [];
		$missing = 0;
		if (\App\Privilege::isPermitted('Accounts')) {
			$queryGenerator = new \App\QueryGenerator('Accounts');
			$queryGenerator->setFields(['id', 'accountname', 'assigned_user_id', 'addresslevel5a']);
			$queryGenerator->addJoin(['LEFT JOIN', 'u_yf_openstreetmap', "u_yf_openstreetmap.crmid = vtiger_crmentity.crmid AND u_yf_openstreetmap.type = 'a'"]);
			$query = $queryGenerator->createQuery();
			$query->addSelect(['lat' => 'u_yf_openstreetmap.lat', 'lon' => 'u_yf_openstreetmap.lon']);
			$accounts = $query->all();
			$sales = $this->getSales();
			$owners = [];
			foreach ($accounts as $row) {
				if (empty($row['lat']) || empty($row['lon'])) {
					++$missing;
					continue;
				}
				$id = (int) $row['id'];
				$ownerId = (int) $row['assigned_user_id'];
				if (!isset($owners[$ownerId])) {
					$owners[$ownerId] = ['label' => \App\Fields\Owner::getLabel($ownerId) ?: '—', 'color' => self::OWNER_COLORS[\count($owners) % \count(self::OWNER_COLORS)]];
				}
				$value = $sales[$id]['net'] ?? 0;
				$points[] = [
					'lat' => (float) $row['lat'],
					'lon' => (float) $row['lon'],
					'name' => \App\Purifier::decodeHtml($row['accountname']),
					'city' => \App\Purifier::decodeHtml((string) $row['addresslevel5a']),
					'url' => 'index.php?module=Accounts&view=Detail&record=' . $id,
					'sales' => $value,
					'salesText' => number_format($value, 0, ',', ' ') . ' zł',
					'orders' => $sales[$id]['orders'] ?? 0,
					'owner' => $owners[$ownerId]['label'],
					'color' => 'owner' === $colorBy ? $owners[$ownerId]['color'] : $this->salesColor($value),
				];
			}
			$legend = 'owner' === $colorBy ? array_values($owners) : array_map(fn ($b) => ['label' => $b['label'], 'color' => $b['color']], self::SALES_BUCKETS);
		}
		$totalSales = array_sum(array_column($points, 'sales'));
		$summary = 'Na mapie: <b>' . \count($points) . '</b> kontrahentów'
			. ($missing ? ' · bez współrzędnych: <b>' . $missing . '</b>' : '')
			. ' · sprzedaż netto (12 mies.): <b>' . \App\Purifier::encodeHtml(number_format($totalSales, 0, ',', ' ')) . ' zł</b>';
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', 'Punkty łączą się przy oddaleniu · wielkość punktu = sprzedaż · kliknij punkt, aby zobaczyć szczegóły');
		$viewer->assign('FILTERS', [['name' => 'colorBy', 'label' => 'Kolor:', 'options' => ['sales' => 'wg sprzedaży (12 mies.)', 'owner' => 'wg opiekuna'], 'selected' => $colorBy]]);
		$viewer->assign('DATA', [
			'points' => $points,
			'maxSales' => $points ? max(array_column($points, 'sales')) : 0,
			'tileServer' => $this->getTileServer(),
		]);
		$viewer->assign('SUMMARY', $summary);
		$viewer->assign('LEGEND', $legend);
		$viewer->assign('IS_MAP', true);
		$viewer->assign('EMPTY', !$points);
		$viewer->assign('EMPTY_TEXT', $missing ? "Kontrahenci nie mają jeszcze współrzędnych ({$missing})" : 'Brak kontrahentów do pokazania');
		$viewer->view($request->has('content') ? 'dashboards/AnalyticsContents.tpl' : 'dashboards/AccountsMap.tpl', $moduleName);
	}

	/**
	 * Sprzedaż netto i liczba zamówień (bez anulowanych) z ostatnich 12 miesięcy: accountid => [net, orders].
	 *
	 * @return array
	 */
	private function getSales(): array
	{
		if (!\App\Privilege::isPermitted('SSingleOrders')) {
			return [];
		}
		$queryGenerator = new \App\QueryGenerator('SSingleOrders');
		$queryGenerator->setFields(['id']);
		$query = $queryGenerator->createQuery();
		$query->select(['account' => 'u_yf_ssingleorders.accountid', 'net' => new \yii\db\Expression('SUM(u_yf_ssingleorders.sum_total)'), 'orders' => new \yii\db\Expression('COUNT(*)')])
			->andWhere(['>=', 'vtiger_crmentity.createdtime', date('Y-m-d H:i:s', strtotime('-12 months'))])
			->andWhere(['<>', 'u_yf_ssingleorders.ssingleorders_status', 'PLL_CANCELLED'])
			->groupBy(['u_yf_ssingleorders.accountid'])->orderBy([]);
		$sales = [];
		foreach ($query->all() as $row) {
			$sales[(int) $row['account']] = ['net' => round((float) $row['net'], 2), 'orders' => (int) $row['orders']];
		}
		return $sales;
	}

	/**
	 * Kolor punktu wg progu sprzedaży.
	 *
	 * @param float $value
	 *
	 * @return string
	 */
	private function salesColor(float $value): string
	{
		foreach (self::SALES_BUCKETS as $bucket) {
			if ($value >= $bucket['min']) {
				return $bucket['color'];
			}
		}
		return '#98a2b3';
	}

	/**
	 * Adres kafelków mapy (Google Maps nie jest obsługiwany w widgecie – wtedy OpenStreetMap).
	 *
	 * @return string
	 */
	private function getTileServer(): string
	{
		$server = (string) \App\Map\Layer::getTileServer();
		return ($server && !str_contains($server, 'maps.googleapis.com')) ? $server : 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
	}
}
