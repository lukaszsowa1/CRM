<?php
/**
 * Custom: widget „Mapa powiązań” – graf wybranego kontrahenta: kontrahent → grupy (osoby kontaktowe,
 * zapytania ofertowe, zamówienia) → rekordy; zamówienia łączą się też z osobą kontaktową z zamówienia.
 * Grupy i osoby rozwija się kliknięciem (JS), dwuklik otwiera rekord.
 *
 * Kontrahent: przełącznik w nagłówku (na górze kontrahenci z kontaktami, zapytaniami i zamówieniami).
 * Konfiguracja w custom/config/dashboards.php: 'limit' – maks. rekordów w grupie (domyślnie 40, najnowsze).
 * Uwzględnia uprawnienia użytkownika do rekordów (QueryGenerator).
 */
class Home_RelationsGraph_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var int Liczba kontrahentów na liście wyboru. */
	private const ACCOUNTS_IN_SELECT = 40;

	/**
	 * Kontrahenci z największą liczbą powiązanych rekordów: id => etykieta z liczbą.
	 *
	 * @return string[]
	 */
	public function getAccountOptions(): array
	{
		$counts = $kinds = [];
		$sources = [
			['SSingleOrders', 'u_yf_ssingleorders.accountid'],
			['SQuoteEnquiries', 'u_yf_squoteenquiries.accountid'],
			['Contacts', 'vtiger_contactdetails.parentid'],
		];
		foreach ($sources as [$module, $column]) {
			if (!\App\Privilege::isPermitted($module)) {
				continue;
			}
			$queryGenerator = new \App\QueryGenerator($module);
			$queryGenerator->setFields(['id']);
			$query = $queryGenerator->createQuery();
			$query->select(['account' => $column, 'n' => new \yii\db\Expression('COUNT(*)')])
				->andWhere(['>', $column, 0])->groupBy([$column])->orderBy([]);
			foreach ($query->all() as $row) {
				$counts[(int) $row['account']] = ($counts[(int) $row['account']] ?? 0) + (int) $row['n'];
				$kinds[(int) $row['account']] = ($kinds[(int) $row['account']] ?? 0) + 1;
			}
		}
		// najpierw kontrahenci z wszystkimi rodzajami powiązań (kontakty, zapytania, zamówienia), potem wg liczby
		uksort($counts, fn ($a, $b) => [$kinds[$b], $counts[$b]] <=> [$kinds[$a], $counts[$a]]);
		$options = [];
		foreach ($counts as $accountId => $count) {
			if (\count($options) >= self::ACCOUNTS_IN_SELECT) {
				break;
			}
			if ('Accounts' === \App\Record::getType($accountId) && \App\Privilege::isPermitted('Accounts', 'DetailView', $accountId)) {
				$options[$accountId] = \App\Purifier::decodeHtml(\App\Record::getLabel($accountId)) . " ({$count})";
			}
		}
		return $options;
	}

	/**
	 * Rekordy modułu powiązane z kontrahentem (najnowsze).
	 *
	 * @param string   $module
	 * @param string   $column   kolumna powiązania z kontrahentem
	 * @param string[] $fields
	 * @param int      $accountId
	 * @param int      $limit
	 *
	 * @return array
	 */
	private function getRelated(string $module, string $column, array $fields, int $accountId, int $limit): array
	{
		if (!\App\Privilege::isPermitted($module)) {
			return [];
		}
		$queryGenerator = new \App\QueryGenerator($module);
		$queryGenerator->setFields(array_merge(['id'], $fields));
		$queryGenerator->addNativeCondition([$column => $accountId]);
		return $queryGenerator->createQuery()->orderBy(['vtiger_crmentity.createdtime' => SORT_DESC])->limit($limit)->all();
	}

	/**
	 * Graf kontrahenta: węzły i krawędzie dla JS.
	 *
	 * @param int $accountId
	 * @param int $limit
	 *
	 * @return array
	 */
	public function getGraph(int $accountId, int $limit): array
	{
		$url = fn (string $module, int $id) => "index.php?module={$module}&view=Detail&record={$id}";
		$nodes = [['id' => 'a', 'name' => \App\Purifier::decodeHtml(\App\Record::getLabel($accountId)), 'type' => 'account', 'url' => $url('Accounts', $accountId)]];
		$links = [];

		$contacts = $this->getRelated('Contacts', 'vtiger_contactdetails.parentid', ['firstname', 'lastname', 'jobtitle'], $accountId, $limit);
		$enquiries = $this->getRelated('SQuoteEnquiries', 'u_yf_squoteenquiries.accountid', ['subject', 'squoteenquiries_no', 'squoteenquiries_status'], $accountId, $limit);
		$orders = $this->getRelated('SSingleOrders', 'u_yf_ssingleorders.accountid', ['subject', 'ssingleorders_no', 'sum_total', 'contactid', 'createdtime', 'ssingleorders_status'], $accountId, $limit);

		$groups = [
			'contacts' => ['Osoby kontaktowe', \count($contacts)],
			'enquiries' => ['Zapytania ofertowe', \count($enquiries)],
			'orders' => ['Zamówienia', \count($orders)],
		];
		foreach ($groups as $key => [$label, $count]) {
			if ($count) {
				$nodes[] = ['id' => "g:{$key}", 'name' => "{$label} ({$count})", 'type' => 'group', 'group' => $key];
				$links[] = ['source' => 'a', 'target' => "g:{$key}"];
			}
		}
		$contactIds = [];
		foreach ($contacts as $row) {
			$id = (int) $row['id'];
			$contactIds[$id] = true;
			$nodes[] = [
				'id' => "c:{$id}", 'type' => 'contact', 'group' => 'contacts', 'url' => $url('Contacts', $id),
				'name' => trim(\App\Purifier::decodeHtml($row['firstname'] . ' ' . $row['lastname'])),
				'info' => \App\Purifier::decodeHtml((string) $row['jobtitle']),
			];
			$links[] = ['source' => 'g:contacts', 'target' => "c:{$id}"];
		}
		foreach ($enquiries as $row) {
			$id = (int) $row['id'];
			$nodes[] = [
				'id' => "e:{$id}", 'type' => 'enquiry', 'group' => 'enquiries', 'url' => $url('SQuoteEnquiries', $id),
				'name' => \App\Purifier::decodeHtml($row['squoteenquiries_no'] . ' ' . $row['subject']),
				'info' => \App\Language::translate($row['squoteenquiries_status'], 'SQuoteEnquiries', false, false),
			];
			$links[] = ['source' => 'g:enquiries', 'target' => "e:{$id}"];
		}
		foreach ($orders as $row) {
			$id = (int) $row['id'];
			$contactId = (int) $row['contactid'];
			$nodes[] = [
				'id' => "o:{$id}", 'type' => 'order', 'group' => 'orders', 'url' => $url('SSingleOrders', $id),
				'name' => \App\Purifier::decodeHtml($row['ssingleorders_no'] . ' ' . $row['subject']),
				'info' => number_format((float) $row['sum_total'], 0, ',', ' ') . ' zł netto · '
					. \App\Fields\Date::formatToDisplay(substr($row['createdtime'], 0, 10)) . ' · '
					. \App\Language::translate($row['ssingleorders_status'], 'SSingleOrders', false, false),
				'value' => (float) $row['sum_total'],
				'contact' => isset($contactIds[$contactId]) ? "c:{$contactId}" : null,
			];
			$links[] = ['source' => 'g:orders', 'target' => "o:{$id}"];
			if (isset($contactIds[$contactId])) {
				$links[] = ['source' => "c:{$contactId}", 'target' => "o:{$id}", 'viaContact' => true];
			}
		}
		return ['nodes' => $nodes, 'links' => $links, 'counts' => array_map(fn ($g) => $g[1], $groups)];
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$limit = (int) ($widget->get('limit') ?: 40);
		$options = \App\Privilege::isPermitted('Accounts') ? $this->getAccountOptions() : [];
		$accountId = $request->getInteger('account');
		if (!isset($options[$accountId])) {
			$accountId = (int) array_key_first($options);
		}
		$graph = $accountId ? $this->getGraph($accountId, $limit) : ['nodes' => [], 'links' => [], 'counts' => []];
		$summary = '';
		if ($accountId) {
			$c = $graph['counts'];
			$summary = 'Osoby kontaktowe: <b>' . ($c['contacts'] ?? 0) . '</b> · zapytania: <b>' . ($c['enquiries'] ?? 0) . '</b> · zamówienia: <b>' . ($c['orders'] ?? 0) . '</b>'
				. ' · kliknij grupę lub osobę, aby rozwinąć · dwuklik otwiera rekord';
		}
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', 'Kontrahent → osoby kontaktowe → zapytania → zamówienia');
		$viewer->assign('FILTERS', $options ? [['name' => 'account', 'label' => 'Kontrahent:', 'options' => $options, 'selected' => $accountId]] : []);
		$viewer->assign('DATA', $graph);
		$viewer->assign('SUMMARY', $summary);
		$viewer->assign('LEGEND', [
			['label' => 'Kontrahent', 'color' => '#01374d'],
			['label' => 'Osoba kontaktowa', 'color' => '#12a150'],
			['label' => 'Zapytanie ofertowe', 'color' => '#d98a0b'],
			['label' => 'Zamówienie', 'color' => '#2e78c7'],
		]);
		$viewer->assign('EMPTY', !$accountId);
		$viewer->assign('EMPTY_TEXT', 'Brak kontrahentów z powiązanymi rekordami');
		$viewer->view($request->has('content') ? 'dashboards/AnalyticsContents.tpl' : 'dashboards/RelationsGraph.tpl', $moduleName);
	}
}
