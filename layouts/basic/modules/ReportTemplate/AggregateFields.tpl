{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<div class="row">
		<div class="col-md-12">
			<select class="select2 form-control js-select-aggregate-column" data-placeholder="{\App\Language::translate('LBL_SELECT_AGGREGATE_COLUMNS',$MODULE_NAME)}">
				<option value="" disabled selected hidden>{\App\Language::translate('LBL_SELECT', $MODULE_NAME)}</option>
				{foreach from=$FIELDS key=BLOCK_LABEL item=BLOCK_FIELDS}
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
			</select>
			<div class="js-selected-aggregate-columns-container mt-2 c-modernBlockListElement__wrapper">
			</div>
		</div>
	</div>
{/strip}
