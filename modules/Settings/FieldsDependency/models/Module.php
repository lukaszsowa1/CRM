<?php
/**
 * Settings fields dependency module model file.
 *
 * @package   Settings.Model
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mariusz Krzaczkowski <m.krzaczkowski@yetiforce.com>
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

use App\Condition;
use App\Db\Query;
use App\Json;
use App\Module;

/**
 * Settings fields dependency module model class.
 */
class Settings_FieldsDependency_Module_Model extends Settings_Vtiger_Module_Model
{
	/** {@inheritdoc} */
	public $baseTable = 's_#__fields_dependency';

	/** {@inheritdoc} */
	public $baseIndex = 'id';

	/** {@inheritdoc} */
	public $listFields = [
		'name' => 'LBL_NAME',
		'tabid' => 'LBL_SOURCE_MODULE',
		'status' => 'FL_ACTIVE',
		'views' => 'LBL_VIEWS',
		'gui' => 'LBL_GUI',
		'mandatory' => 'LBL_MANDATORY',
		'fields' => 'LBL_FIELDS',
	];

	/** {@inheritdoc} */
	public $name = 'FieldsDependency';

	/** {@inheritdoc} */
	public function getDefaultUrl()
	{
		return 'index.php?parent=Settings&module=FieldsDependency&view=List';
	}

	/** {@inheritdoc} */
	public function getCreateRecordUrl()
	{
		return 'index.php?parent=Settings&module=FieldsDependency&view=Edit';
	}

	/**
	 * Function to get Supported modules for fields dependency.
	 *
	 * @return array
	 */
	public static function getSupportedModules(): array
	{
		return Vtiger_Module_Model::getAll([0, 2], [], true);
	}

	/**
	 * Remove fields from dependent field entries.
	 *
	 * @param string $moduleName
	 * @param string $fieldName
	 */
	public static function removeField(string $moduleName, string $fieldName)
	{
		$tabId = Module::getModuleId($moduleName);
		$dataReader = (new Query())->select(['id'])->from('s_#__fields_dependency')
			->orWhere(['and', ['tabid' => $tabId], ['or', ['like', 'fields', "\"{$fieldName}\""], ['like', 'conditionsFields', "\"{$fieldName}\""]]])
			->orWhere(['like', 'conditions', $fieldName])->createCommand()->query();
		while ($fieldDependId = $dataReader->readColumn(0)) {
			$fieldDepend = Settings_FieldsDependency_Record_Model::getInstanceById($fieldDependId);
			$conditions = Json::decode($fieldDepend->get('conditions'));
			$baseModuleName = Module::getModuleName($fieldDepend->get('tabid'));
			$conditions = Condition::removeFieldFromCondition($baseModuleName, $conditions, $moduleName, $fieldName);
			$fieldDepend->set('conditions', $conditions);
			if ($baseModuleName === $moduleName) {
				$fields = Json::decode($fieldDepend->get('fields'));
				if (false !== ($key = array_search($fieldName, $fields))) {
					unset($fields[$key]);
				}
				if (empty($fields)) {
					$fieldDepend->delete();
					continue;
				}
				$fieldDepend->set('fields', $fields);
			}
			$fieldDepend->save();
		}
	}

	/**
	 * Retrieves all field dependency records for a specified module.
	 *
	 * @param string $moduleName The name of the module to retrieve dependencies for.
	 *
	 * @return Settings_FieldsDependency_Record_Model[] An array of Settings_FieldsDependency_Record_Model instances representing the dependencies.
	 */
	public static function listAllByModule(string $moduleName): array
	{
		$instances = [];
		$tabId = Module::getModuleId($moduleName);
		$dataReader = (new Query())->from('s_#__fields_dependency')
			->where(['tabid' => $tabId])
			->createCommand()->query();
		while ($row = $dataReader->read()) {
			$fieldDepend = Settings_FieldsDependency_Record_Model::getCleanInstance();
			$fieldDepend->setData($row);
			$instances[] = $fieldDepend;
		}
		$dataReader->close();
		return $instances;
	}
}
