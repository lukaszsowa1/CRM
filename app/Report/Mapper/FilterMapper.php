<?php
/**
 * Mapper prepares filter group for Query Generator usage
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author Łukasz Krawczyk <l.krawczyk@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Report\Mapper;

use App\Report\Model\FilterGroup;

interface FilterMapper
{
	/** Map filter group to array */
	public function map(FilterGroup $filterGroup): array;
}
