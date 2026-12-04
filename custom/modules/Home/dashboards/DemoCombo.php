<?php
/**
 * Custom: przykładowy wykres złożony – przychód (słupki) i marża % (linia, druga oś).
 * Dane demonstracyjne, nie z bazy.
 */
class Home_DemoCombo_Dashboard extends Vtiger_IndexAjax_View
{
	/**
	 * Dane dla wykresu: miesiące, przychód (tys. zł), marża (%), cel marży.
	 *
	 * @return array
	 */
	public function getData(): array
	{
		return [
			'categories' => ['Sty', 'Lut', 'Mar', 'Kwi', 'Maj', 'Cze', 'Lip', 'Sie', 'Wrz', 'Paź', 'Lis', 'Gru'],
			'revenue' => [142, 118, 165, 151, 187, 174, 129, 136, 198, 211, 183, 226],
			'margin' => [18.4, 16.9, 21.2, 19.8, 23.5, 22.1, 17.3, 18.0, 24.6, 26.2, 23.9, 27.4],
			'marginTarget' => 22,
		];
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$viewer->assign('WIDGET', Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId()));
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('DATA', $this->getData());
		$viewer->assign('SUBTITLE', 'Dane przykładowe · przychód tys. zł, marża %');
		$viewer->view($request->has('content') ? 'dashboards/DemoPlotContents.tpl' : 'dashboards/DemoCombo.tpl', $moduleName);
	}
}
