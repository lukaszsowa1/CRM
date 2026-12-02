{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Settings-UserAuth-Edit-Field-Picklist -->
	{if $FIELD_MODEL->getFieldName() eq 'redirect_uri_id'}
		{assign var=VALUE value=$FIELD_MODEL->get('fieldvalue')}
		{assign var=PICKLIST_VALUES value=$FIELD_MODEL->getPicklistValues()}
		<div class="input-group fieldValue m-auto">
			<select id="{$FIELD_MODEL->getName()}" name="{$FIELD_MODEL->getName()}" tabindex="0" title="{\App\Language::translate($FIELD_MODEL->getFieldLabel(), $QUALIFIED_MODULE)}" class="select2 form-control" data-validation-engine="validate[{if $FIELD_MODEL->isMandatory() eq true} required,{/if}funcCall[Vtiger_Base_Validator_Js.invokeValidation]]" data-fieldinfo="{\App\Json::encode($FIELD_MODEL->getFieldInfo())|escape}" data-select="allowClear" data-placeholder="{\App\Language::translate('LBL_SELECT_OPTION')}">
				<optgroup class="p-0">
					<option value="" {if !$VALUE || !isset($PICKLIST_VALUES[$VALUE])} selected{/if}>{\App\Language::translate('LBL_SELECT_OPTION')}</option>
				</optgroup>
				{foreach from=$PICKLIST_VALUES key=KEY item=NAME}
					<option value="{\App\Purifier::encodeHtml($KEY)}" data-redirect="{$PROVIDER->getRedirectUri($KEY)|escape}" {if $VALUE == $KEY} selected{/if}>{\App\Purifier::encodeHtml($NAME)}</option>
				{/foreach}
			</select>
			<span class="input-group-append">
				<button class="btn btn-outline-primary clipboard js-popover-tooltip" type="button" data-placement="top" data-content="{\App\Language::translate('BTN_REDIRECT_URI_ID_COPY_TO_CLIPBOARD', $QUALIFIED_MODULE)}" data-copy-target="#{$FIELD_MODEL->getName()}" data-copy-type="redirect">
					<span class="fas fa-copy"></span>
				</button>
			</span>
		</div>
	{else}
		{include file=\App\Layout::getTemplatePath('Edit/Field/Picklist.tpl', 'Settings:Vtiger')}
	{/if}
	<!-- /tpl-Settings-UserAuth-Edit-Field-Picklist -->
{/strip}
