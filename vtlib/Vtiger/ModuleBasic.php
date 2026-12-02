<?php

/* +**********************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is:  vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 * Contributor(s): YetiForce S.A.
 * ********************************************************************************** */

namespace vtlib;

use App\Cache;
use App\Db;
use App\Db\Importers\Base;
use App\Db\Query;
use App\Fields\Tree;
use App\Layout;
use App\Log;
use App\Relation;
use yii\db\Exception;

/**
 * Provides API to work with vtiger CRM Module.
 */
class ModuleBasic
{
	const EVENT_MODULE_ENABLED = 'module.enabled';
	const EVENT_MODULE_DISABLED = 'module.disabled';
	const EVENT_MODULE_POSTINSTALL = 'module.postinstall';
	const EVENT_MODULE_PREUNINSTALL = 'module.preuninstall';
	const EVENT_MODULE_PREUPDATE = 'module.preupdate';
	const EVENT_MODULE_POSTUPDATE = 'module.postupdate';
	/** ID of this instance */
	public $id = false;
	public $name = false;
	public $label = false;
	public $version = 0;
	public $minversion = false;
	public $maxversion = false;
	public $presence = 0;
	public $ownedby = 0; // 0 - Sharing Access Enabled, 1 - Sharing Access Disabled
	public $tabsequence = false;
	public $parent = false;
	public $customized = 1;
	public $isentitytype = true; // Real module or an extension?
	public $entityidcolumn = false;
	public $entityidfield = false;
	public $basetable = false;
	public $basetableid = false;
	public $customtable = false;
	public $grouptable = false;
	public $type = 0;
	public $premium = 0;
	public $tableName;

	/**
	 * Array to hold dynamically set class params.
	 *
	 * @var array
	 */
	protected array $moduleMeta;

	/**
	 * Create this module instance.
	 */
	public function __create()
	{
		Log::trace("Creating Module $this->name ... STARTED", __METHOD__);
		$db = Db::getInstance();

		$this->id = $db->getUniqueID('vtiger_tab', 'tabid', false);
		if (!$this->tabsequence) {
			$this->tabsequence = $db->getUniqueID('vtiger_tab', 'tabsequence', false);
		}
		if (!$this->label) {
			$this->label = $this->name;
		}
		$db->createCommand()->insert('vtiger_tab', [
			'tabid' => $this->id,
			'name' => $this->name,
			'presence' => $this->presence,
			'tabsequence' => $this->tabsequence,
			'tablabel' => $this->label,
			'customized' => $this->customized,
			'ownedby' => $this->ownedby,
			'version' => $this->version,
			'isentitytype' => $this->isentitytype ? 1 : 0,
			'type' => $this->type,
			'premium' => $this->premium,
		])->execute();

		if ($this->minversion) {
			$isExists = (new Query())->from('vtiger_tab_info')->where(['tabid' => $this->id, 'prefname' => 'vtiger_min_version'])->exists();
			if ($isExists) {
				$db->createCommand()->update('vtiger_tab_info', ['prefvalue' => $this->minversion], ['tabid' => $this->id, 'prefname' => 'vtiger_min_version'])->execute();
			} else {
				$db->createCommand()->insert('vtiger_tab_info', [
					'tabid' => $this->id,
					'prefname' => 'vtiger_min_version',
					'prefvalue' => $this->minversion,
				])->execute();
			}
		}
		if ($this->maxversion) {
			$isExists = (new Query())->from('vtiger_tab_info')->where(['tabid' => $this->id, 'prefname' => 'vtiger_max_version'])->exists();
			if ($isExists) {
				$db->createCommand()->update('vtiger_tab_info', ['prefvalue' => $this->maxversion], ['tabid' => $this->id, 'prefname' => 'vtiger_max_version'])->execute();
			} else {
				$db->createCommand()->insert('vtiger_tab_info', [
					'tabid' => $this->id,
					'prefname' => 'vtiger_max_version',
					'prefvalue' => $this->maxversion,
				])->execute();
			}
		}

		Profile::initForModule($this);

		\App\Module::createModuleMetaFile();

		if ($this->isentitytype) {
			Access::initSharing($this);
		}
		Log::trace("Creating Module $this->name ... DONE", __METHOD__);
	}

