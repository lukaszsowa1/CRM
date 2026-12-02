<?php

/**
 * Query generator file.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mariusz Krzaczkowski <m.krzaczkowski@yetiforce.com>
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

namespace App;

use App\Conditions\QueryFields\BaseField;
use App\Db\Query;
use App\Exceptions\AppException;
use App\FieldCoordinatorTransformer\QueryGeneratorFieldTransformer;
use App\Report\Provider\AliasProvider;
use CRMEntity;
use yii\db\Expression;

/**
 * Query generator class.
 */
class QueryGenerator
{
	const STRING_TYPE = ['string', 'text', 'email', 'reference'];
	const NUMERIC_TYPE = ['integer', 'double', 'currency', 'currencyInventory'];
	const DATE_TYPE = ['date', 'datetime'];
	const EQUALITY_TYPES = ['currency', 'percentage', 'double', 'integer', 'number'];
	const COMMA_TYPES = ['picklist', 'multipicklist', 'owner', 'date', 'datetime', 'time', 'tree', 'sharedOwner', 'sharedOwner'];

	/** @var bool Permissions conditions */
	public $permissions = true;

	public $currencyId;

	/**
	 * State records to display
	 * 0 - Active
	 * 1 - Trash
	 * 2 - Archived.
	 *
	 * @var int|null
	 */
	private $stateCondition = 0;

	/** @var string Module name */
	private $moduleName;

	/** @var Query */
	private $query;

	/** @var Query */
	private $buildedQuery;
	private $fields = [];
	private $referenceFields = [];
	private $ownerFields = [];
	private $customColumns = [];
	private $advFilterList;
	private $conditions;

	/** @var array Advanced conditions */
	private $advancedConditions = [];

	/** @var array Search fields for duplicates. */
	private $searchFieldsForDuplicates = [];

	/** @var array Joins */
	private $joins = [];

	/** @var string[] Tables list */
	private $tablesList = [];
	private $queryFields = [];
	private $order = [];
	private $group = [];
	private $sourceRecord;
	private $concatColumn = [];
	private $relatedFields = [];
	private $relatedQueryFields = [];
	private $selectOrder = [];

	/**
	 * @var bool
	 */
	private $ignoreComma = false;

	/**
	 * @var array Required conditions
	 */
	private $conditionsAnd = [];

	/**
	 * @var array Optional conditions
	 */
	private $conditionsOr = [];

	/**
	 * @var \Vtiger_Module_Model
	 */
	private $moduleModel;

	/**
	 * @var \Vtiger_Field_Model[]
	 */
	private $fieldsModel;

	/**
	 * @var \Vtiger_Field_Model[]
	 */
	private $relatedFieldsModel;

	/**
	 * @var \CRMEntity
	 */
	private $entityModel;

	/** @var User */
	private $user;

	/** @var int|null Limit */
	private $limit;

	/** @var int|null Offset */
	private $offset;

	/** @var string|null Distinct field */
	private $distinct;

	/**
	 * QueryGenerator construct.
	 *
	 * @param string $moduleName
	 * @param mixed  $userId
	 */
	public function __construct($moduleName, $userId = false)
	{
		$this->moduleName = $moduleName;
		$this->moduleModel = \Vtiger_Module_Model::getInstance($moduleName);
		$this->entityModel = \CRMEntity::getInstance($moduleName);
		$this->user = User::getUserModel($userId ?: User::getCurrentUserId());
	}

	/**
	 * Get module name.
	 *
	 * @return string
	 */
	public function getModule(): string
	{
		return $this->moduleName;
	}

	/**
	 * Get module model.
	 *
	 * @return \Vtiger_Module_Model
	 */
	public function getModuleModel(): \Vtiger_Module_Model
	{
		return $this->moduleModel;
	}

	/**
	 * Get query fields.
	 *
	 * @return string[]
	 */
	public function getFields(): array
	{
		return $this->fields;
	}

	/**
	 * Get list view query fields.
	 *
	 * @return \Vtiger_Field_Model[]
	 */
	public function getListViewFields(): array
	{
		$headerFields = [];
		foreach ($this->getFields() as $fieldName) {
			if ($model = $this->getModuleField($fieldName)) {
				$headerFields[$fieldName] = $model;
				if ($field = $this->getQueryField($fieldName)->getListViewFields()) {
					$headerFields[$field->getName()] = $field;
					$this->fields[] = $field->getName();
				}
			}
		}

		return $headerFields;
	}

	/**
	 * Sets conditions from ConditionBuilder.
	 *
	 * @param array $conditions
	 *
	 * @return $this
	 */
	public function setConditions(array $conditions): self
	{
		$this->conditions = $conditions;

		return $this;
	}

	/**
	 * Set query fields.
	 *
	 * @param string[] $fields
	 *
	 * @return self
	 */
	public function setFields(array $fields): self
	{
		$this->fields = [];
		foreach ($fields as $key => $fieldName) {
			$this->setField($fieldName, $key);
		}

		return $this;
	}

	/**
	 * Set query offset.
	 *
	 * @param int $offset
	 *
	 * @return self
	 */
	public function setOffset(int $offset): self
	{
		$this->offset = $offset;

		return $this;
	}

	/**
	 * Set query limit.
	 *
	 * @param int|null $limit
	 *
	 * @return self
	 */
	public function setLimit(?int $limit): self
	{
		$this->limit = $limit;

		return $this;
	}

	/**
	 * Get query limit.
	 */
	public function getLimit(): ?int
	{
		return $this->limit;
	}

	/**
	 * Set distinct column.
	 *
	 * @param string|null $columnName
	 *
	 * @return self
	 */
	public function setDistinct(?string $columnName): self
	{
		$this->distinct = $columnName;

		return $this;
	}

	/**
	 * Get distinct column.
	 *
	 * @return string|null
	 */
	public function getDistinct(): ?string
	{
		return $this->distinct;
	}

	/**
	 * Returns related fields.
	 *
	 * @return array
	 */
	public function getRelatedFields(): array
	{
		return $this->relatedFields;
	}

	/**
	 * Set query field.
	 *
	 * @param string     $fieldName
	 * @param mixed|null $key
	 *
	 * @return self
	 */
	public function setField(string $fieldName, mixed $key = null): self
	{
		if (false !== strpos($fieldName, ':')) {
			$this->addRelatedField($this->prepareRelatedFieldStructure($fieldName), $key);
		} else {
			if (is_numeric($key) || null === $key) {
				$this->fields[] = $fieldName;
			} else {
				$this->fields[$key] = $fieldName;
			}

			if (null !== $key) {
				$this->selectOrder[] = $key;
			}
		}

		return $this;
	}

	/**
	 * Clear fields.
	 *
	 * @return self
	 */
	public function clearFields(): self
	{
		$this->fields = ['id'];
		$this->relatedFields = [];
		$this->customColumns = [];

		return $this;
	}

	/**
	 * Load base module list fields.
	 */
	public function loadListFields(): void
	{
		$listFields = $this->entityModel->list_fields_name;
		$listFields[] = 'id';
		$this->fields = $listFields;
	}

