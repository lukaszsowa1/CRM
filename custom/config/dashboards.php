<?php
/**
 * Custom: konfiguracja pulpitów (panel startowy) jako kod.
 *
 * Po zmianie uruchom:  php custom/bin/dashboard-sync.php [--dry-run]
 *
 * - layouts:  nazwane zestawy widgetów; kolejność = kolejność na pulpicie
 *             (układ od lewej, 12 kolumn – w: 6 to pół ekranu, w: 12 cała szerokość).
 * - roles:    nazwa roli (jak w Ustawienia → Role) => układ, na dwa sposoby:
 *               'Nazwa roli' => 'uklad'                                  – tylko ta rola,
 *               'Nazwa roli' => ['layout' => 'uklad', 'subroles' => true] – ta rola i jej podrole
 *                                                                          (bez własnego wpisu).
 *             Klucz '*' (opcjonalny) = układ dla ról bez wpisu. Rola bez układu ma pusty pulpit.
 *             Dotyczy zakładki głównej pulpitu.
 * - tabs:     dodatkowe zakładki pulpitu: 'Nazwa zakładki' => ['roles' => [... jak w 'roles' ...]].
 *             Brakująca zakładka jest zakładana przy synchronizacji. Zakładki widzą wszyscy
 *             użytkownicy; rola bez układu na danej zakładce ma tam pusty pulpit.
 * - register: własne widgety (custom/modules/<Moduł>/dashboards/<Nazwa>.php),
 *             które skrypt rejestruje w systemie, jeśli jeszcze ich nie ma.
 *             'description' i 'icon' (klasa ikony Tabler) – opis kafelka w oknie „Konfiguracja pulpitów”.
 *
 * Pola widgetu w układzie:
 *   widget   (wymagane) nazwa widgetu, np. 'DemoChart', 'MiniList', 'ChartFilter'
 *   module   moduł widgetu, domyślnie 'Home'
 *   title    tytuł na pulpicie
 *   w, h     szerokość (1–12) i wysokość (w wierszach po ok. 70 px), domyślnie 4 × 4
 *   filter   nazwa filtra (widoku listy) modułu z data['module'] – zamiast filterid,
 *            bo id filtrów różnią się między instalacjami
 *   filterid, data, limit, cache  – parametry widgetów standardowych
 *   owners   wybór właściciela rekordów (widgety z listą właścicieli, np. MiniList):
 *            ['default' => 'all'|'mine', 'available' => ['mine', 'all', 'users', 'groups']]
 *
 * Zapytania ofertowe (własny widget 'QuoteEnquiries'): 'filter' + 'limit', pola w 'data':
 *   module     'SQuoteEnquiries'
 *   statuses   (opcjonalnie) tylko te statusy, np. ['PLL_DRAFT', 'PLL_IN_REALIZATION']
 *   emptyText  komunikat przy pustej liście; emptyIcon – ikona (domyślnie 'ti ti-confetti')
 *
 * Kanban zapytań ofertowych (własny widget 'QuoteEnquiriesKanban'): kolumny = statusy, przeciągnięcie
 * karty zmienia status, „+” w kolumnie tworzy zapytanie z tym statusem. 'filter' (opcjonalnie) + 'limit'
 * (maks. kart w kolumnie, domyślnie 30), pola w 'data':
 *   module     'SQuoteEnquiries' (wymagane, gdy podano 'filter')
 *   statuses   (opcjonalnie) tylko te kolumny, np. ['PLL_DRAFT', 'PLL_IN_REALIZATION']
 *
 * Lista rekordów (standardowy widget 'MiniList'): 'filter' + 'limit' (liczba wierszy), pola w 'data':
 *   module   moduł, np. 'SQuoteEnquiries'
 *   fields   kolumny – nazwy pól, np. ['subject', 'squoteenquiries_status']

 *
 * Wykres z filtru (widget 'ChartFilter'), pola w 'data':
 *   module      moduł filtra, np. 'Accounts'
 *   chartType   Pie | Donut | Bar | Horizontal | Line | LinePlain | Funnel | Table
 *   valueType   count (liczba rekordów) | sum | avg (wtedy też valueField – pole liczbowe)
 *   groupField  nazwa pola grupującego, np. 'legal_form'
 *   sortOrder   ASC | DESC (opcjonalnie)
 */
