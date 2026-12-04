<?php
/**
 * Custom: synchronizacja pulpitów z pliku custom/config/dashboards.php (z linii poleceń).
 *
 * Użycie (z katalogu głównego YetiForce):
 *   php custom/bin/dashboard-sync.php            – zapisuje zmiany w bazie
 *   php custom/bin/dashboard-sync.php --dry-run  – tylko pokazuje, co by zmienił
 *
 * Logika: custom/modules/Home/models/DashboardSync.php (ta sama co przycisk admina na pulpicie).
 */
if (PHP_SAPI !== 'cli') {
	exit('Tylko z linii poleceń.' . PHP_EOL);
}
$root = dirname(__DIR__, 2);
chdir($root);
require $root . '/include/main/WebUI.php';
\App\Process::$requestMode = 'Cli';

try {
	$result = (new Home_DashboardSync_Model())->run(in_array('--dry-run', $argv, true));
} catch (\Throwable $e) {
	fwrite(STDERR, 'BŁĄD: ' . $e->getMessage() . PHP_EOL);
	exit(1);
}
foreach ($result['lines'] as $line) {
	echo $line . PHP_EOL;
}
echo $result['summary'] . PHP_EOL;