	/**
	 * Set custom column.
	 *
	 * @param string|string[] $columns
	 *
	 * @return self
	 */
	public function setCustomColumn(array|string $columns): self
	{
		if (\is_array($columns)) {
			foreach ($columns as $key => $column) {
				if (true === \is_array($column)) {
					if (false !== strpos($column[0], ':')) {
						$this->setRelatedCustomColumn($column, is_numeric($key) ? null : $key);
						continue;
					}
					if ($tableName = $this->getModuleField($column[0])?->getTableName()) {
						$this->addTableToQuery($tableName);
					}

					$column = str_replace(
						$column[0],
						'' !== ($name = $this->getColumnName($column[0])) ? $name : $column[0],
						$column[1]
					);
				}

				if (is_numeric($key)) {
					$this->customColumns[] = $column;
				} else {
					$this->customColumns[$key] = $column;
				}
			}
		} else {
			$this->customColumns[] = $columns;
		}

		return $this;
	}

	public function setRelatedCustomColumn(array $column, ?string $key = null): void
	{
		$relatedField = $this->prepareRelatedFieldStructure($column[0]);

		$tableName = $this->getModuleModel()->getBaseTableName();
		$tableIndex = $this->getModuleModel()->getBaseTableIndex();

		$alias = null;

		if ('M2M' === $relatedField['advancedType']) {
			$this->addManyToManyJoin($relatedField);
			$alias = $this->prepareManyToManyAlias($relatedField);
		}

		if ('INVENTORY' === $relatedField['sourceField']) {
			$invTableName = $this->getModuleModel()->getInventoryModel()->getDataTableName();
			$this->addJoin(['LEFT JOIN', $invTableName, "{$tableName}.{$tableIndex} = {$invTableName}.crmid"]);

			$alias = \sprintf('%s.%s', $invTableName, $relatedField['relatedField']);
		}

		if (null === $alias) {
			$alias = $this->resolveRelatedField($relatedField);
		}

		if (null === $key) {
			$this->customColumns[] = str_replace($column[0], $alias, $column[1]);
		} else {
			$this->customColumns[$key] = str_replace($column[0], $alias, $column[1]);
		}
	}

	/**
	 * Set concat column.
	 *
	 * @param string $fieldName
	 * @param string $concat
	 *
	 * @return self
	 */
	public function setConcatColumn(string $fieldName, string $concat): self
	{
		$this->concatColumn[$fieldName] = $concat;

		return $this;
	}

	/**
	 * Get CRMEntity Model.
	 *
	 * @return \CRMEntity
	 */
	public function getEntityModel(): \CRMEntity
	{
		return $this->entityModel;
	}

	/**
	 * Get reference fields.
	 *
	 * @param string $fieldName
	 *
	 * @return array
	 */
	public function getReference(string $fieldName): array
	{
		return $this->referenceFields[$fieldName];
	}

	/**
	 * Add a mandatory condition.
	 *
	 * @param array $condition
	 * @param bool  $groupAnd
	 */
	public function addNativeCondition(array $condition, bool $groupAnd = true): self
	{
		if ($groupAnd) {
			$this->conditionsAnd[] = $condition;
		} else {
			$this->conditionsOr[] = $condition;
		}
		return $this;
	}

	/**
	 * Returns related fields for section SELECT.
	 *
	 * @return array
	 */
	public function loadSelectRelatedFields(): array
	{
		$fields = [];
		foreach ($this->relatedFields as $key => $field) {
			$alias = is_numeric($key) ? $field['columnAlias'] : $key;
			if ('INVENTORY' === $field['sourceField']) {
				$fields = [...$fields, ...$this->loadInventoryField($field, $alias)];
			} elseif ('INVENTORY' === ($field['advancedType'] ?? null)) {
				$fields = [...$fields, ...$this->loadInventoryRelatedField($field, $alias)];
			} elseif ('M2M' === ($field['advancedType'] ?? null)) {
				$fields = [...$fields, ...$this->loadManyToManyRelatedFields($field, $alias)];
			} elseif (($queryField = $this->getQueryRelatedField($field)) && method_exists($queryField, 'getSelectQuery')) {
				$fields[$alias] = $queryField->getSelectQuery();
				$queryField->addJoin();
			} else {
				$fields[$alias] = $this->resolveRelatedField($field);
			}
		}

		return $fields;
	}

	/**
	 * Set related field.
	 *
	 * @param string[]   $field
	 * @param mixed|null $key
	 *
	 * @return self
	 */
	public function addRelatedField(array $field, mixed $key = null): self
	{
		if (empty($field['columnAlias'])) {
			$field['columnAlias'] = $this->createColumnAlias($field);
		}

		if (!\in_array($field, $this->relatedFields)) {
			if (is_numeric($key) || null === $key) {
				$this->relatedFields[] = $field;
			} else {
				$this->relatedFields[$key] = $field;
			}
		}

		$this->selectOrder[] = $field['columnAlias'];

		return $this;
	}

	/**
	 * Set source record.
	 *
	 * @param int $sourceRecord
	 *
	 * @return $this
	 */
	public function setSourceRecord(int $sourceRecord): self
	{
		$this->sourceRecord = $sourceRecord;
		return $this;
	}

	/**
	 * Appends a JOIN part to the query.
	 *
	 * @example ['INNER JOIN', 'vtiger_user2role', 'vtiger_user2role.userid = vtiger_users.id']
	 *
	 * @param array $join
	 *
	 * @return $this
	 */
	public function addJoin(array $join): self
	{
		if (!isset($this->joins[$join[1]])) {
			$this->joins[$join[1]] = $join;
		}

		return $this;
	}

	/**
	 * Add table to query.
	 *
	 * @param string $tableName
	 */
	public function addTableToQuery(string $tableName): self
	{
		$this->tablesList[$tableName] = $tableName;

		return $this;
	}

	/**
	 * Set ignore comma.
	 *
	 * @param bool $val
	 */
	public function setIgnoreComma(bool $val): void
	{
		$this->ignoreComma = $val;
	}

	/**
	 * Get ignore comma.
	 *
	 * @return bool
	 */
	public function getIgnoreComma(): bool
	{
		return $this->ignoreComma;
	}

	/**
	 * Set order.
	 *
	 * @param string      $fieldName
	 * @param string      $order     ASC/DESC
	 * @param string|null $alias
	 *
	 * @return self
	 */
	public function setOrder(string $fieldName, bool|string $order = false, ?string $alias = null): self
	{
		if (false !== strpos($fieldName, ':')) {
			$this->order = array_merge($this->order, [
				$alias ?? $this->createColumnAlias($this->prepareRelatedFieldStructure($fieldName)) => $order,
			]);
		} else {
			$queryField = $this->getQueryField($fieldName);
			$this->order = array_merge($this->order, $queryField->getOrderBy($order));
		}

		return $this;
	}

	/**
	 * Set group.
	 *
	 * @param string      $fieldName
	 * @param string|null $alias
	 *
	 * @return self
	 */
	public function setGroup(string $fieldName, ?string $alias = null): self
	{
		if (false !== strpos($fieldName, ':')) {
			$this->group[] = $alias ?? $this->createColumnAlias(
				$this->prepareRelatedFieldStructure($fieldName),
			);
		} else {
			$queryField = $this->getQueryField($fieldName);
			$this->group[] = $queryField->getColumnName();
		}

		return $this;
	}

