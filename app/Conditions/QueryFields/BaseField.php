<?php

/**
 * Base query field conditions file.
 *
 * @package UIType
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mariusz Krzaczkowski <m.krzaczkowski@yetiforce.com>
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

namespace App\Conditions\QueryFields;

use App\Db;
use App\Log;
use App\QueryGenerator;
use yii\db\Expression;

/**
 * Base query field conditions class.
 */
class BaseField
{
	/**
	 * @var QueryGenerator
	 */
	protected $queryGenerator;

	/**
	 * @var \Vtiger_Field_Model
	 */
	protected $fieldModel;

	/**
	 * @var string
	 */
	protected $fullColumnName;

	/**
	 * @var string
	 */
	protected $tableName;

	/**
	 * @var array|string
	 */
	protected $value;

	/**
	 * @var string
	 */
	protected $operator;

	/**
	 * @var array Related detail
	 */
	protected $related = [];

	/**
	 * Constructor.
	 *
	 * @param QueryGenerator      $queryGenerator
	 * @param \Vtiger_Field_Model $fieldModel
	 * @param array|string        $value
	 * @param string              $operator
	 */
	public function __construct(QueryGenerator $queryGenerator, $fieldModel = false)
	{
		$this->queryGenerator = $queryGenerator;
		$this->fieldModel = $fieldModel;
	}

	/**
	 * Invoked when object is cloning.
	 */
	public function __clone()
	{
		$this->fullColumnName = null;
		$this->tableName = null;
	}

	/**
	 * Get module name.
	 *
	 * @return string
	 */
	public function getModuleName(): string
	{
		return $this->queryGenerator->getModule();
	}

	/**
	 * Set operator.
	 *
	 * @param string $operator
	 */
	public function setOperator(string $operator): void
	{
		$this->operator = strtolower($operator);
	}

	/**
	 * Set related details.
	 *
	 * @param array $relatedInfo
	 */
	public function setRelated(array $relatedInfo): void
	{
		$this->related = $relatedInfo;
	}

	/**
	 * Get related details.
	 *
	 * @param string|null $key
	 *
	 * @return array|string
	 */
	public function getRelated(?string $key = null)
	{
		return $key ? ($this->related[$key] ?? null) : $this->related;
	}

	/**
	 *  Get additional field model for list view.
	 *
	 * @return null|\Vtiger_Field_Model
	 */
	public function getListViewFields()
	{
		return null;
	}

	/**
	 * Get order by.
	 *
	 * @param mixed $order
	 *
	 * @return array
	 */
	public function getOrderBy($order = false): array
	{
		$order = $order && Db::DESC === strtoupper($order) ? SORT_DESC : SORT_ASC;
		return [$this->getColumnName() => $order];
	}

	/**
	 * Get column name.
	 *
	 * @return string
	 */
	public function getColumnName(): string
	{
		if ($this->fullColumnName) {
			return $this->fullColumnName;
		}
		return $this->fullColumnName = $this->getTableName() . '.' . $this->fieldModel->getColumnName();
	}

	public function addJoin()
	{
		if ($this->related) {
			$queryGenerator = $this->queryGenerator;
			$sourceFieldName = $this->getRelated('sourceField');
			$sourceFieldModel = $queryGenerator->getModuleField($sourceFieldName);
			$sourceTableName = $sourceFieldModel->getTableName();
			$sourceTableIndex = $sourceFieldModel->getColumnName();
			$sourceColumnAlias = \sprintf('%s.%s', $sourceTableName, $sourceTableIndex);

			$relTableName = $queryGenerator->resolveRelTableName($this->related);
			$relTableIndex = $queryGenerator->resolveRelTableIndex($this->related);
			$relTableAlias = \sprintf('%s%s', $relTableName, $this->getRelTablePostfix());

			if (\in_array($relTableName, ['vtiger_entity_stats', 'vtiger_crmentity'])) {
				$relData = $this->getRelated();
				$relData['relatedField'] = 'id';
				$sourceColumnAlias = $this->queryGenerator->resolveRelatedField($relData);
			}

			if ($sourceTableName && $sourceTableName !== $sourceFieldModel->getModule()->getBaseTableName()) {
				$queryGenerator->addTableToQuery($sourceTableName);
			}

			$queryGenerator->addJoin([
				'LEFT JOIN',
				\sprintf('%s %s', $relTableName, $relTableAlias),
				\sprintf('%s=%s.%s', $sourceColumnAlias, $relTableAlias, $relTableIndex)
			]);
		}
	}

