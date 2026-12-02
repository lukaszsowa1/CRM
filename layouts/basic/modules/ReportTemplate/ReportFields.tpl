{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<div class="row">
		<div class="col-md-12">
			<select class="select2 form-control js-select-report-column" data-placeholder="{\App\Language::translate('LBL_ADD_COLUMN',$MODULE_NAME)}">
				<option value="" disabled selected hidden>{\App\Language::translate('LBL_SELECT', $MODULE_NAME)}</option>
				{foreach from=$FIELDS key=BLOCK_LABEL item=BLOCK_FIELDS}
					<optgroup label="{$BLOCK_LABEL}">
						{foreach item=FIELD from=$BLOCK_FIELDS}
							<option
								data-field-label="{$FIELD->getLabel()}"
								data-field-name="{$FIELD->getFieldName()}"
								data-field-module="{$FIELD->getModule()}"
								data-field-type="{$FIELD->getDataType()}"
								data-field-icon="{$FIELD->getIcon()}"
								data-field-expression="{$FIELD->getExpressionField()}">
								{$FIELD->getLabel()}
							</option>
						{/foreach}
					</optgroup>
				{/foreach}
			</select>
			<div class="js-selected-report-columns-container mt-2">
			</div>
		</div>
	</div>
{/strip}
