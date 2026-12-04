<?php
/**
 * Custom: synchronizacja pulpitów (panel startowy) z pliku custom/config/dashboards.php.
 *
 * Doprowadza konfigurację widgetów ról (Ustawienia → Widgety) do stanu z pliku:
 * zakłada brakujące, podmienia zmienione i usuwa zbędne. Usunięcie lub zmiana widgetu
 * usuwa też jego kopie u użytkowników (klucz obcy ON DELETE CASCADE); YetiForce wstawia
 * nową wersję przy następnym wejściu użytkownika na pulpit. Można uruchamiać wielokrotnie.
 *
 * Używane przez: custom/bin/dashboard-sync.php (CLI) i Home_DashboardSync_Action (przycisk admina).
 */
class Home_DashboardSync_Model
{
	/** @var string Moduł pulpitu. */
	public const DASHBOARD_MODULE = 'Home';

	/** @var int u_yf_dashboard_type: LBL_MAIN_PAGE */
	public const DASHBOARD_ID = 1;

	/** @var string[] Kolumny porównywane przy wykrywaniu zmian. */
	private const COMPARE_KEYS = ['linkid', 'filterid', 'title', 'data', 'size', 'limit', 'isdefault', 'owners', 'cache'];

	/** @var bool Tryb podglądu – bez zapisu. */
	private $dryRun = false;

	/** @var string[] Raport z przebiegu. */
	private $lines = [];

	/** @var array Raport per rola (do okna podglądu). */
	private $report = [];

	/** @var array Opisy typów widgetów z sekcji 'register': widget => ['description', 'icon']. */
	private $types = [];

	/** @var array[] Opisy wbudowanych widgetów YetiForce. */
	private const BUILTIN_TYPES = [
		'ChartFilter' => ['description' => 'Wykres z filtra', 'icon' => 'ti ti-chart-donut'],
		'MiniList' => ['description' => 'Lista rekordów z filtra', 'icon' => 'ti ti-list'],
	];

	/** @var string[] Typy wykresu ChartFilter => nazwa. */
	private const CHART_TYPES = [
		'Bar' => 'słupkowy', 'Horizontal' => 'poziomy', 'Line' => 'liniowy', 'LinePlain' => 'liniowy',
		'Pie' => 'kołowy', 'Donut' => 'pierścieniowy', 'Funnel' => 'lejek', 'Table' => 'tabela',
	];

