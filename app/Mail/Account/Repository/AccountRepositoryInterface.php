<?php
/**
 * Interface file for mail account repository.
 *
 * @package Mail
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Mail\Account\Repository;

/**
 * Mail account repository interface class.
 */
interface AccountRepositoryInterface
{
	public function findById(int $id);
}