	/**
	 * Set custom group.
	 *
	 * @param array|string $groups
	 *
	 * @return self
	 */
	public function setCustomGroup(array|string $groups): self
	{
		if (\is_array($groups)) {
			foreach ($groups as $key => $group) {
				if (is_numeric($key)) {
					$this->group[] = $group;
				} else {
					$this->group[$key] = $group;
				}
			}
		} else {
			$this->group[] = $groups;
		}

		return $this;
	}

	/**
	 * Function sets the field for which the duplicated values will be searched.
	 *
	 * @param string   $fieldName
	 * @param bool|int $ignoreEmptyValue
	 */
	public function setSearchFieldsForDuplicates(string $fieldName, bool|int $ignoreEmptyValue = true): void
	{
		$field = $this->getModuleField($fieldName);
		if ($field && !isset($this->tablesList[$field->getTableName()])) {
			$this->tablesList[$field->getTableName()] = $field->getTableName();
		}
		$this->searchFieldsForDuplicates[$fieldName] = $ignoreEmptyValue;
	}

	/**
	 * Get fields module.
	 *
	 * @return \Vtiger_Field_Model[]
	 */
	public function getModuleFields(): array
	{
		if ($this->fieldsModel) {
			return $this->fieldsModel;
		}
		$moduleFields = $this->moduleModel->getFields();
		foreach ($moduleFields as $fieldName => &$fieldModel) {
			if ($fieldModel->isReferenceField()) {
				$this->referenceFields[$fieldName] = $fieldModel->getReferenceList();
			}
			if ('owner' === $fieldModel->getFieldDataType()) {
				$this->ownerFields[] = $fieldName;
			}
		}

		return $this->fieldsModel = $moduleFields;
	}

	/**
	 * Get fields module.
	 *
	 * @param string $moduleName
	 *
	 * @return \Vtiger_Field_Model[]
	 */
	public function getRelatedModuleFields(string $moduleName): array|\Vtiger_Field_Model
	{
		if (isset($this->relatedFieldsModel[$moduleName])) {
			return $this->relatedFieldsModel[$moduleName];
		}

		return $this->relatedFieldsModel[$moduleName] = \Vtiger_Module_Model::getInstance($moduleName)->getFields();
	}

	/**
	 * Get field module.
	 *
	 * @param string $fieldName
	 *
	 * @return \Vtiger_Field_Model|null
	 */
	public function getModuleField(string $fieldName): ?\Vtiger_Field_Model
	{
		if (!$this->fieldsModel) {
			$this->getModuleFields();
		}
		if (isset($this->fieldsModel[$fieldName])) {
			return $this->fieldsModel[$fieldName];
		}

		return null;
	}

	/**
	 *  Get field in related module.
	 *
	 * @param string $fieldName
	 * @param string $moduleName
	 *
	 * @return \Vtiger_Field_Model|bool
	 */
	public function getRelatedModuleField(string $fieldName, string $moduleName): ?\Vtiger_Field_Model
	{
		return $this->getRelatedModuleFields($moduleName)[$fieldName] ?? null;
	}

	/**
	 * Get default custom view query.
	 *
	 * @return Query
	 */
	public function getDefaultCustomViewQuery(): bool|Query
	{
		$customView = CustomView::getInstance($this->moduleName, $this->user);
		$viewId = $customView->getViewId();
		if (empty($viewId) || 0 === $viewId) {
			return false;
		}

		return $this->getCustomViewQueryById($viewId);
	}

	/**
	 * Init function for default custom view.
	 *
	 * @param bool $noCache
	 * @param bool $onlyFields
	 *
	 * @return mixed
	 */
	public function initForDefaultCustomView(bool $noCache = false, bool $onlyFields = false): mixed
	{
		$customView = CustomView::getInstance($this->moduleName, $this->user);
		$viewId = $customView->getViewId($noCache);
		if (empty($viewId) || 0 === $viewId) {
			return false;
		}
		$this->initForCustomViewById($viewId, $onlyFields);

		return $viewId;
	}

	/**
	 * Get custom view query by id.
	 *
	 * @param int|string $viewId
	 *
	 * @return Query
	 */
	public function getCustomViewQueryById($viewId): Query
	{
		$this->initForCustomViewById($viewId);

		return $this->createQuery();
	}

	/**
	 * Get advanced conditions.
	 *
	 * @return array
	 */
	public function getAdvancedConditions(): array
	{
		return $this->advancedConditions;
	}

	/**
	 * Set advanced conditions.
	 *
	 * @param array $advancedConditions
	 *
	 * @return $this
	 */
	public function setAdvancedConditions(array $advancedConditions): self
	{
		$this->advancedConditions = $advancedConditions;

		return $this;
	}

	/**
	 * Get custom view by id.
	 *
	 * @param mixed $viewId
	 * @param bool  $onlyFields
	 *
	 * @return $this
	 */
	public function initForCustomViewById(mixed $viewId, bool $onlyFields = false): self
	{
		$this->fields[] = 'id';
		$customView = CustomView::getInstance($this->moduleName, $this->user);
		foreach ($customView->getColumnsListByCvid($viewId) as $cvColumn) {
			$this->addCustomViewFields($cvColumn);
		}
		foreach (CustomView::getDuplicateFields($viewId) as $fields) {
			$this->setSearchFieldsForDuplicates($fields['fieldname'], (bool) $fields['ignore']);
		}
		if ('Calendar' === $this->moduleName && !\in_array('activitytype', $this->fields)) {
			$this->fields[] = 'activitytype';
		} elseif ('Documents' === $this->moduleName && \in_array('filename', $this->fields)) {
			if (!\in_array('filelocationtype', $this->fields)) {
				$this->fields[] = 'filelocationtype';
			}
			if (!\in_array('filestatus', $this->fields)) {
				$this->fields[] = 'filestatus';
			}
		} elseif ('EmailTemplates' === $this->moduleName && !\in_array('sys_name', $this->fields)) {
			$this->fields[] = 'sys_name';
		}
		if (!$onlyFields) {
			$this->conditions = CustomView::getConditions($viewId);
			if (($customView = CustomView::getCustomViewById($viewId)) && $customView['advanced_conditions']) {
				$this->setAdvancedConditions($customView['advanced_conditions']);
				$this->setDistinct('id');
			}
		}

		return $this;
	}