	/**
	 * Uruchom synchronizację.
	 *
	 * @param bool $dryRun true = tylko podgląd
	 *
	 * @throws \App\Exceptions\AppException błąd konfiguracji (nic nie zostaje zapisane)
	 *
	 * @return array ['lines' => string[], 'changes' => int, 'summary' => string, 'dryRun' => bool,
	 *               'roles' => per rola: roleId, roleName, depth, layout, source, status, current, widgets[]]
	 */
	public function run(bool $dryRun = false): array
	{
		$this->dryRun = $dryRun;
		$this->lines = [];
		$this->report = [];
		$config = require ROOT_DIRECTORY . '/custom/config/dashboards.php';
		$layouts = $config['layouts'] ?? [];
		$this->types = [];
		foreach ($config['register'] ?? [] as $item) {
			$this->types[$item['widget']] = [
				'description' => $item['description'] ?? $item['label'] ?? $item['widget'],
				'icon' => $item['icon'] ?? 'ti ti-layout-dashboard',
			];
		}
		$roles = $this->getRoles();
		[$assignments, $default] = $this->getAssignments($config['roles'] ?? [], $layouts, $roles);
		$tabId = \App\Module::getModuleId(self::DASHBOARD_MODULE);
		$db = \App\Db::getInstance();

		$changes = 0;
		$transaction = $dryRun ? null : $db->beginTransaction();
		try {
			$this->registerWidgets($config['register'] ?? [], $tabId);
			foreach ($roles as $roleId => $role) {
				[$layout, $source] = $this->layoutForRole($roleId, $roles, $assignments, $default);
				$desired = $widgets = [];
				foreach ($layout ? $layouts[$layout] : [] as $spec) {
					$desired[] = $this->templateRow($spec);
					$widgets[] = $this->describeWidget($spec);
				}
				$blockIds = (new \App\Db\Query())->select(['id'])->from('vtiger_module_dashboard_blocks')
					->where(['authorized' => $roleId, 'tabid' => $tabId, 'dashboard_id' => self::DASHBOARD_ID])
					->orderBy(['id' => SORT_ASC])->column();
				$current = $blockIds ? (new \App\Db\Query())->from('vtiger_module_dashboard')
					->where(['blockid' => $blockIds])->orderBy(['id' => SORT_ASC])->all() : [];
				$same = \count($blockIds) <= 1 && array_map([$this, 'normalize'], $current) == array_map([$this, 'normalize'], $desired);
				$this->report[] = [
					'roleId' => $roleId,
					'roleName' => $role['rolename'],
					'depth' => substr_count($role['parentrole'], '::'),
					'layout' => $layout,
					'source' => $source,
					'status' => $same ? ($desired ? 'ok' : 'none') : ($desired ? 'update' : 'remove'),
					'current' => \count($current),
					'widgets' => $widgets,
				];
				if ($same) {
					continue;
				}
				++$changes;
				$label = "{$role['rolename']} ({$roleId})";
				$this->lines[] = $desired
					? "~ {$label}: układ '{$layout}' – " . \count($desired) . ' widget(y) (było ' . \count($current) . ')'
					: "- {$label}: usuwam " . \count($current) . ' widget(y) i konfigurację roli';
				if (!$dryRun) {
					$this->applyRole($roleId, $tabId, $blockIds, $desired);
				}
			}
			if ($transaction) {
				$transaction->commit();
			}
		} catch (\Throwable $e) {
			if ($transaction) {
				$transaction->rollBack();
			}
			throw $e;
		}
		$summary = ($changes ? "Zmienione role: {$changes}" : 'Brak zmian – pulpity zgodne z konfiguracją.')
			. ($dryRun ? ' (podgląd, nic nie zapisano)' : '');
		$layoutReport = [];
		foreach ($layouts as $name => $specs) {
			$layoutReport[$name] = [
				'widgets' => array_map([$this, 'describeWidget'], $specs),
				'roles' => array_values(array_map(fn ($r) => $r['roleName'], array_filter($this->report, fn ($r) => $r['layout'] === $name))),
			];
		}
		return [
			'lines' => $this->lines, 'changes' => $changes, 'summary' => $summary, 'dryRun' => $dryRun,
			'roles' => $this->report, 'layouts' => $layoutReport,
		];
	}

	/**
	 * Opis widgetu do okna podglądu: tytuł, typ (opis + ikona), wymiary, źródło danych.
	 *
	 * @param array $spec wpis z 'layouts'
	 *
	 * @return array
	 */
	private function describeWidget(array $spec): array
	{
		$name = $spec['widget'];
		$type = $this->types[$name] ?? self::BUILTIN_TYPES[$name] ?? ['description' => $name, 'icon' => 'ti ti-layout-dashboard'];
		$data = $spec['data'] ?? [];
		$details = [];
		$module = $data['module'] ?? '';
		if ($module) {
			$details[] = \App\Language::translate($module, $module) . (!empty($spec['filter']) ? ' · filtr ' . \App\Language::translate($spec['filter'], $module) : '');
		}
		if ('ChartFilter' === $name) {
			$chart = self::CHART_TYPES[$data['chartType'] ?? ''] ?? ($data['chartType'] ?? '');
			$type['description'] .= $chart ? " ({$chart})" : '';
			$type['icon'] = \in_array($data['chartType'] ?? '', ['Pie', 'Donut']) ? 'ti ti-chart-donut' : 'ti ti-chart-bar';
			if (!empty($data['groupField']) && $module) {
				$field = \Vtiger_Module_Model::getInstance($module)->getFieldByName($data['groupField']);
				$details[] = 'grupowanie: ' . ($field ? \App\Language::translate($field->getFieldLabel(), $module) : $data['groupField']);
			}
		}
		if (!empty($data['statuses'])) {
			$details[] = 'statusy: ' . \count((array) $data['statuses']);
		}
		$w = max(1, min(12, (int) ($spec['w'] ?? 4)));
		$h = max(1, (int) ($spec['h'] ?? 4));
		return [
			'title' => $spec['title'] ?? $name,
			'widget' => $name,
			'description' => $type['description'],
			'icon' => $type['icon'],
			'w' => $w,
			'h' => $h,
			'size' => "{$w}×{$h}",
			'details' => $details,
		];
	}

	/**
	 * Błąd konfiguracji.
	 *
	 * @param string $message
	 *
	 * @throws \App\Exceptions\AppException
	 */
	private function fail(string $message): void
	{
		throw new \App\Exceptions\AppException($message);
	}

