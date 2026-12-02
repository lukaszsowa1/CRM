<?php

/**
 * Encryption for configuration items.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

namespace App\Encryptions;

use App\Cache;
use App\Config;
use App\ConfigFile;
use App\Db;
use App\Db\Query;
use App\Encryption;
use App\Exceptions\AppException;
use App\Exceptions\IllegalValue;
use App\Mail\Account\Repository\AccountPrivateRepository;
use App\Mail\Server;
use App\MeetingService;

/**
 * Class for encrypting configuration items.
 */
class Settings extends Encryption
{
	/** @var array Passwords to encrypt */
	private static $mapPasswords = [
		'roundcube_users' => ['columnName' => ['password'], 'index' => 'user_id', 'db' => 'base'],
		's_#__mail_smtp' => ['columnName' => ['password', 'imap_password', 'client_secret', 'refresh_token'], 'index' => 'id', 'db' => 'admin'],
		'a_#__smsnotifier_servers' => ['columnName' => ['api_key'], 'index' => 'id', 'db' => 'admin'],
		'w_#__api_user' => ['columnName' => ['auth'], 'index' => 'id', 'db' => 'webservice'],
		'w_#__portal_user' => ['columnName' => ['auth'], 'index' => 'id', 'db' => 'webservice'],
		'w_#__servers' => ['columnName' => ['pass', 'api_key'], 'index' => 'id', 'db' => 'webservice'],
		'dav_users' => ['columnName' => ['key'], 'index' => 'id', 'db' => 'base'],
		MeetingService::TABLE_NAME => ['columnName' => ['secret'], 'index' => 'id', 'db' => 'admin'],
		'i_#__magento_servers' => ['columnName' => ['password'], 'index' => 'id', 'db' => 'admin'],
		'a_#__map_tile_layer_driver_config' => ['columnName' => ['api_key'], 'index' => 'id', 'db' => 'admin'],
		'a_#__map_coordinates_driver_config' => ['columnName' => ['api_key'], 'index' => 'id', 'db' => 'admin'],
		'a_#__map_routing_driver_config' => ['columnName' => ['api_key'], 'index' => 'id', 'db' => 'admin'],
		Server::TABLE_NAME => ['columnName' => ['client_secret'], 'index' => 'id', 'db' => 'admin'],
		AccountPrivateRepository::TABLE_NAME => ['columnName' => ['password', 'refresh_token'], 'index' => 'id', 'db' => 'admin'],
	];

	/** @var array Functions to call during recalculation */
	private static $mapPasswordHooks = [
		'\App\UserAuth' => ['encrypt' => 'onEncrypt', 'decrypt' => 'onDecrypt']
	];

	/** {@inheritdoc} */
	public static function getInstance(int $target = self::TARGET_SETTINGS)
	{
		if ($target !== static::TARGET_SETTINGS) {
			throw new IllegalValue('ERR_NOT_ALLOWED_VALUE||target', 406);
		}
		$row = (new Query())->from(static::TABLE_NAME)->where(['target' => $target])->one(Db::getInstance('admin'));
		$instance = new static();
		if ($row) {
			$instance->set('method', $row['method']);
			$instance->set('vector', $row['pass']);
			$instance->set('target', (int) $row['target']);
		}
		$instance->set('pass', Config::securityKeys('encryptionPass'));
		return $instance;
	}