	/**
	 * Parsing advanced filters conditions.
	 *
	 * @param mixed $advFilterList
	 *
	 * @return $this
	 */
	public function parseAdvFilter(mixed $advFilterList = false): self
	{
		if (!$advFilterList) {
			$advFilterList = $this->advFilterList;
		}
		if (!$advFilterList) {
			return $this;
		}
		foreach ($advFilterList as $group => &$filters) {
			$and = ('and' === $group || 1 === (int) $group);
			if (isset($filters['columns'])) {
				$filters = $filters['columns'];
			}
			foreach ($filters as &$filter) {
				if (isset($filter['columnname'])) {
					[$tableName, $columnName, $fieldName] = array_pad(explode(':', $filter['columnname']), 3, false);
					if (empty($fieldName) && 'crmid' === $columnName && 'vtiger_crmentity' === $tableName) {
						$fieldName = $this->getColumnName('id');
					}
					$this->addCondition($fieldName, $filter['value'], $filter['comparator'], $and);
				} else {
					if (!empty($filter['source_field_name'])) {
						$this->addRelatedCondition([
							'sourceField' => $filter['source_field_name'],
							'relatedModule' => $filter['module_name'],
							'relatedField' => $filter['field_name'],
							'value' => $filter['value'],
							'operator' => $filter['comparator'],
							'conditionGroup' => $and,
						]);
					} elseif (0 === strpos($filter['field_name'], 'relationColumn_') && preg_match('/(^relationColumn_)(\d+)$/', $filter['field_name'], $matches)) {
						if (\in_array($matches[2], $this->advancedConditions['relationColumns'] ?? [])) {
							$this->advancedConditions['relationColumnsValues'][$matches[2]] = $filter;
						}
					} else {
						$this->addCondition($filter['field_name'], $filter['value'], $filter['comparator'], $and);
					}
				}
			}
		}

		return $this;
	}

	/**
	 * Create query.
	 *
	 * @param mixed $reBuild
	 *
	 * @return Query
	 */
	public function createQuery(mixed $reBuild = false): Query
	{
		if (!$this->buildedQuery || $reBuild) {
			$this->query = new Query();
			$this->loadSelect();
			$this->loadFrom();
			$this->loadWhere();
			$this->loadOrder();
			$this->loadJoin();
			$this->loadGroup();
			if (!empty($this->limit)) {
				$this->query->limit($this->limit);
			}
			if (!empty($this->offset)) {
				$this->query->offset($this->offset);
			}
			if (isset($this->distinct)) {
				$this->query->distinct($this->distinct);
			}
			$this->buildedQuery = $this->query;
		}

		return $this->buildedQuery;
	}

	/**
	 * Sets the SELECT part of the query.
	 */
	public function loadSelect(): void
	{
		$allFields = array_keys($this->getModuleFields());
		$allFields[] = 'id';
		$this->fields = array_intersect($this->fields, $allFields);
		$columns = [];

		foreach ($this->fields as $fieldName) {
			$queryField = $this->getQueryField($fieldName);
			$columns[$fieldName] = match (true) {
				isset($this->concatColumn[$fieldName]) => new Expression($this->concatColumn[$fieldName]),
				method_exists($queryField, 'getSelectQuery') => $queryField->getSelectQuery(),
				default => $queryField->getColumnName()
			};
		}

		$columns = [...$columns, ...$this->loadSelectRelatedFields()];
		$columns = [...array_intersect_key(array_flip($this->selectOrder), $columns), ...$columns];

		foreach ($this->customColumns as $key => $customColumn) {
			if (is_numeric($key)) {
				$columns[] = $customColumn;
			} else {
				$columns[$key] = $customColumn;
			}
		}

		$this->query->select($columns);
	}

	/**
	 * Get column name by field name.
	 *
	 * @param string $fieldName
	 *
	 * @return string
	 */
	public function getColumnName(string $fieldName): string
	{
		if ('id' === $fieldName) {
			$baseTable = $this->entityModel->table_name;
			return $baseTable . '.' . $this->entityModel->tab_name_index[$baseTable];
		}
		$field = $this->getModuleField($fieldName);

		return $field ? $field->getTableName() . '.' . $field->getColumnName() : '';
	}

	/**
	 * Sets the FROM part of the query.
	 */
	public function loadFrom(): void
	{
		$this->query->from($this->entityModel->table_name);
	}

	/**
	 * Sets the JOINs part of the query.
	 */
	public function loadJoin(): void
	{
		$tableJoin = [];
		$moduleTableIndexList = $this->entityModel->tab_name_index;
		$baseTable = $this->entityModel->table_name;
		$baseTableIndex = $moduleTableIndexList[$baseTable];
		foreach ($this->fields as $fieldName) {
			if ('id' === $fieldName) {
				continue;
			}
			$field = $this->getModuleField($fieldName);
			if ('reference' === $field->getFieldDataType()) {
				$tableJoin[$field->getTableName()] = 'INNER JOIN';
				foreach ($this->referenceFields[$fieldName] as $moduleName) {
					if ('Users' === $moduleName && 'Users' !== $this->moduleName) {
						$this->addJoin(['LEFT JOIN', 'vtiger_users vtiger_users' . $fieldName, "{$field->getTableName()}.{$field->getColumnName()} = vtiger_users{$fieldName}.id"]);
						$this->addJoin(['LEFT JOIN', 'vtiger_groups vtiger_groups' . $fieldName, "{$field->getTableName()}.{$field->getColumnName()} = vtiger_groups{$fieldName}.groupid"]);
					}
				}
			}
			if (!isset($this->tablesList[$field->getTableName()])) {
				$this->tablesList[$field->getTableName()] = $field->getTableName();
				$tableJoin[$field->getTableName()] = $this->entityModel->getJoinClause($field->getTableName());
			}
		}
		foreach ($this->getEntityDefaultTableList() as $table) {
			if (!isset($this->tablesList[$table])) {
				$this->tablesList[$table] = $table;
			}
			$tableJoin[$table] = 'INNER JOIN';
		}
		if ($this->ownerFields) {
			// there are more than one field pointing to the users table, the real one is the one called assigned_user_id if there is one, otherwise pick the first
			if (\in_array('assigned_user_id', $this->ownerFields)) {
				$ownerField = 'assigned_user_id';
			} else {
				$ownerField = $this->ownerFields[0];
			}
		}
		foreach ($this->getEntityDefaultTableList() as $tableName) {
			$this->query->join($tableJoin[$tableName], $tableName, "$baseTable.$baseTableIndex = $tableName.{$moduleTableIndexList[$tableName]}");
			unset($this->tablesList[$tableName]);
		}
		unset($this->tablesList[$baseTable]);
		foreach ($this->tablesList as $tableName) {
			$joinType = $tableJoin[$tableName] ?? $this->entityModel->getJoinClause($tableName);
			if ('vtiger_users' === $tableName) {
				$field = $this->getModuleField($ownerField);
				$this->addJoin([$joinType, $tableName, "{$field->getTableName()}.{$field->getColumnName()} = $tableName.id"]);
			} elseif ('vtiger_groups' == $tableName) {
				$field = $this->getModuleField($ownerField);
				$this->addJoin([$joinType, $tableName, "{$field->getTableName()}.{$field->getColumnName()} = $tableName.groupid"]);
			} elseif (isset($moduleTableIndexList[$tableName])) {
				$this->addJoin([$joinType, $tableName, "$baseTable.$baseTableIndex = $tableName.$moduleTableIndexList[$tableName]"]);
			}
		}
		if ($this->searchFieldsForDuplicates) {
			$duplicateCheckClause = [];
			$queryGenerator = new self($this->moduleName, $this->user->getId());
			$queryGenerator->setStateCondition($this->getState());
			$queryGenerator->permissions = $this->permissions;
			$queryGenerator->setFields(array_keys($this->searchFieldsForDuplicates));
			foreach ($this->searchFieldsForDuplicates as $fieldName => $ignoreEmptyValue) {
				if ($ignoreEmptyValue) {
					$queryGenerator->addCondition($fieldName, '', 'ny');
				}
				$queryGenerator->setGroup($fieldName);
				$fieldModel = $this->getModuleField($fieldName);
				$duplicateCheckClause[] = $fieldModel->getTableName() . '.' . $fieldModel->getColumnName() . ' = duplicates.' . $fieldModel->getName();
			}
			$subQuery = $queryGenerator->createQuery();
			$subQuery->andHaving(new Expression('COUNT(1) > 1'));
			$this->joins['duplicates'] = ['INNER JOIN', ['duplicates' => $subQuery], implode(' AND ', $duplicateCheckClause)];
		}
		uksort($this->joins, static fn ($a, $b) => (int) (!isset($moduleTableIndexList[$a]) && isset($moduleTableIndexList[$b])));
		foreach ($this->joins as $join) {
			$type = $join[0];
			$table = $join[1];
			$tableKey = \is_array($table) ? array_key_first($table) : $table;
			$on = $join[2] ?? '';
			$params = $join[3] ?? [];

			if (empty($this->query->joinTables[$tableKey])) {
				$this->query->join($type, $table, $on, $params);
			}
		}
	}

