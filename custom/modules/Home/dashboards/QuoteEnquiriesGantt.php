<?php
/**
 * Custom: widget „Gantt zapytań” – oś czasu zapytań ofertowych: wiersz = zapytanie, odcinki = kolejne
 * statusy (z historii zmian), znacznik = zamknięcie (Wykonane / Anulowane), linia = dziś.
 *
 * Konfiguracja w custom/config/dashboards.php:
 *   'filter'  nazwa filtra (widoku listy) – zawęża rekordy (opcjonalnie),
 *   'limit'   maks. liczba zapytań (domyślnie 40, najnowsze),
 *   'data'    ['module' => 'SQuoteEnquiries', 'days' => 90] – zapytania otwarte oraz zmienione
 *             w ostatnich 'days' dniach.
 * Historia statusów: Home_QuoteEnquiriesHistory_Model.
 */
class Home_QuoteEnquiriesGantt_Dashboard extends Vtiger_IndexAjax_View
{
	/**
	 * Dane wykresu dla JS.
	 *
	 * @param Vtiger_Widget_Model $widget
	 * @param array               $params
	 *
	 * @return array
	 */
	public function getData(Vtiger_Widget_Model $widget, array $params): array
	{
		$history = 'Home_QuoteEnquiriesHistory_Model';
		$days = max(1, (int) ($params['days'] ?? 90));
		$limit = (int) ($widget->get('limit') ?: 40);
		$now = date('Y-m-d H:i:s');
		$from = date('Y-m-d H:i:s', strtotime("-{$days} days"));
		$query = $history::getQueryGenerator((int) $widget->get('filterid'))->createQuery();
		$query->andWhere(['or',
			['>=', 'vtiger_crmentity.modifiedtime', $from],
			['not in', 'u_yf_squoteenquiries.' . $history::STATUS_FIELD, $history::CLOSED],
		]);
		$query->orderBy(['vtiger_crmentity.createdtime' => SORT_DESC])->limit($limit)->offset(null);
		$records = array_reverse($query->all()); // najstarsze na górze
		$changes = $history::getChanges(array_map('intval', array_column($records, 'id')));

		$rows = $segments = $closed = [];
		$min = $now;
		foreach ($records as $index => $record) {
			$id = (int) $record['id'];
			$link = 'index.php?module=' . $history::MODULE . '&view=Detail&record=' . $id;
			$owner = \App\Fields\Owner::getLabel((int) $record['assigned_user_id']) ?: '';
			$rows[] = [
				'label' => $record['squoteenquiries_no'] . ' ' . $record['subject'],
				'subject' => $record['subject'],
				'number' => $record['squoteenquiries_no'],
				'owner' => $owner,
			];
			$data = $history::getSegments($record, $changes[$id] ?? [], $now);
			foreach ($data['segments'] as $segment) {
				$segments[$segment['status']][] = [
					'value' => [$index, $this->ms($segment['start']), $this->ms($segment['end'])],
					'link' => $link,
				];
				$min = min($min, $segment['start']);
			}
			if ($data['closed']) {
				$closed[] = [
					'value' => [$this->ms($data['closed']['time']), $index],
					'status' => $data['closed']['status'],
					'itemStyle' => ['color' => $history::color($data['closed']['status'])],
					'link' => $link,
				];
				$min = min($min, $data['closed']['time']);
			}
		}
		$statuses = [];
		foreach ($history::STATUSES as $status => $info) {
			$statuses[] = ['value' => $status, 'label' => $history::label($status), 'color' => $info['color'], 'segments' => $segments[$status] ?? []];
		}
		$closedLabels = [];
		foreach ($history::CLOSED as $status) {
			$closedLabels[$status] = $history::label($status);
		}
		return [
			'rows' => $rows,
			'statuses' => $statuses,
			'closed' => $closed,
			'closedLabels' => $closedLabels,
			'now' => $this->ms($now),
			'min' => $this->ms(max($min, $from)),
		];
	}

	/**
	 * Data (Y-m-d H:i:s, czas serwera) => milisekundy dla JS.
	 *
	 * @param string $dateTime
	 *
	 * @return int
	 */
	private function ms(string $dateTime): int
	{
		return strtotime($dateTime) * 1000;
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$params = \App\Json::decode(\App\Purifier::decodeHtml((string) $widget->get('data'))) ?: [];
		$data = \App\Privilege::isPermitted(Home_QuoteEnquiriesHistory_Model::MODULE) ? $this->getData($widget, $params) : ['rows' => []];
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('DATA', $data);
		$viewer->assign('EMPTY', !$data['rows']);
		$viewer->assign('SUBTITLE', Home_QuoteEnquiriesHistory_Model::countLabel(\count($data['rows'])) . ' · otwarte i zmienione w ostatnich ' . max(1, (int) ($params['days'] ?? 90)) . ' dniach · kliknij pasek, aby otworzyć zapytanie');
		$viewer->view($request->has('content') ? 'dashboards/QuoteEnquiriesChartContents.tpl' : 'dashboards/QuoteEnquiriesGantt.tpl', $moduleName);
	}
}