	/**
	 * Update this instance.
	 */
	public function __update()
	{
		Log::trace("Updating Module $this->name ... DONE", __METHOD__);
	}

	/**
	 * Delete this instance.
	 */
	public function __delete()
	{
		Module::fireEvent($this->name, Module::EVENT_MODULE_PREUNINSTALL);
		if ($this->isentitytype) {
			$this->unsetEntityIdentifier();
		}
		$dbCommand = Db::getInstance()->createCommand();
		$dbCommand->delete('vtiger_tab', ['tabid' => $this->id])->execute();
		$dbCommand->delete('a_#__settings_modules', ['name' => $this->name])->execute();
		Log::trace("Deleting Module $this->name ... DONE", __METHOD__);
	}

	/**
	 * Update module version information.
	 *
	 * @param string $newVersion
	 */
	public function __updateVersion($newVersion)
	{
		Db::getInstance()->createCommand()->update('vtiger_tab', ['version' => $newVersion], ['tabid' => $this->id])->execute();
		$this->version = $newVersion;
		Log::trace("Updating version to $newVersion ... DONE", __METHOD__);
	}

	/**
	 * Initialize this instance.
	 *
	 * @param mixed $valuemap
	 */
	public function initialize($valuemap)
	{
		$this->id = (int) $valuemap['tabid'];
		$this->name = $valuemap['name'];
		$this->label = $valuemap['tablabel'];
		$this->version = $valuemap['version'];
		$this->presence = (int) $valuemap['presence'];
		$this->ownedby = $valuemap['ownedby'];
		$this->tabsequence = (int) $valuemap['tabsequence'];
		$this->customized = (int) $valuemap['customized'];
		$this->type = (int) $valuemap['type'];
		$this->premium = (int) $valuemap['premium'];
		$this->isentitytype = (int) $valuemap['isentitytype'];
		if ($this->isentitytype || 'Users' === $this->name) {
			$entitydata = \App\Module::getEntityInfo($this->name);
			if ($entitydata) {
				$this->basetable = $entitydata['tablename'];
				$this->basetableid = $entitydata['entityidfield'];
			}
		}
	}

	/**
	 * Save this instance.
	 */
	public function save()
	{
		if ($this->id) {
			$this->__update();
		} else {
			$this->__create();
		}
		return $this->id;
	}

	/**
	 * Delete this instance.
	 */
	public function delete()
	{
		$moduleInstance = \Vtiger_Module_Model::getInstance($this->name);
		$focus = \CRMEntity::getInstance($this->name);
		if (isset($focus->table_name)) {
			$this->tableName = $focus->table_name;
		}
		if ($this->isentitytype) {
			$this->deleteFromCRMEntity();
			Access::deleteTools($this);
			Filter::deleteForModule($this);
			Block::deleteForModule($this);
		}
		$this->deleteIcons();
		$this->unsetAllRelatedList();
		Language::deleteForModule($moduleInstance);
		Access::deleteSharing($moduleInstance);
		$this->deleteFromModentityNum();
		Cron::deleteForModule($moduleInstance);
		\Settings_Workflows_Module_Model::deleteForModule($moduleInstance);
		Menu::deleteForModule($moduleInstance);
		$this->deleteGroup2Modules();
		$this->deleteModuleTables();
		$this->deleteCRMEntityRel();
		Profile::deleteForModule($this);
		Tree::deleteForModule($this->id);
		Link::deleteAll($this->id);
		\Settings_Vtiger_Module_Model::deleteSettingsFieldBymodule($this->name);
		$this->__delete();
		$this->deleteDir($moduleInstance);
		\App\Module::createModuleMetaFile();
		Cache::clear();
	}

	/**
	 * Set entity identifier field for this module based on field instance.
	 *
	 * @param FieldBasic $fieldInstance
	 */
	public function setEntityIdentifier(FieldBasic $fieldInstance)
	{
		$this->setEntityIdentifierFromValues($fieldInstance->name, $fieldInstance->table);
	}