	/**
	 * Get entity default table list.
	 *
	 * @return array
	 */
	public function getEntityDefaultTableList(): array
	{
		if (isset($this->entityModel->tab_name_index['vtiger_crmentity'])) {
			return ['vtiger_crmentity'];
		}

		return [];
	}

	/**
	 * Sets the WHERE part of the query.
	 */
	public function loadWhere(): void
	{
		if (null !== $this->stateCondition) {
			$this->query->andWhere($this->getStateCondition());
		}
		if ($this->advancedConditions) {
			$this->loadAdvancedConditions();
		}
		$this->query->andWhere(['and', array_merge(['and'], $this->conditionsAnd), array_merge(['or'], $this->conditionsOr)]);
		$this->query->andWhere($this->parseConditions($this->conditions));
		if ($this->permissions) {
			if (Config::security('CACHING_PERMISSION_TO_RECORD') && 'Users' !== $this->moduleName) {
				$userId = $this->user->getId();
				$this->query->andWhere(['like', 'vtiger_crmentity.users', ",$userId,"]);
			} else {
				PrivilegeQuery::getConditions($this->query, $this->moduleName, $this->user, $this->sourceRecord);
			}
		}
	}

	/**
	 * Get records state.
	 *
	 * @return string
	 */
	public function getState(): string
	{
		if (null === $this->stateCondition) {
			return 'All';
		}
		switch ($this->stateCondition) {
			default:
			case 0:
				$stateCondition = 'Active';
				break;
			case 1:
				$stateCondition = 'Trash';
				break;
			case 2:
				$stateCondition = 'Archived';
				break;
		}

		return $stateCondition;
	}

	/**
	 * Set state condition.
	 *
	 * @param string $state
	 *
	 * @return $this
	 */
	public function setStateCondition(string $state): self
	{
		switch ($state) {
			default:
			case 'Active':
				$this->stateCondition = 0;
				break;
			case 'Trash':
				$this->stateCondition = 1;
				break;
			case 'Archived':
				$this->stateCondition = 2;
				break;
			case 'All':
				$this->stateCondition = null;
				break;
		}

		return $this;
	}

	/**
	 * Set condition.
	 *
	 * @param string $fieldName
	 * @param mixed  $value
	 * @param string $operator
	 * @param mixed  $groupAnd
	 * @param bool   $userFormat
	 *
	 * @see Condition::ADVANCED_FILTER_OPTIONS
	 * @see Condition::DATE_OPERATORS
	 *
	 * @return $this
	 */
	public function addCondition(string $fieldName, mixed $value, string $operator, mixed $groupAnd = true, bool $userFormat = false): self
	{
		$condition = $this->getCondition($fieldName, $value, $operator, $userFormat);
		if ($condition) {
			if ($groupAnd) {
				$this->conditionsAnd[] = $condition;
			} else {
				$this->conditionsOr[] = $condition;
			}
		} else {
			Log::error('Wrong condition');
		}

		return $this;
	}

	/**
	 * Get query field instance.
	 *
	 * @param string $fieldName
	 *
	 * @throws AppException
	 *
	 * @return BaseField
	 */
	public function getQueryField(string $fieldName): BaseField
	{
		if (isset($this->queryFields[$fieldName])) {
			return $this->queryFields[$fieldName];
		}
		if ('id' === $fieldName || $fieldName === $this->getModuleModel()->basetableid) {
			$queryField = new Conditions\QueryFields\IdField($this, '');
			return $this->queryFields[$fieldName] = $queryField;
		}
		$field = $this->getModuleField($fieldName);
		if (empty($field)) {
			Log::error("Not found field model | Field name: '$fieldName' in module" . $this->getModule());
			throw new AppException("ERR_NOT_FOUND_FIELD_MODEL|$fieldName|" . $this->getModule());
		}

		$className = '\App\Conditions\QueryFields\\' . ucfirst($field->getFieldDataType()) . 'Field';
		if (!class_exists($className)) {
			Log::error('Not found query field condition | FieldDataType: ' . ucfirst($field->getFieldDataType()));
			throw new AppException('ERR_NOT_FOUND_QUERY_FIELD_CONDITION|' . $fieldName);
		}
		$queryField = new $className($this, $field);

		return $this->queryFields[$fieldName] = $queryField;
	}

	/**
	 * Gets query field instance for inventory field.
	 *
	 * @param string $fieldName
	 *
	 * @return Conditions\QueryFields\Inventory\BaseField
	 */
	public function getQueryInvField(string $fieldName): Conditions\QueryFields\Inventory\BaseField
	{
		$field = $this->getModuleModel()->getInventoryModel()->getField($fieldName);
		if (empty($field)) {
			Log::error("Not found inv field model | Field name: '{$fieldName}' in module" . $this->getModule());
			throw new AppException("ERR_NOT_FOUND_FIELD_MODEL|$fieldName|" . $this->getModule());
		}

		$className = '\App\Conditions\QueryFields\Inventory\\' . ucfirst($field->getType()) . 'Field';
		if (!class_exists($className)) {
			$className = '\App\Conditions\QueryFields\Inventory\BaseField';
		}

		if (!class_exists($className)) {
			Log::error('Not found query inv field condition | FieldDataType: ' . ucfirst($field->getType()));
			throw new AppException('ERR_NOT_FOUND_QUERY_INV_FIELD_CONDITION|' . $fieldName);
		}

		return new $className($this, $field);
	}

