<?php

/**
 * Settings ApiAddress module model class.
 *
 * @package Settings.Model
 *
 * @copyright YetiForce S.A.
 * @license YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 */

use App\Cache;
use App\Db;
use App\Db\Query;

class Settings_ApiAddress_Module_Model extends Settings_Vtiger_Module_Model
{
	/** {@inheritdoc} */
	public $baseTable = 's_#__address_finder_config';

	/** {@inheritdoc} */
	public $name = 'ApiAddress';

	/**
	 * Get configuration.
	 *
	 * @param string|null $type
	 *
	 * @return array
	 */
	public function getConfig(?string $type = null): array
	{
		$rawData = [];
		$query = (new Query())->from($this->baseTable);
		if ($type) {
			$query->where(['type' => $type]);
		}
		$dataReader = $query->createCommand()->query();
		while ($row = $dataReader->read()) {
			$rawData[$row['type']][$row['name']] = $row['val'];
		}
		$dataReader->close();

		return $rawData;
	}

	/**
	 * Save Configuration.
	 *
	 * @param array $data
	 *
	 * @return bool
	 */
	public function setConfig(array $data): bool
	{
		$db = Db::getInstance();
		$result = false;
		foreach ($data as $value) {
			['name' => $key, 'type' => $type, 'val' => $val] = $value;
			if ((new Query())->select('type', 'name')
				->from($this->baseTable)
				->where(['name' => $key, 'type' => $type])
				->exists()
			) {
				$result = $db->createCommand()->update($this->baseTable, ['val' => $val], ['type' => $type, 'name' => $key])->execute();
			} else {
				$result = $db->createCommand()->insert($this->baseTable, ['val' => $val, 'type' => $type, 'name' => $key])->execute();
			}
		}
		Cache::delete('AddressFinder', 'Config');
		return (bool) $result;
	}
}