	/**
	 * Set entity identifier field for this module based on values.
	 *
	 * @param string      $entityFieldName
	 * @param string|null $tableName
	 *
	 * @throws Exception
	 */
	public function setEntityIdentifierFromValues(string $entityFieldName, ?string $tableName = null): void
	{
		$this->basetable = $tableName ?? $this->basetable;

		if ($this->basetableid) {
			if (!$this->entityidfield) {
				$this->entityidfield = $this->basetableid;
			}
			if (!$this->entityidcolumn) {
				$this->entityidcolumn = $this->basetableid;
			}
		}

		if ($this->entityidfield && $this->entityidcolumn) {
			$isExists = (new Query())->from('vtiger_entityname')->where(['tablename' => $this->basetable, 'tabid' => $this->id])->exists();

			$db = Db::getInstance();
			if (!$isExists) {
				$db->createCommand()->insert('vtiger_entityname', [
					'tabid' => $this->id,
					'modulename' => $this->name,
					'tablename' => $this->basetable,
					'fieldname' => $entityFieldName,
					'entityidfield' => $this->entityidfield,
					'entityidcolumn' => $this->entityidcolumn,
					'searchcolumn' => $entityFieldName,
					'sequence' => $this->id,
				])->execute();
				Log::trace('Setting entity identifier ... DONE', __METHOD__);
			} else {
				$db->createCommand()->update('vtiger_entityname', ['fieldname' => $entityFieldName, 'entityidfield' => $this->entityidfield, 'entityidcolumn' => $this->entityidcolumn], ['tabid' => $this->id, 'tablename' => $tableName])->execute();
				Log::trace('Updating entity identifier ... DONE', __METHOD__);
			}
		}
	}

	/**
	 * Unset entity identifier information.
	 */
	public function unsetEntityIdentifier()
	{
		Db::getInstance()->createCommand()->delete('vtiger_entityname', ['tabid' => $this->id])->execute();
		Log::trace('Unsetting entity identifier ... DONE', __METHOD__);
	}

	/**
	 * Configure default sharing access for the module.
	 *
	 * @param string $permission_text Permission text should be one of ['Public_ReadWriteDelete', 'Public_ReadOnly', 'Public_ReadWrite', 'Private']
	 */
	public function setDefaultSharing($permission_text = 'Public_ReadWriteDelete')
	{
		Access::setDefaultSharing($this, $permission_text);
	}

	/**
	 * Allow module sharing control.
	 */
	public function allowSharing()
	{
		Access::allowSharing($this, true);
	}

	/**
	 * Disallow module sharing control.
	 */
	public function disallowSharing()
	{
		Access::allowSharing($this, false);
	}

	/**
	 * Enable tools for this module.
	 *
	 * @param string|array $tools String or Array with value ['Import', 'Export']
	 */
	public function enableTools($tools)
	{
		if (\is_string($tools)) {
			$tools = [$tools];
		}

		foreach ($tools as $tool) {
			Access::updateTool($this, $tool, true);
		}
	}

	/**
	 * Disable tools for this module.
	 *
	 * @param string|array $tools - String or Array with value ['Import', 'Export']
	 */
	public function disableTools($tools)
	{
		if (\is_string($tools)) {
			$tools = [0 => $tools];
		}
		foreach ($tools as $tool) {
			Access::updateTool($this, $tool, false);
		}
	}

	/**
	 * Add block to this module.
	 *
	 * @param Block $blockInstance
	 *
	 * @return $this
	 */
	public function addBlock(Block $blockInstance)
	{
		$blockInstance->save($this);

		return $this;
	}

	/**
	 * Add filter to this module.
	 *
	 * @param Filter $filterInstance
	 *
	 * @return $this
	 */
	public function addFilter(Filter $filterInstance)
	{
		$filterInstance->save($this);

		return $this;
	}

	/**
	 * Function to get the Module/Tab id.
	 *
	 * @return int
	 */
	public function getId()
	{
		return $this->id;
	}

	/**
	 * Get all the fields of the module or block.
	 *
	 * @param Block $blockInstance - Instance of block to use to get fields, false to get all the block fields
	 */
	public function getFields($blockInstance = false)
	{
		$fields = false;
		if ($blockInstance) {
			$fields = Field::getAllForBlock($blockInstance, $this);
		} else {
			$fields = Field::getAllForModule($this);
		}
		return $fields;
	}

	/**
	 * Get all the custom links related to this module for exporting.
	 */
	public function getLinksForExport()
	{
		return Link::getAllForExport($this->id);
	}

