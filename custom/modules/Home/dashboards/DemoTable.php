<?php
/**
 * Custom: przykładowy widget z tabelką (dane demonstracyjne, nie z bazy).
 */
class Home_DemoTable_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var string[] Etap => modyfikator klasy CSS etykiety. */
	private const STAGES = ['Negocjacje' => 'success', 'Oferta' => 'info', 'Kwalifikacja' => 'warning'];

	/**
	 * Przykładowe dane: największe szanse sprzedaży.
	 *
	 * @return array
	 */
	public function getRows(): array
	{
		$rows = [
			['Kontrahent A Sp. z o.o.', 'Wdrożenie CRM', 184500, 'Negocjacje', '2026-12-15'],
			['Spółka D', 'Integracja ERP', 152300, 'Negocjacje', '2027-01-12'],
			['Firma B S.A.', 'Licencje roczne', 96200, 'Oferta', '2026-12-19'],
			['Grupa E', 'Utrzymanie systemu', 73900, 'Oferta', '2027-01-20'],
			['Hurtownia G', 'Migracja danych', 65700, 'Oferta', '2027-02-10'],
			['Przedsiębiorstwo C', 'Szkolenia', 41800, 'Kwalifikacja', '2027-01-08'],
			['Zakład F', 'Moduł raportowy', 28400, 'Kwalifikacja', '2027-02-02'],
		];
		$result = [];
		foreach ($rows as [$name, $topic, $value, $stage, $date]) {
			$words = preg_split('/\s+/u', $name);
			$result[] = [
				'name' => $name,
				'initials' => mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1] ?? '', 0, 1)),
				'topic' => $topic,
				'value' => $value,
				'valueDisplay' => number_format($value, 0, ',', ' ') . ' zł',
				'stage' => $stage,
				'stageClass' => self::STAGES[$stage] ?? 'info',
				'date' => \App\Fields\Date::formatToDisplay($date),
			];
		}
		return $result;
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$rows = $this->getRows();
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('ROWS', $rows);
		$viewer->assign('TOTAL', number_format(array_sum(array_column($rows, 'value')), 0, ',', ' ') . ' zł');
		if ($request->has('content')) {
			$viewer->view('dashboards/DemoTableContents.tpl', $moduleName);
		} else {
			$viewer->view('dashboards/DemoTable.tpl', $moduleName);
		}
	}
}
