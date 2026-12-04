<?php
/**
 * Custom: przykładowa mapa ciepła – aktywność zespołu wg dnia tygodnia i godziny.
 * Dane losowe (stałe ziarno, więc takie same przy każdym odświeżeniu), nie z bazy.
 */
class Home_DemoHeatmap_Dashboard extends Vtiger_IndexAjax_View
{
	/**
	 * Dane: [indeks godziny, indeks dnia, liczba aktywności].
	 *
	 * @return array
	 */
	public function getData(): array
	{
		$days = ['Pn', 'Wt', 'Śr', 'Cz', 'Pt'];
		$hours = [];
		for ($h = 8; $h <= 17; ++$h) {
			$hours[] = $h . ':00';
		}
		mt_srand(20261203);
		$cells = [];
		$max = 0;
		foreach ($days as $d => $day) {
			foreach ($hours as $i => $hour) {
				// Więcej aktywności rano i po przerwie, mniej w piątek po południu.
				$base = [6, 14, 22, 19, 9, 7, 17, 20, 13, 5][$i];
				$value = max(0, $base + mt_rand(-4, 6) - (4 === $d && $i > 5 ? 8 : 0));
				$cells[] = [$i, $d, $value];
				$max = max($max, $value);
			}
		}
		return ['days' => $days, 'hours' => $hours, 'cells' => $cells, 'max' => $max];
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$viewer->assign('WIDGET', Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId()));
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('DATA', $this->getData());
		$viewer->assign('SUBTITLE', 'Dane przykładowe · liczba aktywności, im ciemniej tym więcej');
		$viewer->view($request->has('content') ? 'dashboards/DemoPlotContents.tpl' : 'dashboards/DemoHeatmap.tpl', $moduleName);
	}
}
