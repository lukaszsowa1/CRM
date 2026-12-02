<?php

/**
 * Admin privilege basic file.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

namespace App\Security;

use App\Cache;
use App\Db\Query;
use App\User;

/**
 * Admin privilege basic class.
 */
class AdminAccess
{
	/**
	 * Table name with accesses.
	 */
	public const ACCESS_TABLE_NAME = 'a_#__settings_access';
	/**
	 * Table name with settings modules.
	 */
	public const MODULES_TABLE_NAME = 'a_#__settings_modules';
	/**
	 * Module status active.
	 */
	public const MODULE_STATUS_ACTIVE = 1;
	/**
	 * Exceptions. Modules without authorization.
	 */
	public const EXCEPTIONS = ['Vtiger', 'YetiForce'];

	/**
	 * Function to check permission.
	 *
	 * @param string   $moduleName
	 * @param int|null $userId
	 *
	 * @return bool
	 */
	public static function isPermitted(string $moduleName, ?int $userId = null): bool
	{
		if (null === $userId) {
			$userId = User::getCurrentUserId();
		}
		$userModel = User::getUserModel($userId);
		return ($userModel->isAdmin() || $userModel->isSuperUser()) && (
			\in_array($moduleName, self::EXCEPTIONS)
				|| (
					\in_array($moduleName, self::getActiveModules()) && (
						$userModel->isAdmin()
						|| \in_array($moduleName, self::getPermittedModulesByUser($userId))
					)
				)
				|| ($userModel->isAdmin() && 'AdminAccess' === $moduleName)
		);
	}

	/**
	 * Gets permitted modules by user ID.
	 *
	 * @param int $userId
	 *
	 * @return string[]
	 */
	private static function getPermittedModulesByUser(int $userId): array
	{
		$cacheName = 'AdminPermittedModulesByUser';
		$permissions = Cache::has($cacheName, $userId) ? Cache::get($cacheName, $userId) : null;
		if (null === $permissions) {
			$permissions = (new Query())->select(['name'])
				->from(self::MODULES_TABLE_NAME)
				->innerJoin(self::ACCESS_TABLE_NAME, self::MODULES_TABLE_NAME . '.id=' . self::ACCESS_TABLE_NAME . '.module_id')
				->where(['user' => $userId, 'status' => self::MODULE_STATUS_ACTIVE])->column();
			Cache::save($cacheName, $userId, $permissions, Cache::MEDIUM);
		}
		return $permissions;
	}

	/**
	 * Gets active setting modules.
	 *
	 * @return string[]
	 */
	private static function getActiveModules(): array
	{
		$cacheName = 'AdminActiveModules';
		$modules = Cache::has($cacheName, '') ? Cache::get($cacheName, '') : null;
		if (null === $modules) {
			$modules = (new Query())->select(['name'])
				->from(self::MODULES_TABLE_NAME)
				->where(['status' => self::MODULE_STATUS_ACTIVE])->column();
			Cache::save($cacheName, '', $modules, Cache::MEDIUM);
		}
		return $modules;
	}
}