	/**
	 * Unset related list information that exists with other module.
	 */
	public function unsetAllRelatedList()
	{
		Log::trace('Start', __METHOD__);
		$db = Db::getInstance();
		$relations = (new Query())->select(['relation_id', 'tabid'])->from('vtiger_relatedlists')->where(['or', ['tabid' => $this->id], ['related_tabid' => $this->id]])->createCommand()->queryAllByGroup();
		$db->createCommand()->delete('vtiger_relatedlists', ['or', ['tabid' => $this->id], ['related_tabid' => $this->id]])->execute();
		if ($relations) {
			$ids = array_keys($relations);
			foreach ($ids as $id) {
				\Vtiger_Relation_Model::removeRelationById($id);
			}
			foreach (array_unique($relations) as $tabId) {
				Relation::clearCacheByModule((string) \App\Module::getModuleName($tabId), false);
			}
			Relation::clearCacheByModule($this->name, false);
		}
		Log::trace('End', __METHOD__);
	}

	/**
	 * Function to remove rows in vtiger_group2modules table.
	 */
	public function deleteGroup2Modules()
	{
		Db::getInstance()->createCommand()->delete('vtiger_group2modules', ['tabid' => $this->id])->execute();
	}

	/**
	 * Function to remove rows in vtiger_crmentityrel.
	 */
	public function deleteCRMEntityRel()
	{
		Db::getInstance()->createCommand()->delete('vtiger_crmentityrel', ['or', ['module' => $this->name], ['relmodule' => $this->name]])->execute();
	}

	/**
	 * Function to remove rows in vtiger_crmentity, vtiger_crmentityrel.
	 */
	public function deleteFromCRMEntity()
	{
		Log::trace('Start', __METHOD__);
		$query = (new Query())->select(['crmid'])->from('vtiger_crmentity')->where(['setype' => $this->name]);
		$dataReader = $query->createCommand()->query();
		while ($crmId = $dataReader->readColumn(0)) {
			$recordModel = \Vtiger_Record_Model::getInstanceById($crmId, $this->name);
			$recordModel->delete();
		}
		Log::trace('End', __METHOD__);
	}

	/**
	 * Function to remove row in vtiger_modentity_num table.
	 */
	public function deleteFromModentityNum()
	{
		Db::getInstance()->createCommand()->delete('vtiger_modentity_num', ['tabid' => $this->id])->execute();
	}

	/**
	 * Function to remove tables created by a module.
	 */
	public function deleteModuleTables()
	{
		Log::trace('Start', __METHOD__);
		$db = Db::getInstance();
		$db->createCommand()->checkIntegrity(false)->execute();
		$moduleInstance = \Vtiger_Module_Model::getInstance($this->name);
		if ($moduleInstance->isInventory()) {
			$tablesName = [$this->tableName . '_inventory', $this->tableName . '_invfield', $this->tableName . '_invmap'];
			foreach ($tablesName as $tableName) {
				if ($db->isTableExists($tableName)) {
					$db->createCommand()->dropTable($tableName)->execute();
				}
			}
		}
		if (!empty($this->tableName)) {
			$tablesName = [$this->tableName . 'cf', $this->tableName];
			foreach ($tablesName as $tableName) {
				if ($db->isTableExists($tableName)) {
					$db->createCommand()->dropTable($tableName)->execute();
				}
			}
		}
		$db->createCommand()->checkIntegrity(true)->execute();
		Log::trace('End', __METHOD__);
	}

	/**
	 * Function to remove files related to a module.
	 *
	 * @param ModuleBasic $moduleInstance
	 */
	public function deleteDir(self $moduleInstance)
	{
		Log::trace('Start', __METHOD__);
		Functions::recurseDelete("config/Modules/{$moduleInstance->name}.php");
		Functions::recurseDelete('modules/' . $moduleInstance->name);
		Functions::recurseDelete('modules/Settings/' . $moduleInstance->name);
		Functions::recurseDelete('custom/modules/' . $moduleInstance->name);
		foreach (Layout::getAllLayouts() as $name => $label) {
			Functions::recurseDelete("layouts/$name/modules/{$moduleInstance->name}");
			Functions::recurseDelete("layouts/$name/modules/Settings/{$moduleInstance->name}");
			Functions::recurseDelete("public_html/layouts/$name/modules/{$moduleInstance->name}");
			Functions::recurseDelete("public_html/layouts/$name/modules/Settings/{$moduleInstance->name}");
		}
		Log::trace('End', __METHOD__);
	}

