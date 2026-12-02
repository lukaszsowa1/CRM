{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Users-EditMailbox -->
	<input type="hidden" name="module" value="{$MODULE_NAME}" />
	<input type="hidden" name="parent" value="{$PARENT_MODULE}" />
	<input type="hidden" name="action" value="Mailbox" />
	{if !empty($RECORD_ID)}
		<input type="hidden" name="record" id="recordId" value="{$RECORD_ID}" />
	{/if}
	{assign var=QUALIFIED_MODULE_NAME value=$MODULE_NAME}

	{foreach from=$MAILBOX_MODEL->getStructure() item=BLOCK_FIELDS key=BLOCK name=structre}
		<div class="js-toggle-panel c-panel c-panel--edit" data-js="click" data-dynamic="true">
			<div class="blockHeader c-panel__header">
				<span class="u-cursor-pointer js-block-toggle fas fa-angle-right m-2"
					data-js="click" data-mode="hide"
					data-id={$BLOCK}></span>
				<span class="u-cursor-pointer js-block-toggle fas fa-angle-down m-2 d-none"
					data-js="click" data-mode="show"
					data-id={$BLOCK}></span>
				<h5>
					{\App\Language::translate($BLOCK, $QUALIFIED_MODULE)}
				</h5>
			</div>
			<div class="c-panel__body c-panel__body--edit p-2 blockContent">
				<div class="row">
					{assign var=COUNTER value=0}
					{foreach key=FIELD_NAME item=FIELD_MODEL from=$BLOCK_FIELDS name=blockfields}
						{if $COUNTER eq 2}
						</div>
						<div class="row">
							{assign var=COUNTER value=1}
						{else}
							{assign var=COUNTER value=$COUNTER+1}
						{/if}
						<div class="{if $FIELD_MODEL->getUIType() eq "300"} col-md-12 m-auto {else} col-sm-6 {/if} fieldRow row form-group align-items-center my-1 js-field-block-column {if $FIELD_MODEL->get('hideField')} d-none {/if}" data-field="{$FIELD_MODEL->getFieldName()}" data-js="container">
							{assign var=HELPINFO_LABEL value=$FIELD_MODEL->get('tooltip')}
							<label class="flCT_{$MODULE_NAME}_{$FIELD_MODEL->getFieldName()} my-0 col-lg-12 col-xl-3 text-lg-left text-xl-right fieldLabel u-text-small-bold">
								{if $FIELD_MODEL->isMandatory() eq true}
									<span class="redColor">*</span>
								{/if}
								{if $HELPINFO_LABEL}
									<a href="#" class="js-help-info float-right u-cursor-pointer" title="" data-placement="top" data-content="{\App\Language::translate($HELPINFO_LABEL, $FIELD_MODEL->getModuleName())}"
										data-original-title="{\App\Language::translate($FIELD_MODEL->getFieldLabel(), $QUALIFIED_MODULE_NAME)}">
										<span class="fas fa-info-circle"></span>
									</a>
								{/if}
								{\App\Language::translate($FIELD_MODEL->getFieldLabel(), $QUALIFIED_MODULE_NAME)}
							</label>
							<div class="{$WIDTHTYPE} {$WIDTHTYPE_GROUP} w-100 fieldValue {if $FIELD_MODEL->getUIType() neq "300"} col-lg-12 col-xl-9 {/if}" {if $FIELD_MODEL->getUIType() eq '20'} colspan="3" {assign var=COUNTER value=$COUNTER+1}{elseif $FIELD_MODEL->getUIType() eq '300'} colspan="4" {assign var=COUNTER value=$COUNTER+1} {/if}>
								{if $FIELD_MODEL->getUIType() eq "300"}
									<label class="u-text-small-bold">{if $FIELD_MODEL->isMandatory() eq true}<span class="redColor">*</span>{/if}
										{\App\Language::translate($FIELD_MODEL->getFieldLabel(), $MODULE_NAME)}
									</label>
								{/if}
								{include file=\App\Layout::getTemplatePath($FIELD_MODEL->getUITypeModel()->getTemplateName(), $FIELD_MODEL->getModuleName()) BLOCK_FIELDS=$BLOCK_FIELDS MODULE_NAME=$FIELD_MODEL->getModuleName() MODULE=$FIELD_MODEL->getModuleName()}
							</div>
						</div>
					{/foreach}
				</div>
			</div>
		</div>
	{/foreach}
	<div class="c-form__action-panel">
		<div class="float-left">
			<button class="btn btn-primary js-mailbox-run" type="button">
				<span class="mdi mdi-email-fast-outline mr-2"></span>
				{\App\Language::translate('LBL_RUN_TEST', $QUALIFIED_MODULE)}
			</button>
		</div>
		<button class="btn btn-primary js-mailbox-save" type="submit">
			<span class="fas fa-check mr-2"></span>
			{\App\Language::translate('LBL_SAVE', $QUALIFIED_MODULE)}
		</button>

	</div>
	<!-- /tpl-Users-EditMailbox -->
{/strip}
