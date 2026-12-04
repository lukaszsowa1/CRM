<?php
/**
 * Custom: widget „Przepływ zapytań” – diagram Sankeya: jak zapytania ofertowe przechodzą przez statusy.
 *
 * Węzły: „Nowe zapytania” + statusy (kolumny wg etapu). Szerokość strumienia = liczba zapytań, które
 * przeszły daną drogą (każde zapytanie liczone raz na połączenie). Diagram Sankeya nie może mieć cykli,
 * więc cofnięcia do wcześniejszego etapu (np. Do weryfikacji → W realizacji) nie są rysowane –
 * ich liczba jest w podsumowaniu pod tytułem.
 *
 * Konfiguracja w custom/config/dashboards.php:
 *   'filter'  nazwa filtra (widoku listy) – zawęża rekordy (opcjonalnie),
 *   'data'    ['module' => 'SQuoteEnquiries', 'days' => 365] – zapytania utworzone w ostatnich 'days' dniach.
 * Historia statusów: Home_QuoteEnquiriesHistory_Model.
 */
class Home_QuoteEnquiriesFlow_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var string Węzeł startowy. */
	private const START = 'Nowe zapytania';

	/**
	 * Dane wykresu dla JS.
	 *
	 * @param Vtiger_Widget_Model $widget
	 * @param int                 $days
	 *
	 * @return array
	 */
	public function getData(Vtiger_Widget_Model $widget, int $days): array
	{
		$history = 'Home_QuoteEnquiriesHistory_Model';
		$query = $history::getQueryGenerator((int) $widget->get('filterid'))->createQuery();
		$query->andWhere(['>=', 'vtiger_crmentity.createdtime', date('Y-m-d H:i:s', strtotime("-{$days} days"))]);
		$records = $query->all();
		$changes = $history::getChanges(array_map('intval', array_column($records, 'id')));

		$links = [];
		$backward = 0;
		$final = [];
		foreach ($records as $record) {
			$path = $history::getPath($record, $changes[(int) $record['id']] ?? []);
			if (!$path) {
				continue;
			}
			$seen = [];
			$add = function (string $from, string $to) use (&$links, &$seen) {
				$key = $from . '>' . $to;
				if (!isset($seen[$key])) {
					$seen[$key] = true;
					$links[$key] = ($links[$key] ?? 0) + 1;
				}
			};
			$add(self::START, $path[0]);
			for ($i = 1, $n = \count($path); $i < $n; ++$i) {
				$from = $path[$i - 1];
				$to = $path[$i];
				if ($this->stage($to) > $this->stage($from)) {
					$add($from, $to);
				} else {
					++$backward;
				}
			}
			$last = end($path);
			$final[$last] = ($final[$last] ?? 0) + 1;
		}

		$used = [];
		$linkData = [];
		foreach ($links as $key => $count) {
			[$from, $to] = explode('>', $key);
			$used[$from] = $used[$to] = true;
			$linkData[] = ['source' => $this->name($from), 'target' => $this->name($to), 'value' => $count];
		}
		$nodes = [];
		if (isset($used[self::START])) {
			$nodes[] = ['name' => self::START, 'depth' => 0, 'itemStyle' => ['color' => '#01374d']];
		}
		foreach ($history::STATUSES as $status => $info) {
			if (isset($used[$status])) {
				$nodes[] = ['name' => $history::label($status), 'depth' => $info['stage'], 'itemStyle' => ['color' => $info['color']]];
			}
		}
		$summary = [];
		foreach ($history::STATUSES as $status => $info) {
			if (!empty($final[$status])) {
				$summary[] = $history::label($status) . ': ' . $final[$status];
			}
		}
		return [
			'nodes' => $nodes,
			'links' => $linkData,
			'total' => \count($records),
			'backward' => $backward,
			'summary' => $summary,
		];
	}

	/**
	 * Etap statusu (węzeł startowy = 0).
	 *
	 * @param string $status
	 *
	 * @return int
	 */
	private function stage(string $status): int
	{
		return Home_QuoteEnquiriesHistory_Model::STATUSES[$status]['stage'] ?? 0;
	}

	/**
	 * Nazwa węzła (etykieta statusu albo węzeł startowy).
	 *
	 * @param string $status
	 *
	 * @return string
	 */
	private function name(string $status): string
	{
		return self::START === $status ? $status : Home_QuoteEnquiriesHistory_Model::label($status);
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$params = \App\Json::decode(\App\Purifier::decodeHtml((string) $widget->get('data'))) ?: [];
		$days = max(1, (int) ($params['days'] ?? 365));
		$data = \App\Privilege::isPermitted(Home_QuoteEnquiriesHistory_Model::MODULE) ? $this->getData($widget, $days) : ['links' => [], 'total' => 0, 'backward' => 0, 'summary' => []];
		$subtitle = Home_QuoteEnquiriesHistory_Model::countLabel($data['total']) . ' z ostatnich ' . $days . ' dni';
		if ($data['summary']) {
			$subtitle .= ' · obecnie ' . implode(', ', $data['summary']);
		}
		if ($data['backward']) {
			$subtitle .= ' · cofnięcia do wcześniejszego etapu: ' . $data['backward'];
		}
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('DATA', $data);
		$viewer->assign('EMPTY', !$data['links']);
		$viewer->assign('SUBTITLE', $subtitle);
		$viewer->view($request->has('content') ? 'dashboards/QuoteEnquiriesChartContents.tpl' : 'dashboards/QuoteEnquiriesFlow.tpl', $moduleName);
	}
}