	/**
	 * Role z bazy: roleid => wiersz.
	 *
	 * @return array
	 */
	private function getRoles(): array
	{
		$roles = [];
		foreach ((new \App\Db\Query())->select(['roleid', 'rolename', 'parentrole'])->from('vtiger_role')->orderBy(['parentrole' => SORT_ASC])->all() as $row) {
			$roles[$row['roleid']] = $row;
		}
		return $roles;
	}

	/**
	 * Przypisania ról z konfiguracji (po nazwie roli) + układ domyślny '*'.
	 *
	 * @param array $roleMap
	 * @param array $layouts
	 * @param array $roles
	 *
	 * @return array [roleid => ['layout' => ..., 'subroles' => bool], default layout|null]
	 */
	private function getAssignments(array $roleMap, array $layouts, array $roles): array
	{
		$roleIdByName = [];
		foreach ($roles as $roleId => $row) {
			$roleIdByName[$row['rolename']] = isset($roleIdByName[$row['rolename']]) ? false : $roleId;
		}
		$assignments = [];
		$default = null;
		foreach ($roleMap as $roleName => $value) {
			$entry = \is_array($value) ? $value : ['layout' => $value];
			$entry += ['subroles' => false];
			if (!isset($entry['layout'], $layouts[$entry['layout']])) {
				$this->fail("Rola '{$roleName}': nieznany układ '" . ($entry['layout'] ?? '') . "'.");
			}
			if ('*' === $roleName) {
				$default = $entry['layout'];
				continue;
			}
			if (!isset($roleIdByName[$roleName])) {
				$this->fail("Rola '{$roleName}' nie istnieje w bazie.");
			}
			if (false === $roleIdByName[$roleName]) {
				$this->fail("Nazwa roli '{$roleName}' występuje w bazie więcej niż raz.");
			}
			$assignments[$roleIdByName[$roleName]] = $entry;
		}
		return [$assignments, $default];
	}

	/**
	 * Adres widgetu w vtiger_links.
	 *
	 * @param string $module
	 * @param string $widget
	 *
	 * @return string
	 */
	private function widgetUrl(string $module, string $widget): string
	{
		return "index.php?module={$module}&view=ShowWidget&name={$widget}";
	}

	/**
	 * Rejestracja własnych widgetów z sekcji 'register'.
	 *
	 * @param array $items
	 * @param int   $tabId
	 */
	private function registerWidgets(array $items, int $tabId): void
	{
		foreach ($items as $item) {
			$url = $this->widgetUrl($item['module'] ?? self::DASHBOARD_MODULE, $item['widget']);
			if ((new \App\Db\Query())->from('vtiger_links')->where(['linktype' => 'DASHBOARDWIDGET', 'linkurl' => $url])->exists()) {
				continue;
			}
			$this->lines[] = "+ rejestracja widgetu {$item['widget']}";
			if (!$this->dryRun) {
				\App\Db::getInstance()->createCommand()->insert('vtiger_links', [
					'tabid' => $tabId,
					'linktype' => 'DASHBOARDWIDGET',
					'linklabel' => $item['label'] ?? $item['widget'],
					'linkurl' => $url,
				])->execute();
			}
		}
	}

	/**
	 * Id widgetu w vtiger_links.
	 *
	 * @param array $spec
	 *
	 * @return int
	 */
	private function linkId(array $spec): int
	{
		$url = $this->widgetUrl($spec['module'] ?? self::DASHBOARD_MODULE, $spec['widget']);
		$id = (new \App\Db\Query())->select(['linkid'])->from('vtiger_links')
			->where(['linktype' => 'DASHBOARDWIDGET', 'linkurl' => $url])->scalar();
		if (!$id) {
			if ($this->dryRun) {
				return 0; // widget zostanie zarejestrowany przy zapisie
			}
			$this->fail("Widget '{$spec['widget']}' nie jest zarejestrowany (dodaj go do 'register').");
		}
		return (int) $id;
	}

