<?php

/**
 * APC caching file.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mariusz Krzaczkowski <m.krzaczkowski@yetiforce.com>
 */

namespace App\Cache;

use App\Exceptions\CacheException;

/**
 * APC caching class.
 */
class Apcu
{
	/**
	 * Prefix used to namespace cache keys.
	 *
	 * @var string
	 */
	private $prefix;

	/**
	 * Class constructor.
	 *
	 * @throws CacheException
	 */
	public function __construct()
	{
		if (!static::isSupported()) {
			throw new CacheException('APCu is not enabled');
		}
		$this->prefix = hash('crc32', ROOT_DIRECTORY) . ':';
	}

	/**
	 * Is apcu is available.
	 *
	 * @return bool
	 */
	public static function isSupported()
	{
		return \function_exists('apcu_enabled') && apcu_enabled();
	}

	/**
	 * Returns a cache item representing the specified key.
	 *
	 * @param string $key Cache ID
	 *
	 * @return array|string
	 */
	public function get(string $key)
	{
		return apcu_fetch($this->prefix . $key);
	}

	/**
	 * Confirms if the cache contains specified cache item.
	 *
	 * @param string $key Cache ID
	 *
	 * @return bool
	 */
	public function has(string $key)
	{
		return apcu_exists($this->prefix . $key);
	}

	/**
	 * Cache save.
	 *
	 * @param string       $key      Cache ID
	 * @param array|string $value    Data to store
	 * @param int          $duration Cache TTL (in seconds)
	 *
	 * @return array|bool
	 */
	public function save(string $key, $value, $duration)
	{
		return apcu_store($this->prefix . $key, $value, $duration);
	}

	/**
	 * Removes the item from the cache.
	 *
	 * @param string $key Cache ID
	 *
	 * @return bool
	 */
	public function delete(string $key)
	{
		return apcu_delete($this->prefix . $key);
	}

	/**
	 * Deletes all items in the cache.
	 *
	 * @return bool
	 */
	public function clear()
	{
		return apcu_clear_cache();
	}
}