	/**
	 * Function to remove icons related to a module.
	 */
	public function deleteIcons()
	{
		Log::trace('Start', __METHOD__);
		$iconSize = ['', 48, 64, 128];
		$layouts = array_keys(Layout::getAllLayouts());
		foreach ($layouts as $name) {
			foreach ($iconSize as $value) {
				$fileName = ROOT_DIRECTORY . "/public_html/layouts/$name/images/{$this->name}{$value}.png";
				if (file_exists($fileName)) {
					@unlink($fileName);
				}
			}
		}
		Log::trace('End', __METHOD__);
	}

	/**
	 * Initialize table required for the module.
	 * Creates basetable, customtable, grouptable <br />
	 * customtable name is basetable + 'cf'<br />
	 * grouptable name is basetable + 'grouprel'<br />.
	 *
	 * @param string $basetable   Base table name (default modulename in lowercase)
	 * @param string $basetableid Base table column (default modulenameid in lowercase)
	 *
	 * @throws Exception
	 */
	public function initTables($basetable = false, $basetableid = false)
	{
		$this->basetable = $basetable ?: $this->basetable;
		$this->basetableid = $basetableid ?: strtolower($this->name) . 'id';
		$this->customtable ??= $this->basetable . 'cf';

		$this->initBaseTable();
		$this->initCrmEntityFk();
		$this->initCfTable();
	}

	/**
	 * Add entity module table reference entry.
	 *
	 * @param string $refTable
	 * @param string $refColumn
	 * @param int    $sort      1 - vtiger_crmentity, 2 - basetable (u_yf_announcement), 3 - customtable (u_yf_announcementcf)
	 * @param bool   $isCfTable
	 *
	 * @throws Exception
	 */
	public function createReference(string $refTable, string $refColumn, int $sort, bool $isCfTable): void
	{
		Db::getInstance()->createCommand()
			->insert(
				'a_#__module_reference',
				[
					'module_id' => $this->id,
					'ref_table' => $refTable,
					'ref_column' => $refColumn,
					'sort' => $sort,
					'is_custom_field_table' => $isCfTable,
				]
			)
			->execute();
	}

	/**
	 * Create baze table for module.
	 *
	 * @throws Exception
	 */
	private function initBaseTable()
	{
		$db = Db::getInstance();
		$importer = new Base();

		$db->createTable($this->basetable, [
			$this->basetableid => $importer->integer(10),
		]);
		$db->createCommand()->addPrimaryKey("{$this->basetable}_pk", $this->basetable, $this->basetableid)->execute();

		$this->createReference($this->basetable, $this->basetableid, 2, false);
	}

	/**
	 * Link module with vtiger_crmentity table.
	 *
	 * @throws Exception
	 */
	private function initCrmEntityFk(): void
	{
		$crmEntityTable = 'vtiger_crmentity';
		$crmEntityIdColumn = 'crmid';

		$db = Db::getInstance();
		$db->createCommand()->addForeignKey(
			substr("fk_1_{$this->basetable}{$this->basetableid}", 0, 62),
			$this->basetable,
			$this->basetableid,
			$crmEntityTable,
			$crmEntityIdColumn,
			'CASCADE',
			'RESTRICT'
		)->execute();

		$this->createReference($crmEntityTable, $crmEntityIdColumn, 1, false);
	}

	/**
	 * Initialize custom fields table.
	 *
	 * @throws Exception
	 */
	private function initCfTable()
	{
		$db = Db::getInstance();
		$importer = new Base();

		$db->createTable($this->customtable, [
			$this->basetableid => $importer->integer(10),
		]);
		$db->createCommand()->addPrimaryKey("{$this->customtable}_pk", $this->customtable, $this->basetableid)->execute();
		$db->createCommand()->addForeignKey(
			substr("fk_1_{$this->customtable}{$this->basetableid}", 0, 62),
			$this->customtable,
			$this->basetableid,
			$this->basetable,
			$this->basetableid,
			'CASCADE',
			'RESTRICT'
		)->execute();

		$this->createReference($this->customtable, $this->basetableid, 3, true);
	}
}
