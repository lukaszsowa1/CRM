<?php

/**
 * Interface for Report Query Generators.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author Łukasz Krawczyk <l.krawczyk@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Report\Provider;

/** ReportProvider interface */
interface ReportProvider
{
	/** Provide data from report */
	public function provide(int $id, int $userId, bool $isPreviewMode = false): array;

	/**
	 * Raw data. Multi-level structure.
	 *
	 * @param string $moduleName
	 * @param array  $expressions
	 * @param array  $filters
	 *
	 * @return array
	 */
	public function provideByData(string $moduleName, array $expressions, array $filters): array;
}