	/**
	 * Set condition on reference module fields.
	 *
	 * Example param:
	 * ```php
	 * $queryGenerator->addRelatedCondition([
	 * 	'relatedModule' => 'Accounts',
	 * 	'relatedField' => 'accountname',
	 * 	'sourceField' => 'parent_id',
	 * 	'value' => 'test',
	 * 	'operator' => 'e',
	 * 	'conditionGroup' => true
	 * ]);
	 * ```
	 *
	 * @param array $condition
	 */
	public function addRelatedCondition(array $condition): void
	{
		$queryCondition = $this->getRelatedCondition($condition);
		if ($queryCondition) {
			if ($condition['conditionGroup'] ?? true) {
				$this->conditionsAnd[] = $queryCondition;
			} else {
				$this->conditionsOr[] = $queryCondition;
			}
		} else {
			Log::error('Wrong condition');
		}
	}

	/**
	 * Set related field join.
	 *
	 * @param string[] $fieldDetail
	 *
	 * @return bool|\Vtiger_Field_Model
	 */
	public function addRelatedJoin(array $fieldDetail): bool|\Vtiger_Field_Model
	{
		$relatedFieldModel = $this->getRelatedModuleField($fieldDetail['relatedField'], $fieldDetail['relatedModule']);
		if (!$relatedFieldModel || !$relatedFieldModel->isActiveField()) {
			Log::warning("Field in related module is inactive or does not exist. Related module: {$fieldDetail['relatedModule']} | Related field: {$fieldDetail['relatedField']}");
			return false;
		}

		$queryField = $this->getQueryRelatedField($fieldDetail);
		$queryField->addJoin();

		return $relatedFieldModel;
	}

	/**
	 * Get query related field instance.
	 *
	 * @param array|string        $relatedInfo
	 * @param \Vtiger_Field_Model $field
	 *
	 * @throws AppException
	 *
	 * @return BaseField
	 */
	public function getQueryRelatedField($relatedInfo, ?\Vtiger_Field_Model $field = null): BaseField
	{
		if (!\is_array($relatedInfo)) {
			[$fieldName, $relatedModule, $sourceFieldName] = array_pad(explode(':', $relatedInfo), 3, false);
			$relatedInfo = [
				'sourceField' => $sourceFieldName,
				'relatedModule' => $relatedModule,
				'relatedField' => $fieldName,
			];
		}
		$relatedModule = $relatedInfo['relatedModule'];
		$fieldName = $relatedInfo['relatedField'];

		if (isset($this->relatedQueryFields[$relatedModule][$fieldName])) {
			$queryField = clone $this->relatedQueryFields[$relatedModule][$fieldName];
			$queryField->setRelated($relatedInfo);
			return $queryField;
		}
		if ('id' === $fieldName) {
			$queryField = new Conditions\QueryFields\IdField($this, '');
			$queryField->setRelated($relatedInfo);
			return $queryField;
		}

		if (null === $field) {
			$field = $this->getRelatedModuleField($fieldName, $relatedModule);
		}
		$className = '\App\Conditions\QueryFields\\' . ucfirst($field->getFieldDataType()) . 'Field';
		if (!class_exists($className)) {
			Log::error('Not found query field condition');
			throw new AppException('ERR_NOT_FOUND_QUERY_FIELD_CONDITION');
		}
		$queryField = new $className($this, $field);
		$queryField->setRelated($relatedInfo);

		return $this->relatedQueryFields[$relatedModule][$field->getName()] = $queryField;
	}

	/**
	 * Set order for related module.
	 *
	 * @param string[] $orderDetail
	 */
	public function setRelatedOrder(array $orderDetail): void
	{
		$field = $this->addRelatedJoin($orderDetail);
		if (!$field) {
			Log::error('Not found source field');
		}
		$queryField = $this->getQueryRelatedField($orderDetail, $field);
		$this->order = array_merge($this->order, $queryField->getOrderBy($orderDetail['relatedSortOrder']));
	}

	/**
	 * Sets the ORDER BY part of the query.
	 */
	public function loadOrder(): void
	{
		if ($this->order) {
			$this->query->orderBy($this->order);
		}
	}

	/**
	 * Sets the GROUP BY part of the query.
	 */
	public function loadGroup(): void
	{
		if ($this->group) {
			$this->query->groupBy(array_unique($this->group));
		}
	}

	/**
	 * Parse base search condition to db condition.
	 *
	 * @param array $searchParams Example: [[["firstname","a","Tom"]]]
	 *
	 * @return array
	 */
	public function parseBaseSearchParamsToCondition(array $searchParams): array
	{
		if (empty($searchParams)) {
			return [];
		}
		$advFilterConditionFormat = [];
		$glueOrder = ['and', 'or'];
		$groupIterator = 0;
		foreach ($searchParams as $groupInfo) {
			if (!empty($groupInfo)) {
				$groupColumnsInfo = [];
				foreach ($groupInfo as $fieldSearchInfo) {
					if ($fieldSearchInfo) {
						[$fieldNameInfo, $operator, $fieldValue] = array_pad($fieldSearchInfo, 3, false);
						$fieldValue = Purifier::decodeHtml($fieldValue);
						[$fieldName, $moduleName, $sourceFieldName] = array_pad(explode(':', $fieldNameInfo), 3, false);
						if (!empty($sourceFieldName)) {
							$field = $this->getRelatedModuleField($fieldName, $moduleName);
						} else {
							$field = $this->getModuleField($fieldName);
						}
						if ($field && ('date_start' === $fieldName || 'due_date' === $fieldName || 'datetime' === $field->getFieldDataType())) {
							$dateValues = explode(',', $fieldValue);
							// Indicate whether it is fist date in the between condition
							$isFirstDate = true;
							foreach ($dateValues as $key => $dateValue) {
								$dateTimeCompoenents = explode(' ', $dateValue);
								if (empty($dateTimeCompoenents[1])) {
									if ($isFirstDate) {
										$dateTimeCompoenents[1] = '00:00:00';
									} else {
										$dateTimeCompoenents[1] = '23:59:59';
									}
								}
								$dateValue = implode(' ', $dateTimeCompoenents);
								$dateValues[$key] = $dateValue;
								$isFirstDate = false;
							}
							$fieldValue = implode(',', $dateValues);
						}
						$groupColumnsInfo[] = ['field_name' => $fieldName, 'module_name' => $moduleName, 'source_field_name' => $sourceFieldName, 'comparator' => $operator, 'value' => $fieldValue];
					}
				}
				$advFilterConditionFormat[$glueOrder[$groupIterator]] = $groupColumnsInfo;
			}
			++$groupIterator;
		}

		return $advFilterConditionFormat;
	}

	/**
	 * Parse search condition to standard condition.
	 *
	 * @param array $searchParams
	 *
	 * @return array
	 */
	public function parseSearchParams(array $searchParams): array
	{
		$glueOrder = ['AND', 'OR'];
		$searchParamsConditions = [];
		foreach ($searchParams as $key => $conditions) {
			if (empty($conditions)) {
				continue;
			}
			$searchParamsConditions['condition'] = $glueOrder[$key];
			$searchParamsConditions['rules'] = [];
			foreach ($conditions as $condition) {
				[$fieldName, , $sourceFieldName] = array_pad(explode(':', $condition[0]), 3, false);
				if (!$sourceFieldName) {
					$condition[0] = "{$fieldName}:{$this->getModule()}";
				}
				$searchParamsConditions['rules'][] = ['fieldname' => $condition[0], 'operator' => $condition[1], 'value' => $condition[2]];
			}
		}

		return $searchParamsConditions;
	}

