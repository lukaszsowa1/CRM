<?php
/**
 * Custom: widget „Kalendarz aktywności” – każdy dzień ostatniego roku to kratka, kolor = liczba
 * zamówień, ich wartość netto albo liczba zapytań ofertowych (przełącznik w nagłówku).
 *
 * Konfiguracja w custom/config/dashboards.php: 'data' => ['days' => 365, 'metric' => 'orders'|'value'|'enquiries'].
 * Uwzględnia uprawnienia użytkownika do rekordów (QueryGenerator).
 */
class Home_ActivityCalendar_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var array[] Miara => [etykieta, moduł, jednostka]. */
	private const METRICS = [
		'orders' => ['label' => 'Zamówienia – liczba', 'module' => 'SSingleOrders', 'unit' => 'zamówień'],
		'value' => ['label' => 'Zamówienia – wartość netto', 'module' => 'SSingleOrders', 'unit' => 'zł'],
		'enquiries' => ['label' => 'Zapytania ofertowe – liczba', 'module' => 'SQuoteEnquiries', 'unit' => 'zapytań'],
	];

	/**
	 * Wartości dzienne: Y-m-d => liczba albo suma.
	 *
	 * @param string $metric
	 * @param string $from   Y-m-d
	 *
	 * @return array
	 */
	public function getDays(string $metric, string $from): array
	{
		$module = self::METRICS[$metric]['module'];
		if (!\App\Privilege::isPermitted($module)) {
			return [];
		}
		$queryGenerator = new \App\QueryGenerator($module);
		$queryGenerator->setFields(['id']);
		$query = $queryGenerator->createQuery();
		$value = 'value' === $metric ? 'SUM(u_yf_ssingleorders.sum_total)' : 'COUNT(*)';
		$query->select(['day' => new \yii\db\Expression('DATE(vtiger_crmentity.createdtime)'), 'v' => new \yii\db\Expression($value)])
			->andWhere(['>=', 'vtiger_crmentity.createdtime', $from . ' 00:00:00'])
			->groupBy(['day'])->orderBy([]);
		if ('enquiries' !== $metric) {
			$query->andWhere(['<>', 'u_yf_ssingleorders.ssingleorders_status', 'PLL_CANCELLED']);
		}
		$days = [];
		foreach ($query->all() as $row) {
			$days[$row['day']] = round((float) $row['v'], 2);
		}
		return $days;
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$params = \App\Json::decode(\App\Purifier::decodeHtml((string) $widget->get('data'))) ?: [];
		$metric = $request->getByType('metric', \App\Purifier::ALNUM) ?: ($params['metric'] ?? 'orders');
		if (!isset(self::METRICS[$metric])) {
			$metric = 'orders';
		}
		$length = max(30, (int) ($params['days'] ?? 365));
		$to = date('Y-m-d');
		$from = date('Y-m-d', strtotime("-{$length} days"));
		$days = $this->getDays($metric, $from);
		$unit = self::METRICS[$metric]['unit'];
		$format = fn ($v) => 'value' === $metric ? number_format($v, 0, ',', ' ') . ' zł' : (string) (int) $v;
		$total = array_sum($days);
		$summary = '';
		if ($days) {
			arsort($days);
			$bestDay = array_key_first($days);
			$activeDays = \count($days);
			$weekdays = 0;
			for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
				$weekdays += date('N', $t) < 6 ? 1 : 0;
			}
			$summary = 'Razem: <b>' . \App\Purifier::encodeHtml($format($total)) . '</b>'
				. ' · dni z aktywnością: <b>' . $activeDays . '</b>'
				. ' · rekord: <b>' . \App\Purifier::encodeHtml(\App\Fields\Date::formatToDisplay($bestDay)) . '</b> (' . \App\Purifier::encodeHtml($format($days[$bestDay])) . ')'
				. ' · średnio na dzień roboczy: <b>' . \App\Purifier::encodeHtml('value' === $metric ? $format($total / max(1, $weekdays)) : number_format($total / max(1, $weekdays), 1, ',', ' ')) . '</b>';
			ksort($days);
		}
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', 'Każda kratka to jeden dzień – im ciemniej, tym więcej · ostatnie ' . $length . ' dni');
		$viewer->assign('FILTERS', [['name' => 'metric', 'label' => 'Pokaż:', 'options' => array_map(fn ($m) => $m['label'], self::METRICS), 'selected' => $metric]]);
		$viewer->assign('DATA', [
			'days' => array_map(fn ($day, $v) => [$day, $v], array_keys($days), array_values($days)),
			'range' => [$from, $to],
			'max' => $days ? max($days) : 0,
			'unit' => $unit,
			'isValue' => 'value' === $metric,
			'label' => self::METRICS[$metric]['label'],
		]);
		$viewer->assign('SUMMARY', $summary);
		$viewer->assign('EMPTY', !$days);
		$viewer->assign('EMPTY_TEXT', 'Brak danych w wybranym okresie');
		$viewer->view($request->has('content') ? 'dashboards/AnalyticsContents.tpl' : 'dashboards/ActivityCalendar.tpl', $moduleName);
	}
}
