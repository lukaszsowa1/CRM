<?php

/**
 * Interface provide methods required for template repositories.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author Łukasz Krawczyk <l.krawczyk@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Report\Repository;

use App\Report\Model\Template;

/** TemplateRepository interface */
interface TemplateRepository
{
	/** Find repository by id */
	public function find(int $id): ?Template;
}