	/**
	 * Get column name from source.
	 *
	 * @return string
	 */
	public function getColumnNameFromSource(): string
	{
		[$fieldName, $fieldModuleName, $sourceFieldName] = array_pad(explode(':', $this->value), 3, '');
		if ($sourceFieldName) {
			$fieldModel = $this->queryGenerator->getRelatedModuleField($fieldName, $fieldModuleName);
			$this->queryGenerator->addRelatedJoin([
				'sourceField' => $sourceFieldName,
				'relatedModule' => $fieldModuleName,
				'relatedField' => $fieldName,
			]);
		} else {
			$fieldModel = $this->queryGenerator->getModuleField($fieldName);
			$this->queryGenerator->addTableToQuery($fieldModel->getTableName());
		}
		return $fieldModel ? ($fieldModel->getTableName() . $sourceFieldName . '.' . $fieldModel->getColumnName()) : '';
	}

	/**
	 * Get table name.
	 *
	 * @return string
	 */
	public function getTableName(): string
	{
		if ($this->tableName) {
			return $this->tableName;
		}

		$table = $this->fieldModel->getTableName();

		if ($this->related) {
			$table .= $this->getRelTablePostfix();
		}

		return $this->tableName = $table;
	}

	/**
	 * Set table name.
	 *
	 * @param string $tableName
	 */
	public function setTableName($tableName): void
	{
		$this->tableName = $tableName;
	}

	/**
	 * Get condition.
	 *
	 * @param string|null $operator
	 *
	 * @return array|bool
	 */
	public function getCondition(?string $operator = null)
	{
		$fn = 'operator' . ucfirst($operator ?? $this->operator);
		if (method_exists($this, $fn)) {
			Log::trace("Entering to $fn in " . __CLASS__);
			return $this->{$fn}();
		}
		Log::error("Not found operator: $fn in  " . __CLASS__);
		return false;
	}

	/**
	 * Auto operator, it allows you to use formulas: * and _.
	 *
	 * @return array
	 */
	public function operatorA(): array
	{
		return $this->getCondition($this->getOperator());
	}

	/**
	 * Search for a specified pattern in a column.
	 * Wildcard - asterisk.
	 *
	 * @return array
	 */
	public function operatorWca(): array
	{
		return ['like', $this->getColumnName(), str_replace('*', '%', "%{$this->getValue()}%"), false];
	}

	/**
	 * Get value.
	 *
	 * @return mixed
	 */
	public function getValue()
	{
		return $this->value;
	}

	/**
	 * Set value.
	 *
	 * @param mixed $value
	 *
	 * @return $this
	 */
	public function setValue($value)
	{
		$this->value = $value;
		return $this;
	}

	/**
	 * Contains operator.
	 *
	 * @return array
	 */
	public function operatorC(): array
	{
		$columName = $this->getColumnName();
		$value = $this->getValue();
		if (\is_object($this->fieldModel) && $this->fieldModel instanceof \Vtiger_Field_Model) {
			$params = (array) $this->fieldModel->getFieldParams();
			if (isset($params['queryCondition']) && \in_array('c', $params['queryCondition']['operators'])) {
				foreach ($params['queryCondition']['skipCharacters'] as $character) {
					$columName = "Replace({$columName}, '{$character}', '')";
				}
				$value = str_replace($params['queryCondition']['skipCharacters'], '', $value);
				return ['and', new Expression("$columName LIKE '%" . $value . "%'")];
			}
		}
		return ['like', $columName, $value];
	}

