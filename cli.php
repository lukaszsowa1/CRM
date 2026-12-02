<?php
/**
 * YetiForce CLI.
 *
 * @package Cli
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mariusz Krzaczkowski <m.krzaczkowski@yetiforce.com>
 */

use App\Cli;
use App\Config;
use App\Process;

chdir(__DIR__);
try {
	require __DIR__ . '/include/RequirementsValidation.php';
} catch (Exception $th) {
	echo str_repeat('--', 40) . PHP_EOL;
	echo $th->getMessage() . PHP_EOL;
	echo str_repeat('--', 40) . PHP_EOL;
	echo "Examples:\nphp8.3 cli.php\n/usr/bin/php8.3 cli.php\n/usr/local/php83/bin/php83 cli.php\n";
	echo str_repeat('--', 40) . PHP_EOL;
	return;
}

require __DIR__ . '/include/main/WebUI.php';

Process::$requestMode = 'Cli';

try {
	if (PHP_SAPI !== 'cli') {
		throw new Exception('Console access only from the operating system CLI.');
	}
	new Cli();
} catch (Throwable $e) {
	echo rtrim(str_replace(ROOT_DIRECTORY . \DIRECTORY_SEPARATOR, '', $e->__toString()), PHP_EOL);
	if ('test' === Config::main('systemMode')) {
		throw $e;
	}
}
