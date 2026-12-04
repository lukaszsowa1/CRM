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
 * Gantt zapytań ('QuoteEnquiriesGantt') – oś czasu statusów z historii zmian; 'filter' + 'limit'
 * (maks. zapytań, domyślnie 40), pola w 'data': module 'SQuoteEnquiries', days – zapytania otwarte
 * oraz zmienione w ostatnich N dniach (domyślnie 90).
 * Przepływ zapytań ('QuoteEnquiriesFlow') – diagram Sankeya przejść między statusami; 'filter',
 * pola w 'data': module 'SQuoteEnquiries', days – zapytania utworzone w ostatnich N dniach (domyślnie 365).
 *
 * Widgety analiz (każdy na osobnej zakładce; przełączniki w nagłówku widgetu):
 *   'ActivityCalendar'  kalendarz aktywności – 'data' => ['days' => 365, 'metric' => 'orders'|'value'|'enquiries']
 *   'AccountsMap'       mapa kontrahentów (Leaflet) – współrzędne z u_yf_openstreetmap (cron OpenStreetMap)
 *   'RelationsGraph'    mapa powiązań kontrahenta – 'limit' = maks. rekordów w grupie (domyślnie 40)
 *   'RevenueTreemap'    drzewo przychodów: kategoria produktu → kontrahent → produkt
 *   'MyDay'             mój dzień – 'data' => ['upcomingDays' => 3, 'enquiries' => 5]
 *   'StaleEnquiries'    wiszące zapytania – 'limit', 'data' => ['days' => 7] (próg dni bez zmiany statusu)
 *   'LostCustomers'     klienci, którzy przestali zamawiać – 'limit'
 *   'KpiTiles'          kluczowe liczby (kafelki z trendem)
 *   'SalesTarget'       cel a wykonanie – 'data' => ['monthlyTarget' => kwota netto]
 *   'SalesForecast'     prognoza sprzedaży – 'data' => ['months' => 3]
 *   'CustomersPareto'   analiza ABC (Pareto)
 *   'ProductPairs'      produkty kupowane razem – 'data' => ['minOrders' => 3]
 *   'CustomersRfm'      segmentacja klientów (RFM)
 *   'CustomerCohorts'   kohorty klientów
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
		['module' => 'Home', 'widget' => 'QuoteEnquiriesGantt', 'label' => 'Zapytania ofertowe – Gantt', 'description' => 'Oś czasu statusów zapytań (Gantt)', 'icon' => 'ti ti-timeline'],
		['module' => 'Home', 'widget' => 'QuoteEnquiriesFlow', 'label' => 'Zapytania ofertowe – przepływ', 'description' => 'Przepływ zapytań między statusami (Sankey)', 'icon' => 'ti ti-arrows-split'],
		['module' => 'Home', 'widget' => 'ActivityCalendar', 'label' => 'Kalendarz aktywności', 'description' => 'Kalendarz aktywności (dni roku jako kratki)', 'icon' => 'ti ti-calendar-stats'],
		['module' => 'Home', 'widget' => 'AccountsMap', 'label' => 'Mapa kontrahentów', 'description' => 'Mapa kontrahentów (Leaflet)', 'icon' => 'ti ti-map-pin'],
		['module' => 'Home', 'widget' => 'RelationsGraph', 'label' => 'Mapa powiązań', 'description' => 'Graf powiązań kontrahenta', 'icon' => 'ti ti-affiliate'],
		['module' => 'Home', 'widget' => 'RevenueTreemap', 'label' => 'Drzewo przychodów', 'description' => 'Treemap sprzedaży', 'icon' => 'ti ti-layout-grid'],
		['module' => 'Home', 'widget' => 'MyDay', 'label' => 'Mój dzień', 'description' => 'Zadania, spotkania i moje zapytania', 'icon' => 'ti ti-sun'],
		['module' => 'Home', 'widget' => 'StaleEnquiries', 'label' => 'Wiszące zapytania', 'description' => 'Zapytania bez zmiany statusu od N dni', 'icon' => 'ti ti-hourglass'],
		['module' => 'Home', 'widget' => 'LostCustomers', 'label' => 'Klienci, którzy przestali zamawiać', 'description' => 'Klienci poza swoim rytmem zamówień', 'icon' => 'ti ti-user-off'],
		['module' => 'Home', 'widget' => 'KpiTiles', 'label' => 'Kluczowe liczby', 'description' => 'Kafelki KPI z trendem', 'icon' => 'ti ti-dashboard'],
		['module' => 'Home', 'widget' => 'SalesTarget', 'label' => 'Cel a wykonanie', 'description' => 'Wykonanie celu miesięcznego', 'icon' => 'ti ti-target-arrow'],
		['module' => 'Home', 'widget' => 'SalesForecast', 'label' => 'Prognoza sprzedaży', 'description' => 'Trend i prognoza na 3 miesiące', 'icon' => 'ti ti-chart-arrows-vertical'],
		['module' => 'Home', 'widget' => 'CustomersPareto', 'label' => 'Analiza ABC (Pareto)', 'description' => 'Udział klientów w sprzedaży', 'icon' => 'ti ti-chart-bar'],
		['module' => 'Home', 'widget' => 'ProductPairs', 'label' => 'Produkty kupowane razem', 'description' => 'Pary produktów w zamówieniach', 'icon' => 'ti ti-link'],
		['module' => 'Home', 'widget' => 'CustomersRfm', 'label' => 'Segmentacja klientów (RFM)', 'description' => 'Segmenty klientów RFM', 'icon' => 'ti ti-chart-dots'],
		['module' => 'Home', 'widget' => 'CustomerCohorts', 'label' => 'Kohorty klientów', 'description' => 'Powroty klientów wg miesiąca startu', 'icon' => 'ti ti-table'],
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
			[
				'widget' => 'QuoteEnquiriesGantt', // custom/modules/Home/dashboards/QuoteEnquiriesGantt.php
				'title' => 'Oś czasu zapytań',
				'w' => 12, 'h' => 8,
				'filter' => 'All',
				'limit' => 40, // maks. zapytań na wykresie
				'data' => ['module' => 'SQuoteEnquiries', 'days' => 90],
			],
		],
		'analizy' => [
			[
				'widget' => 'QuoteEnquiriesFlow', // custom/modules/Home/dashboards/QuoteEnquiriesFlow.php
				'title' => 'Przepływ zapytań ofertowych',
				'w' => 12, 'h' => 7,
				'filter' => 'All',
				'data' => ['module' => 'SQuoteEnquiries', 'days' => 365],
			],
		],
		'kalendarz' => [
			['widget' => 'ActivityCalendar', 'title' => 'Kalendarz aktywności', 'w' => 12, 'h' => 5, 'data' => ['days' => 365, 'metric' => 'orders']],
		],
		'mapa' => [
			['widget' => 'AccountsMap', 'title' => 'Mapa kontrahentów', 'w' => 12, 'h' => 10],
		],
		'powiazania' => [
			['widget' => 'RelationsGraph', 'title' => 'Mapa powiązań kontrahenta', 'w' => 12, 'h' => 10, 'limit' => 40],
		],
		'przychody' => [
			['widget' => 'RevenueTreemap', 'title' => 'Drzewo przychodów', 'w' => 12, 'h' => 10],
		],
		'moja-praca' => [
			['widget' => 'MyDay', 'title' => 'Mój dzień', 'w' => 6, 'h' => 8, 'data' => ['upcomingDays' => 3, 'enquiries' => 5]],
			['widget' => 'StaleEnquiries', 'title' => 'Wiszące zapytania', 'w' => 6, 'h' => 8, 'limit' => 15, 'data' => ['days' => 7]],
			['widget' => 'LostCustomers', 'title' => 'Klienci, którzy przestali zamawiać', 'w' => 12, 'h' => 6, 'limit' => 15],
		],
		'wyniki' => [
			['widget' => 'KpiTiles', 'title' => 'Kluczowe liczby', 'w' => 12, 'h' => 3],
			['widget' => 'SalesTarget', 'title' => 'Cel a wykonanie', 'w' => 12, 'h' => 6, 'data' => ['monthlyTarget' => 750000]], // cel miesięczny, zł netto
			['widget' => 'SalesForecast', 'title' => 'Prognoza sprzedaży', 'w' => 12, 'h' => 6, 'data' => ['months' => 3]],
		],
		'analiza-klientow' => [
			['widget' => 'CustomersPareto', 'title' => 'Analiza ABC (Pareto)', 'w' => 6, 'h' => 7],
			['widget' => 'ProductPairs', 'title' => 'Produkty kupowane razem', 'w' => 6, 'h' => 7, 'data' => ['minOrders' => 3]],
			['widget' => 'CustomersRfm', 'title' => 'Segmentacja klientów (RFM)', 'w' => 6, 'h' => 7],
			['widget' => 'CustomerCohorts', 'title' => 'Kohorty klientów', 'w' => 6, 'h' => 7],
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
		'Analizy' => [
			'roles' => [
				'*' => 'analizy',
			],
		],
		'Kalendarz aktywności' => ['roles' => ['*' => 'kalendarz']],
		'Mapa kontrahentów' => ['roles' => ['*' => 'mapa']],
		'Mapa powiązań' => ['roles' => ['*' => 'powiazania']],
		'Drzewo przychodów' => ['roles' => ['*' => 'przychody']],
		'Moja praca' => ['roles' => ['*' => 'moja-praca']],
		'Wyniki' => ['roles' => ['*' => 'wyniki']],
		'Analiza klientów' => ['roles' => ['*' => 'analiza-klientow']],
	],
];