	/**
	 * Function to change password for encryption.
	 *
	 * @param string $method
	 * @param string $password
	 * @param string $vector
	 */
	public static function recalculatePasswords(string $method, string $password, string $vector)
	{
		$dbAdmin = Db::getInstance('admin');
		$decryptInstance = static::getInstance();
		if ($decryptInstance->get('method') === $method && $decryptInstance->get('vector') === $vector && $decryptInstance->get('pass') === $password) {
			$dbAdmin->createCommand()->update(self::TABLE_NAME, ['status' => self::STATUS_ACTIVE], ['target' => $decryptInstance->getTarget()])->execute();
			return;
		}
		$oldMethod = $decryptInstance->get('method');
		$transactionAdmin = $dbAdmin->beginTransaction();
		$transactionBase = Db::getInstance()->beginTransaction();
		try {
			$passwords = [];
			foreach (self::$mapPasswords as $tableName => $info) {
				$values = (new Query())->select(array_merge([$info['index']], $info['columnName']))
					->from($tableName)
					->createCommand(Db::getInstance($info['db']))
					->queryAllByGroup(1);
				if (!$values) {
					continue;
				}
				if ($decryptInstance->isActive()) {
					foreach ($values as &$columns) {
						foreach ($columns as $key => &$value) {
							if (!empty($value)) {
								$value = $decryptInstance->decrypt($value);
								if (empty($value)) {
									throw new AppException("ERR_IMPOSSIBLE_DECRYPT||{$tableName}||{$info['index']}:{$key}");
								}
							}
						}
					}
				}
				$passwords[$tableName] = $values;
			}

			$hookPasswords = [];
			foreach (self::$mapPasswordHooks as $className => $info) {
				if (method_exists($className, $info['decrypt'])) {
					$hookValue = \call_user_func([$className, $info['decrypt']]);
					if (!empty($hookValue)) {
						$hookPasswords[$className] = $hookValue;
					}
				}
			}

			$dbAdmin->createCommand()->update(self::TABLE_NAME, ['method' => $method, 'pass' => $vector], ['target' => self::TARGET_SETTINGS])->execute();
			$configFile = new ConfigFile('securityKeys');
			$configFile->set('encryptionMethod', $method);
			$configFile->set('encryptionPass', $password);
			$configFile->create();
			Cache::clear();
			Cache::staticClear();
			Config::set('securityKeys', 'encryptionMethod', $method);
			Config::set('securityKeys', 'encryptionPass', $password);
			$encryptInstance = static::getInstance();
			foreach ($passwords as $tableName => $pass) {
				$dbCommand = Db::getInstance(self::$mapPasswords[$tableName]['db'])->createCommand();
				foreach ($pass as $index => $values) {
					foreach ($values as $key => &$value) {
						if (!empty($value)) {
							$value = $encryptInstance->encrypt($value);
							if (empty($value)) {
								throw new AppException("ERR_IMPOSSIBLE_ENCRYPT||{$tableName}||{$index}:{$key}");
							}
						}
					}
					$dbCommand->update($tableName, $values, [self::$mapPasswords[$tableName]['index'] => $index])->execute();
				}
			}
			foreach ($hookPasswords as $className => $hookValue) {
				if (method_exists($className, self::$mapPasswordHooks[$className]['encrypt']) && !empty($hookValue)) {
					$forUpdate = \call_user_func([$className, self::$mapPasswordHooks[$className]['encrypt']], $hookValue, $encryptInstance);
					foreach ($forUpdate as $tableName => $dataArray) {
						foreach ($dataArray as $data) {
							$dbAdmin->createCommand()->update($tableName, $data['update'], $data['where'])->execute();
						}
					}
				}
			}
			$dbAdmin->createCommand()->update(self::TABLE_NAME, ['status' => self::STATUS_ACTIVE], ['target' => self::TARGET_SETTINGS])->execute();

			$transactionBase->commit();
			$transactionAdmin->commit();
		} catch (\Throwable $e) {
			$transactionBase->rollBack();
			$transactionAdmin->rollBack();
			$configFile = new ConfigFile('securityKeys');
			$configFile->set('encryptionMethod', $oldMethod);
			$configFile->create();
			throw $e;
		}
		Cache::clear();
		Cache::staticClear();
	}

	/**
	 * Checks if encrypt or decrypt is possible.
	 *
	 * @param bool $testMode
	 *
	 * @return bool
	 */
	public function isActive(bool $testMode = false)
	{
		$method = Config::securityKeys('encryptionMethod');
		return !(
			!\function_exists('openssl_encrypt')
			|| $this->isEmpty('method')
			|| ($this->get('method') !== $method && !$testMode)
			|| !\in_array($this->get('method'), static::getMethods())
		);
	}
}
