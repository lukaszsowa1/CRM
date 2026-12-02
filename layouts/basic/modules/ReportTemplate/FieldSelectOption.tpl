{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-ReportTemplate-FieldSelectOption -->
	<option value="" disabled selected hidden>{\App\Language::translate('LBL_SELECT', $MODULE_NAME)}</option>
	{if $AGGREGATE_FIELDS}
		{foreach from=$AGGREGATE_FIELDS key=BLOCK_LABEL item=BLOCK_FIELDS}
			<optgroup label="{$BLOCK_LABEL}">
				{foreach item=FIELD from=$BLOCK_FIELDS}
					<option
						data-field-label="{$FIELD->getAggregateLabel()}"
						data-field-name="{$FIELD->getFieldName()}"
						data-field-module="{$FIELD->getModule()}"
						data-field-type="{$FIELD->getDataType()}"
						data-field-icon="{$FIELD->getIcon()}"
						data-field-function="{$FIELD->getAggregateFunction()}"
						data-field-expression="{$FIELD->getExpressionField()}">
						{$FIELD->getAggregateLabel()}
					</option>
				{/foreach}
			</optgroup>
		{/foreach}
	{/if}
	<!-- /tpl-ReportTemplate-FieldSelectOption -->
{/strip}