return [
	'register' => [
		['module' => 'Home', 'widget' => 'DemoChart', 'label' => 'Przykładowy wykres', 'description' => 'Wykres słupkowy – sprzedaż netto wg miesięcy', 'icon' => 'ti ti-chart-bar'],
		['module' => 'Home', 'widget' => 'DemoTable', 'label' => 'Przykładowa tabela', 'description' => 'Tabela (dane przykładowe)', 'icon' => 'ti ti-table'],
		['module' => 'Home', 'widget' => 'DemoCombo', 'label' => 'Przykładowy wykres złożony', 'description' => 'Wykres złożony: słupki + linia (dane przykładowe)', 'icon' => 'ti ti-chart-line'],
		['module' => 'Home', 'widget' => 'DemoHeatmap', 'label' => 'Przykładowa mapa ciepła', 'description' => 'Mapa ciepła (dane przykładowe)', 'icon' => 'ti ti-grid-dots'],
		['module' => 'Home', 'widget' => 'QuoteEnquiries', 'label' => 'Zapytania ofertowe – lista', 'description' => 'Lista rekordów', 'icon' => 'ti ti-list-details'],
		['module' => 'Home', 'widget' => 'QuoteEnquiriesKanban', 'label' => 'Zapytania ofertowe – kanban', 'description' => 'Kanban: statusy jako kolumny, przeciąganie zmienia status', 'icon' => 'ti ti-layout-kanban'],
	],

	'layouts' => [
		'zarzad' => [
			[
				'widget' => 'DemoChart',
				'title' => 'Sprzedaż miesięczna',
				'w' => 6, 'h' => 6,
				'filter' => 'All', // Zamówienia → filtr „Wszystkie”; wykres liczy wszystkie rekordy z filtra
				'data' => ['module' => 'SSingleOrders'],
			],
			[
				'widget' => 'QuoteEnquiries', // własny widget: custom/modules/Home/dashboards/QuoteEnquiries.php
				'title' => 'Zapytania ofertowe',
				'w' => 6, 'h' => 6,
				'filter' => 'All', // Zapytania ofertowe → filtr „Wszystkie”
				'limit' => 8,
				'data' => [
					'module' => 'SQuoteEnquiries',
					// tylko otwarte (bez „Wykonane” i „Anulowane”); usuń klucz, aby pokazać wszystkie z filtra
					'statuses' => ['PLL_DRAFT', 'PLL_IN_REALIZATION', 'PLL_FOR_VERIFICATION'],
					'emptyText' => 'Brak zapytań do przeprocesowania',
					'emptyIcon' => 'ti ti-confetti',
				],
			],
			[
				'widget' => 'ChartFilter',
				'title' => 'Kontrahenci wg formy prawnej',
				'w' => 4, 'h' => 4,
				'filter' => 'All', // Kontrahenci → filtr „Wszystkie” (na TEST id 4)
				'data' => ['module' => 'Accounts', 'chartType' => 'Donut', 'valueType' => 'count', 'groupField' => 'legal_form'],
			],
			['widget' => 'DemoCombo', 'title' => 'Przychód i marża', 'w' => 4, 'h' => 4],
			['widget' => 'DemoHeatmap', 'title' => 'Aktywność zespołu', 'w' => 4, 'h' => 4],
		],
		'zapytania' => [
			[
				'widget' => 'QuoteEnquiriesKanban', // własny widget: custom/modules/Home/dashboards/QuoteEnquiriesKanban.php
				'title' => 'Zapytania ofertowe',
				'w' => 12, 'h' => 10,
				'filter' => 'All', // Zapytania ofertowe → filtr „Wszystkie”
				'limit' => 30, // maks. kart w kolumnie
				'data' => ['module' => 'SQuoteEnquiries'],
			],
		],
	],

	'roles' => [
		'Board of Management' => 'zarzad',
	],

	'tabs' => [
		'Zapytania ofertowe' => [
			'roles' => [
				'*' => 'zapytania', // wszystkie role; kanban pokazuje tylko rekordy, do których użytkownik ma dostęp
			],
		],
	],
];
