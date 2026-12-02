{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Base-ConditionBuilder-FieldsListUitype -->
	<div>
		{assign var=FIELD_NAME value=$FIELD_MODEL->getFieldName()}
		{assign var=CV_FIELD_NAME value=$FIELD_MODEL->getCustomViewSelectColumnName()}
		{assign var=FIELD_TYPE value=$FIELD_MODEL->getFieldDataType()}
		{assign var=PICKLIST_VALUES value=$FIELD_MODEL->getModule()->getFieldsByType($FIELD_TYPE, true)}
		{assign var=PICKLIST_VALUES_REL value=[]}
		{if !empty($SELECTED_RELATED_FIELD_NAME) && $SOURCE_MODULE}
			{assign var=PICKLIST_VALUES_REL value=$PICKLIST_VALUES}
			{assign var=PICKLIST_VALUES value=Vtiger_Module_Model::getInstance($SOURCE_MODULE)->getFieldsByType($FIELD_TYPE, true)}
		{/if}
		<select class="js-picklist-field select2 form-control js-condition-builder-value"
			title="{\App\Language::translate('LBL_FIELDS_LIST', $FIELD_MODEL->getModuleName())}"
			data-validation-engine="validate[required]]"
			data-placeholder="{\App\Language::translate('LBL_SELECT_OPTION')}" data-js="value|container">
			{foreach item=PICKLIST_MODEL key=PICKLIST_NAME from=$PICKLIST_VALUES}
				{if $CV_FIELD_NAME !== $PICKLIST_MODEL->getCustomViewSelectColumnName()}
					<option value="{\App\Purifier::encodeHtml($PICKLIST_MODEL->getCustomViewSelectColumnName())}" {if $VALUE === $PICKLIST_MODEL->getCustomViewSelectColumnName()}selected{/if}>
						{\App\Language::translate($PICKLIST_MODEL->getFieldLabel(), $PICKLIST_MODEL->getModuleName())}
					</option>
				{/if}
			{/foreach}
			{if $PICKLIST_VALUES_REL}
				<optgroup label="{\App\Language::translate($FIELD_MODEL->getModuleName(), $FIELD_MODEL->getModuleName())}">
					{foreach item=PICKLIST_MODEL key=PICKLIST_NAME from=$PICKLIST_VALUES_REL}
						{if $CV_FIELD_NAME !== $PICKLIST_MODEL->getCustomViewSelectColumnName()}
							<option value="{\App\Purifier::encodeHtml($PICKLIST_MODEL->getCustomViewSelectColumnName($SELECTED_RELATED_FIELD_NAME))}" {if $VALUE === $PICKLIST_MODEL->getCustomViewSelectColumnName($SELECTED_RELATED_FIELD_NAME)}selected{/if}>
								{\App\Language::translate($PICKLIST_MODEL->getFieldLabel(), $PICKLIST_MODEL->getModuleName())}
							</option>
						{/if}
					{/foreach}
				</optgroup>
			{/if}
		</select>
	</div>
	<!-- /tpl-Base-ConditionBuilder-FieldsListUitype -->
{/strip}