	/**
	 * Id filtra (widoku listy) po nazwie: pole 'filter' + moduł z data['module'].
	 * Nazwa zamiast id, bo id filtrów mogą się różnić między TEST a PROD.
	 *
	 * @param array $spec
	 *
	 * @return string
	 */
	private function filterIdByName(array $spec): string
	{
		if (empty($spec['filter'])) {
			return '';
		}
		$module = $spec['data']['module'] ?? null;
		if (!$module) {
			$this->fail("Widget '{$spec['widget']}': pole 'filter' wymaga data['module'].");
		}
		$ids = (new \App\Db\Query())->select(['cvid'])->from('vtiger_customview')
			->where(['entitytype' => $module, 'viewname' => $spec['filter']])->column();
		if (1 !== \count($ids)) {
			$this->fail("Widget '{$spec['widget']}': filtr '{$spec['filter']}' w module {$module} " . (\count($ids) ? 'występuje ' . \count($ids) . ' razy.' : 'nie istnieje.'));
		}
		return (string) $ids[0];
	}

	/**
	 * Wiersz vtiger_module_dashboard dla widgetu z konfiguracji (bez id i blockid).
	 *
	 * @param array $spec
	 *
	 * @return array
	 */
	private function templateRow(array $spec): array
	{
		if (empty($spec['widget'])) {
			$this->fail('Widget w układzie bez pola "widget".');
		}
		return [
			'linkid' => $this->linkId($spec),
			'filterid' => (string) ($spec['filterid'] ?? $this->filterIdByName($spec)),
			'title' => $spec['title'] ?? '',
			'data' => \App\Json::encode($spec['data'] ?? []),
			'size' => \App\Json::encode(['width' => (int) ($spec['w'] ?? 4), 'height' => (int) ($spec['h'] ?? 4)]),
			'limit' => $spec['limit'] ?? null,
			'isdefault' => 1,
			'owners' => \App\Json::encode($spec['owners'] ?? ['default' => '', 'available' => '']),
			'cache' => (int) ($spec['cache'] ?? 0),
		];
	}

	/**
	 * Wiersz w postaci do porównania.
	 *
	 * @param array $row
	 *
	 * @return array
	 */
	private function normalize(array $row): array
	{
		$out = [];
		foreach (self::COMPARE_KEYS as $key) {
			$out[$key] = null === $row[$key] ? null : (string) $row[$key];
		}
		return $out;
	}

	/**
	 * Układ dla roli: własny wpis, wpis roli nadrzędnej z subroles => true, albo '*'.
	 *
	 * @param string      $roleId
	 * @param array       $roles
	 * @param array       $assignments
	 * @param string|null $default
	 *
	 * @return array [układ|null, źródło: opis skąd rola ma układ]
	 */
	private function layoutForRole(string $roleId, array $roles, array $assignments, ?string $default): array
	{
		if (isset($assignments[$roleId])) {
			return [$assignments[$roleId]['layout'], 'własny wpis'];
		}
		$ancestors = array_reverse(explode('::', $roles[$roleId]['parentrole']));
		array_shift($ancestors); // sama rola
		foreach ($ancestors as $ancestorId) {
			if (isset($assignments[$ancestorId]) && $assignments[$ancestorId]['subroles']) {
				return [$assignments[$ancestorId]['layout'], 'dziedziczy z: ' . $roles[$ancestorId]['rolename']];
			}
		}
		return null !== $default ? [$default, 'układ domyślny (*)'] : [null, 'brak wpisu'];
	}

	/**
	 * Zapis układu roli: usunięcie starych szablonów (kopie użytkowników kaskadowo) i wstawienie nowych.
	 *
	 * @param string $roleId
	 * @param int    $tabId
	 * @param int[]  $blockIds
	 * @param array  $desired
	 */
	private function applyRole(string $roleId, int $tabId, array $blockIds, array $desired): void
	{
		$db = \App\Db::getInstance();
		if ($blockIds) {
			$db->createCommand()->delete('vtiger_module_dashboard', ['blockid' => $blockIds])->execute();
		}
		$keepBlockId = $desired ? array_shift($blockIds) : null;
		if ($blockIds) {
			$db->createCommand()->delete('vtiger_module_dashboard_blocks', ['id' => $blockIds])->execute();
		}
		if (!$desired) {
			return;
		}
		if (!$keepBlockId) {
			$db->createCommand()->insert('vtiger_module_dashboard_blocks', [
				'authorized' => $roleId, 'tabid' => $tabId, 'dashboard_id' => self::DASHBOARD_ID,
			])->execute();
			$keepBlockId = (int) $db->getLastInsertID('vtiger_module_dashboard_blocks_id_seq');
		}
		foreach ($desired as $row) {
			$db->createCommand()->insert('vtiger_module_dashboard', ['blockid' => $keepBlockId] + $row)->execute();
		}
	}
}
