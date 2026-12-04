<?php
/**
 * Custom: widget „Cel a wykonanie” – sprzedaż netto bieżącego miesiąca względem celu: wskaźnik (% celu)
 * oraz wykres narastająco: wykonanie, ścieżka celu i prognoza „przy obecnym tempie” do końca miesiąca.
 *
 * Konfiguracja w custom/config/dashboards.php: 'data' => ['monthlyTarget' => 750000] (zł netto).
 */
class Home_SalesTarget_Dashboard extends Vtiger_IndexAjax_View
{
	public function process(App\Request $request)
	{
		$data = 'Home_SalesData_Model';
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$params = \App\Json::decode(\App\Purifier::decodeHtml((string) $widget->get('data'))) ?: [];
		$target = max(1, (float) ($params['monthlyTarget'] ?? 500000));

		$daysInMonth = (int) date('t');
		$today = (int) date('j');
		$daily = array_fill(1, $daysInMonth, 0);
		foreach ($data::getOrders(date('Y-m-01 00:00:00')) as $order) {
			$daily[(int) date('j', $order['time'])] += $order['value'];
		}
		$actual = $projection = $targetLine = [];
		$sum = 0;
		for ($d = 1; $d <= $daysInMonth; ++$d) {
			$targetLine[] = round($target * $d / $daysInMonth);
			if ($d <= $today) {
				$sum += $daily[$d];
				$actual[] = round($sum);
			} else {
				$actual[] = null;
			}
		}
		$pace = $sum / $today;
		$forecast = $pace * $daysInMonth;
		for ($d = 1; $d <= $daysInMonth; ++$d) {
			$projection[] = $d < $today ? null : round($sum + $pace * ($d - $today));
		}
		$remainingDays = $daysInMonth - $today;
		$needed = $remainingDays ? max(0, ($target - $sum) / $remainingDays) : 0;
		$summary = 'Wykonanie: <b>' . $data::money($sum) . '</b> z ' . $data::money($target)
			. ' · prognoza na koniec miesiąca: <b>' . $data::money($forecast) . '</b> (' . round($forecast / $target * 100) . '% celu)'
			. ($remainingDays ? ' · potrzeba dziennie: <b>' . $data::money($needed) . '</b>' : '');
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', 'Cel miesięczny: ' . $data::money($target) . ' netto · dzień ' . $today . ' z ' . $daysInMonth);
		$viewer->assign('DATA', [
			'percent' => round($sum / $target * 100, 1),
			'forecastPercent' => round($forecast / $target * 100, 1),
			'days' => range(1, $daysInMonth),
			'actual' => $actual,
			'projection' => $projection,
			'target' => $targetLine,
		]);
		$viewer->assign('SUMMARY', $summary);
		$viewer->assign('EMPTY', !\App\Privilege::isPermitted($data::MODULE));
		$viewer->assign('EMPTY_TEXT', 'Brak dostępu do zamówień');
		$viewer->view($request->has('content') ? 'dashboards/AnalyticsContents.tpl' : 'dashboards/SalesTarget.tpl', $moduleName);
	}
}
