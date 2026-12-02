{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Base-Edit-Field-CurrencyList -->
	{assign var=FIELD_INFO value=\App\Json::encode($FIELD_MODEL->getFieldInfo())}
	{assign var=PICKLIST_VALUES value=$FIELD_MODEL->getUITypeModel()->getCurrencies()}
	{assign var=SPECIAL_VALIDATOR value=$FIELD_MODEL->getValidator()}
	{assign var=FIELD_VALUE value=$FIELD_MODEL->getEditViewDisplayValue($FIELD_MODEL->get('fieldvalue'),$RECORD)}
	{if !isset($PICKLIST_VALUES[$FIELD_VALUE])}
		{assign var=FIELD_VALUE value=\App\Purifier::purify($FIELD_VALUE)}
	{/if}
	{assign var=PLACE_HOLDER value=($FIELD_MODEL->isEmptyPicklistOptionAllowed() && !($FIELD_MODEL->isMandatory() eq true && $FIELD_VALUE neq ''))}
	{if !$FIELD_VALUE && $FIELD_MODEL->isMandatory()}
		{assign var=FIELD_VALUE value=$USER_MODEL->get('currency_id')}
	{/if}
	<div class="w-100">
		<select name="{$FIELD_MODEL->getFieldName()}" class="select2 form-control js-currency-list" data-fieldinfo='{$FIELD_INFO|escape}' tabindex="{$FIELD_MODEL->getTabIndex()}"
			title="{\App\Language::translate($FIELD_MODEL->getFieldLabel(), $MODULE)}"
			data-validation-engine="validate[{if $FIELD_MODEL->isMandatory() eq true} required,{/if}funcCall[Vtiger_Base_Validator_Js.invokeValidation]]"
			{if !empty($PLACE_HOLDER)}
				data-select="allowClear" data-placeholder="{\App\Language::translate('LBL_SELECT_OPTION')}"
			{/if}
			{if !empty($SPECIAL_VALIDATOR)}data-validator='{\App\Purifier::encodeHtml(\App\Json::encode($SPECIAL_VALIDATOR))}' {/if}
			data-selected-value="{\App\Purifier::encodeHtml($FIELD_VALUE)}" {if $FIELD_MODEL->isEditableReadOnly()}readonly="readonly" {/if}>
			{if !empty($PLACE_HOLDER)}
				<optgroup class="p-0">
					<option value="">{\App\Language::translate('LBL_SELECT_OPTION')}</option>
				</optgroup>
			{/if}
			{foreach item=CURRENCY_LIST key=PICKLIST_VALUE from=$PICKLIST_VALUES}
				{assign var=PICKLIST_NAME value=$CURRENCY_LIST.currency_name}
				<option value="{\App\Purifier::encodeHtml($PICKLIST_VALUE)}" title="{\App\Purifier::encodeHtml($PICKLIST_NAME)}" {if trim($FIELD_VALUE) eq trim($PICKLIST_VALUE)}selected {/if}
					data-conversion-rate="{$CURRENCY_LIST.conversion|escape}"
					data-conversion-date="{$CURRENCY_LIST.date|escape}"
					data-currency-value="{$CURRENCY_LIST.value|escape}"
					data-currency-symbol="{$CURRENCY_LIST.currency_symbol|escape}"
					data-currency-id="{$PICKLIST_VALUE}">
					{\App\Purifier::encodeHtml($PICKLIST_NAME)}
				</option>
			{/foreach}
		</select>
	</div>
	<!-- /tpl-Base-Edit-Field-CurrencyList -->
{/strip}