	/**
	 * Returns condition for field in related module.
	 *
	 * @param array $condition
	 *
	 * @throws AppException
	 *
	 * @return array|bool
	 */
	public function getRelatedCondition(array $condition): array|bool
	{
		$field = $this->addRelatedJoin($condition);
		if (!$field) {
			Log::error('Not found source field', __METHOD__);
			return false;
		}
		$queryField = $this->getQueryRelatedField($condition, $field);
		$queryField->setValue($condition['value']);
		$queryField->setOperator($condition['operator']);

		return $queryField->getCondition();
	}

	public function resolveRelatedField(array $field): string
	{
		$query = $this->getQueryRelatedField($field);
		$query->addJoin();

		return $query->getColumnName();
	}

	public function getManyToManyRelatedField(array $field): BaseField
	{
		$fieldName = $field['relatedField'];
		$moduleName = $field['relatedModule'];
		$module = \Vtiger_Module_Model::getInstance($moduleName);
		$fieldModel = $module->getFieldByName($fieldName);

		if ('id' === $fieldName || $fieldName === $module->basetableid) {
			$queryField = new Conditions\QueryFields\IdField($this);
			$queryField->setRelated($field);
			return $queryField;
		}
		if (empty($fieldModel)) {
			Log::error("Not found field model | Field name: '{$fieldName}' in module" . $this->getModule());
			throw new AppException("ERR_NOT_FOUND_FIELD_MODEL|$fieldName|" . $this->getModule());
		}

		$className = '\App\Conditions\QueryFields\\' . ucfirst($fieldModel->getFieldDataType()) . 'Field';

		if (!class_exists($className)) {
			Log::error('Not found query field condition | FieldDataType: ' . ucfirst($fieldModel->getFieldType()));
			throw new AppException('ERR_NOT_FOUND_M2M_FIELD_CONDITION|' . $fieldName);
		}
		$queryField = new $className($this, $fieldModel);
		$queryField->setRelated($field);

		return $queryField;
	}

	public function resolveRelTableName(array $field): string
	{
		$relatedModule = \Vtiger_Module_Model::getInstance($field['relatedModule']);
		$relatedFieldName = $field['relatedField'];
		if ('id' === $relatedFieldName) {
			$tableName = $relatedModule->getBaseTableName();
		} else {
			$relatedFieldModel = $relatedModule->getField($relatedFieldName);
			$tableName = $relatedFieldModel->getTableName();
		}

		return $tableName;
	}

	public function resolveRelTableIndex(array $field): string
	{
		$relatedModule = \Vtiger_Module_Model::getInstance($field['relatedModule']);

		return $relatedModule->getEntityInstance()->tab_name_index[$this->resolveRelTableName($field)];
	}

	/**
	 * Add custom view fields from column.
	 *
	 * @param string[] $cvColumn
	 */
	private function addCustomViewFields(array $cvColumn): void
	{
		$fieldName = $cvColumn['field_name'];
		$sourceFieldName = $cvColumn['source_field_name'];
		if ($sourceFieldName) {
			$this->addRelatedField([
				'sourceField' => $sourceFieldName,
				'relatedModule' => $cvColumn['module_name'],
				'relatedField' => $fieldName,
			]);
		} else {
			$this->setField($fieldName);
		}
	}

	/**
	 * Parse conditions to section where in query.
	 *
	 * @param array|null $conditions
	 *
	 * @throws AppException
	 *
	 * @return array
	 */
	private function parseConditions(?array $conditions): array
	{
		if (empty($conditions)) {
			return [];
		}

		$where = [$conditions['condition']];

		foreach ($conditions['rules'] as $rule) {
			if (isset($rule['condition'])) {
				$where[] = $this->parseConditions($rule);
			} else {
				$condition = null;
				$field = $this->prepareRelatedFieldStructure($rule['fieldname']);
				if ('INVENTORY' === $field['sourceField']) {
					$condition = $this->getInvCondition($field['relatedField'], $rule['value'], $rule['operator']);
				} elseif (null !== $field['advancedType']) {
					if ('M2M' === $field['advancedType']) {
						$condition = $this->getManyToManyCondition($field, $rule);
					}
				} elseif (!empty($field['sourceField'])) {
					$condition = $this->getRelatedCondition([
						...$field,
						'value' => $rule['value'],
						'operator' => $rule['operator'],
					]);
				} else {
					$condition = $this->getCondition($field['relatedField'], $rule['value'], $rule['operator']);
				}

				if (null !== $condition) {
					$where[] = $condition;
				}
			}
		}

		return $where;
	}

	private function getManyToManyCondition(array $field, array $rule): array
	{
		$queryField = $this->getManyToManyRelatedField($field);
		$queryField->setOperator($rule['operator']);
		$queryField->setValue($rule['value']);

		$this->addManyToManyJoin($field);

		return $queryField->getCondition();
	}

	/**
	 * Load advanced conditions to section where in query.
	 *
	 * @return void
	 */
	private function loadAdvancedConditions(): void
	{
		if (!empty($this->advancedConditions['relationId']) && ($relationModel = \Vtiger_Relation_Model::getInstanceById($this->advancedConditions['relationId']))) {
			$typeRelationModel = $relationModel->getTypeRelationModel();
			if (!method_exists($typeRelationModel, 'loadAdvancedConditionsByRelationId')) {
				$className = \get_class($typeRelationModel);
				Log::error("The relationship relationId: {$this->advancedConditions['relationId']} does not support advanced conditions | No function in the class: $className | Module: " . $this->getModule());
				throw new AppException("ERR_FUNCTION_NOT_FOUND_IN_CLASS||loadAdvancedConditionsByRelationId|$className|" . $this->getModule());
			}
			$typeRelationModel->loadAdvancedConditionsByRelationId($this);
		}
		if (!empty($this->advancedConditions['relationColumnsValues'])) {
			foreach ($this->advancedConditions['relationColumnsValues'] as $relationId => $value) {
				if ($relationModel = \Vtiger_Relation_Model::getInstanceById($relationId)) {
					$typeRelationModel = $relationModel->getTypeRelationModel();
					if (!method_exists($typeRelationModel, 'loadAdvancedConditionsByColumns')) {
						$className = \get_class($typeRelationModel);
						Log::error("The relationship relationId: {$relationId} does not support advanced conditions | No function in the class: $className | Module: " . $this->getModule());
						throw new AppException("ERR_FUNCTION_NOT_FOUND_IN_CLASS|loadAdvancedConditionsByColumns|$className|" . $this->getModule());
					}
					$typeRelationModel->loadAdvancedConditionsByColumns($this, $value);
				}
			}
		}
	}