	/**
	 * Equals operator.
	 *
	 * @return array
	 */
	public function operatorE(): array
	{
		$columName = $this->getColumnName();
		$value = $this->getValue();
		if (\is_object($this->fieldModel) && $this->fieldModel instanceof \Vtiger_Field_Model) {
			$params = (array) $this->fieldModel->getFieldParams();
			if (isset($params['queryCondition']) && \in_array('e', $params['queryCondition']['operators'])) {
				foreach ($params['queryCondition']['skipCharacters'] as $character) {
					$columName = "Replace({$columName}, '{$character}', '')";
				}
				$value = str_replace($params['queryCondition']['skipCharacters'], '', $value);
				return ['and', new Expression("$columName = '{$value}'")];
			}
		}
		return [$this->getColumnName() => $this->getValue()];
	}

	/**
	 * Not equal operator.
	 *
	 * @return array
	 */
	public function operatorN(): array
	{
		$value = $this->getValue();
		return [\is_array($value) ? 'not in' : '<>', $this->getColumnName(), $value];
	}

	/**
	 * Starts with operator.
	 *
	 * @return array
	 */
	public function operatorS()
	{
		return ['like', $this->getColumnName(), $this->getValue() . '%', false];
	}

	/**
	 * Ends with operator.
	 *
	 * @return array
	 */
	public function operatorEw()
	{
		return ['like', $this->getColumnName(), '%' . $this->getValue(), false];
	}

	/**
	 * Is empty operator.
	 *
	 * @return array
	 */
	public function operatorY(): array
	{
		return ['or',
			[$this->getColumnName() => null],
			['=', $this->getColumnName(), ''],
		];
	}

	/**
	 * Is not empty operator.
	 *
	 * @return array
	 */
	public function operatorNy(): array
	{
		return ['and',
			['not', [$this->getColumnName() => null]],
			['<>', $this->getColumnName(), ''],
		];
	}

	/**
	 * Does not contain operator.
	 *
	 * @return array
	 */
	public function operatorK(): array
	{
		return ['not like', $this->getColumnName(), $this->getValue()];
	}

	/**
	 * Is equal to selected field operator.
	 *
	 * @return array
	 */
	public function operatorEf(): array
	{
		return [$this->getColumnName() => new Expression($this->getColumnNameFromSource())];
	}

	/**
	 * Is not equal to selected field operator.
	 *
	 * @return array
	 */
	public function operatorNf(): array
	{
		return ['<>', $this->getColumnName(), new Expression($this->getColumnNameFromSource())];
	}

	/**
	 * Get field model.
	 *
	 * @return \Vtiger_Field_Model
	 */
	public function getField()
	{
		return $this->fieldModel;
	}

	/**
	 * Gets real operator.
	 *
	 * @return string
	 */
	public function getOperator(): string
	{
		$operator = $this->operator;
		if ('a' === $this->operator) {
			$operator = 'c';
			if (false !== strpos($this->getValue(), '*')) {
				$operator = 'wca';
			}
		}
		return $operator;
	}

	/**
	 * Get the postfix for the table of the related module used in the query.
	 *
	 * @return string
	 */
	protected function getRelTablePostfix(): string
	{
		$sourceFieldName = $this->getRelated('sourceField');
		$type = (string) $this->getRelated('advancedType');
		$relTableName = $this->queryGenerator->resolveRelTableName($this->related);
		if (\in_array($relTableName, ['vtiger_entity_stats', 'vtiger_crmentity'])) {
			$sourceFieldName = $this->getRelated('relatedModule') . $sourceFieldName;
		}

		return $sourceFieldName . $type;
	}
}
