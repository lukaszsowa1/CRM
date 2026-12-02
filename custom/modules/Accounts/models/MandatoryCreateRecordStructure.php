<?php
/**
 * CUSTOM: record structure containing only mandatory fields.
 *
 * Used by Accounts_MandatoryCreateAjax_View ("Add record (custom)" modal).
 */

/**
 * Accounts mandatory create record structure model class.
 */
class Accounts_MandatoryCreateRecordStructure_Model extends Vtiger_QuickCreateRecordStructure_Model
{
	/**
	 * Get only mandatory fields that the current user can fill in when creating a record.
	 *
	 * @return Vtiger_Field_Model[]
	 */
	public function getStructure()
	{
		if (!empty($this->structuredValues)) {
			return $this->structuredValues;
		}
		Vtiger_Field_Model::$tabIndexDefaultSeq = 1000;
		$fieldsDependency = \App\FieldsDependency::getByRecordModel('QuickCreate', $this->record);
		$hiddenBackend = $fieldsDependency['hide']['backend'] ?: [];
		$hiddenFrontend = $fieldsDependency['hide']['frontend'] ?: [];
		foreach ($this->getModule()->getFieldsByBlocks() as $blockFields) {
			foreach ($blockFields as $fieldName => $fieldModel) {
				if (!$fieldModel->isMandatory() || !$fieldModel->isEditable('Create') || \in_array($fieldName, $hiddenBackend)) {
					continue;
				}
				$value = $this->record->get($fieldName);
				if (!empty($value)) {
					$fieldModel->set('fieldvalue', $value);
				} elseif ($defaultValue = $fieldModel->getDefaultFieldValue()) {
					$fieldModel->set('fieldvalue', $defaultValue);
				}
				if ($fieldModel->get('tabindex') > Vtiger_Field_Model::$tabIndexLastSeq) {
					Vtiger_Field_Model::$tabIndexLastSeq = $fieldModel->get('tabindex');
				}
				if (\in_array($fieldName, $hiddenFrontend)) {
					$fieldModel->set('hideField', true);
				}
				$this->structuredValues[$fieldName] = $fieldModel;
			}
		}
		++Vtiger_Field_Model::$tabIndexLastSeq;
		return $this->structuredValues;
	}
}