	/**
	 * Get conditions for records state.
	 *
	 * @return array|string
	 */
	private function getStateCondition(): array
	{
		$condition = ['vtiger_crmentity.deleted' => $this->stateCondition];
		switch ($this->moduleName) {
			case 'Leads':
				$condition += ['vtiger_leaddetails.converted' => 0];
				break;
			case 'Users':
				$condition = [];
				break;
			default:
				break;
		}

		return $condition;
	}

	/**
	 * Returns condition for field in this module.
	 *
	 * @param string $fieldName
	 * @param mixed  $value
	 * @param string $operator
	 * @param bool   $userFormat
	 *
	 * @throws AppException
	 *
	 * @return array|bool|Expression
	 */
	private function getCondition(
		string $fieldName,
		mixed $value,
		string $operator,
		bool $userFormat = false
	): array|bool|Expression {
		$queryField = $this->getQueryField($fieldName);
		if ($userFormat && $queryField->getField()) {
			$value = $queryField->getField()->getUITypeModel()->getDbConditionBuilderValue($value, $operator);
		}
		$queryField->setValue($value)->setOperator($operator);
		$condition = $queryField->getCondition();
		if (
			$condition
			&& ($field = $this->getModuleField($fieldName))
			&& !isset($this->tablesList[$field->getTableName()])
		) {
			$this->tablesList[$field->getTableName()] = $field->getTableName();
		}

		return $condition;
	}

	/**
	 * Gets conditions for inventory field.
	 *
	 * @param string $fieldName
	 * @param mixed  $value
	 * @param string $operator
	 * @param bool   $userFormat
	 *
	 * @return array
	 */
	private function getInvCondition(string $fieldName, mixed $value, string $operator, bool $userFormat = false): array
	{
		$parseData = [];
		if ($this->getModuleModel()->isInventory()) {
			$queryField = $this->getQueryInvField($fieldName);
			if ($userFormat) {
				$value = $queryField->getDbConditionBuilderValue($value, $operator);
			}
			$queryField->setValue($value);
			$queryField->setOperator($operator);
			$parseData = $queryField->getCondition();
			$invTableName = $this->getModuleModel()->getInventoryModel()->getDataTableName();
			$tableName = $this->getModuleModel()->getBaseTableName();
			$tableIndex = $this->getModuleModel()->getBaseTableIndex();
			$this->addJoin(['LEFT JOIN', $invTableName, "{$tableName}.{$tableIndex} = {$invTableName}.crmid"]);
			if (null === $this->distinct) {
				$this->setDistinct('id');
			}
		}

		return $parseData;
	}

	private function loadInventoryField(array $field, string $key): array
	{
		$tableName = $this->getModuleModel()->getBaseTableName();
		$tableIndex = $this->getModuleModel()->getBaseTableIndex();
		$invTableName = $this->getModuleModel()->getInventoryModel()->getDataTableName();
		$this->addJoin(['LEFT JOIN', $invTableName, "{$tableName}.{$tableIndex} = {$invTableName}.crmid"]);

		return [$key => \sprintf('%s.%s', $invTableName, $field['relatedField'])];
	}

	private function loadInventoryRelatedField(array $field, string $key): array
	{
		$tableName = $this->getModuleModel()->getBaseTableName();
		$tableIndex = $this->getModuleModel()->getBaseTableIndex();
		$invTableName = $this->getModuleModel()->getInventoryModel()->getDataTableName();
		$this->addJoin(['LEFT JOIN', $invTableName, "{$tableName}.{$tableIndex} = {$invTableName}.crmid"]);

		$sourceFieldName = $field['sourceField'];
		$queryField = $this->getQueryRelatedField($field);
		$relTableName = $this->resolveRelTableName($field);
		$relTableIndex = $this->resolveRelTableIndex($field);
		$relTableAlias = $queryField->getTableName();

		if (\in_array($relTableName, ['vtiger_crmentity', 'vtiger_entity_stats'])) {
			$relField = $field;
			$relField['relatedField'] = 'id';
			$queryField2 = $this->getQueryRelatedField($relField);
			$baseTableName = $this->resolveRelTableName($relField);
			$baseTableAlias = $queryField2->getTableName();
			$columnNameAliasIndex = $queryField2->getColumnName();

			$this->addJoin([
				'LEFT JOIN',
				\sprintf('%s %s', $baseTableName, $baseTableAlias),
				\sprintf(
					'%s.%s = %s',
					$invTableName,
					$sourceFieldName,
					$columnNameAliasIndex,
				),
			])->addJoin([
				'LEFT JOIN',
				\sprintf('%s %s', $relTableName, $relTableAlias),
				\sprintf('%s = %s', "{$relTableAlias}.{$relTableIndex}", $columnNameAliasIndex)
			]);
		} else {
			$this->addJoin([
				'LEFT JOIN',
				\sprintf('%s %s', $relTableName, $relTableAlias),
				\sprintf('%s = %s', "{$invTableName}.{$sourceFieldName}", "{$relTableAlias}.{$relTableIndex}")
			]);
		}

		$columnName = $queryField->getColumnName();
		if (method_exists($queryField, 'getSelectQuery')) {
			$columnName = $queryField->getSelectQuery();
		}

		return [$key => $columnName];
	}

	private function loadManyToManyRelatedFields(array $field, string $key): array
	{
		$alias = '';
		$queryField = $this->getManyToManyRelatedField($field);
		if (method_exists($queryField, 'getSelectQuery')) {
			$alias = $queryField->getSelectQuery();
		} else {
			$alias = $queryField->getColumnName();
		}
		$this->addManyToManyJoin($field);

		return [$key => $alias];
	}

	private function createColumnAlias(array $field): string
	{
		$fieldCoordinates = QueryGeneratorFieldTransformer::combine(
			$field['relatedField'],
			$field['relatedModule'],
			$field['sourceField'],
			\array_key_exists('advancedType', $field) && QueryGeneratorFieldTransformer::INVENTORY_NAME === $field['advancedType'],
		);

		return AliasProvider::provide($fieldCoordinates);
	}

	private function prepareRelatedFieldStructure(string $fieldName): array
	{
		[$relatedFieldName, $relatedModule, $sourceField, $advancedType] = array_pad(
			explode(':', $fieldName),
			4,
			null,
		);

		return [
			'sourceField' => $sourceField,
			'relatedModule' => $relatedModule,
			'relatedField' => $relatedFieldName,
			'advancedType' => $advancedType,
		];
	}

	private function addManyToManyJoin(array $field): void
	{
		$relationId = (int) $field['sourceField'];
		$relation = \Vtiger_Relation_Model::getInstanceById($relationId);
		$relationTypeModel = $relation->getTypeRelationModel();

		$relationTypeModel->getQueryForReport($this, $field);
	}

	/**
	 * @param array{
	 *     sourceField: string,
	 *     relatedModule: string,
	 *     relatedField: string,
	 *     advancedType: string
	 * } $relatedFiledStructure
	 *
	 * @return string
	 */
	private function prepareManyToManyAlias(array $relatedFiledStructure): string
	{
		$queryField = $this->getManyToManyRelatedField($relatedFiledStructure);

		return $queryField->getColumnName();
	}
}
