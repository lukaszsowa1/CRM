{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Settings-KSeF-Edit-Modal -->
	<form class="form-horizontal validateForm sendByAjax" id="editForm">
		<input type="hidden" name="module" value="{$MODULE_NAME}">
		<input type="hidden" name="parent" value="Settings" />
		<input type="hidden" name="action" value="SaveAjax" />
		<input type="hidden" name="mode" value="save" />
		<input type="hidden" id="record" name="record" value="{$RECORD_MODEL->getId()}">
		<input type="hidden" id="preSaveValidation" value="1">
		<div class="modal-body">
			{foreach from=$RECORD_MODEL->getModule()->getFormFields() item=FIELD_NAME name=fields}
				{assign var=FIELD_MODEL value=$RECORD_MODEL->getField($FIELD_NAME)}
				<div class="form-group row mb-2">
					<label class="col-form-label col-md-4 u-text-small-bold text-right">
						{\App\Language::translate($FIELD_MODEL->getLabel(), $QUALIFIED_MODULE)}
						{if $FIELD_MODEL->isMandatory()}<span class="redColor">*</span>{/if}
						{if $FIELD_MODEL->get('tooltip')}
						<div class="js-popover-tooltip ml-1 d-inline my-auto u-h-fit u-cursor-pointer" data-placement="top" data-content="{\App\Language::translate($FIELD_MODEL->get('tooltip'), $QUALIFIED_MODULE)}">
							<span class="fas fa-info-circle"></span>
						</div>
						{/if}:
					</label>
					<div class="col-md-8 fieldValue">
						{include file=\App\Layout::getTemplatePath($FIELD_MODEL->getUITypeModel()->getTemplateName(), $QUALIFIED_MODULE) FIELD_MODEL=$FIELD_MODEL MODULE=$QUALIFIED_MODULE RECORD=$RECORD_MODEL}
					</div>
				</div>
			{/foreach}
		</div>
		<div class="modal-footer">
			{if !empty($BTN_SUCCESS)}
				<button class="js-modal__save btn btn-primary" type="submit" name="saveButton" data-js="click">
					<span class="{if isset($BTN_SUCCESS_ICON)}{$BTN_SUCCESS_ICON}{else}fas fa-check{/if} mr-1"></span>
					{\App\Language::translate($BTN_SUCCESS, $QUALIFIED_MODULE)}
				</button>
			{/if}
			{if !empty($BTN_DANGER)}
				<button class="btn btn-outline-primary" type="reset" data-dismiss="modal">
					<span class="fas fa-times mr-1"></span>
					{\App\Language::translate($BTN_DANGER, $QUALIFIED_MODULE)}
				</button>
			{/if}
		</div>
	</form>
	<!-- /tpl-Settings-KSeF-Edit-Modal -->
{/strip}
