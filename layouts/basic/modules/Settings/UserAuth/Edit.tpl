{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Settings-UserAuth-Edit -->
	<div class="modal-body js-modal-body" data-js="container">
		<form class="validateForm">
			<input type="hidden" name="module" value="{$RECORD_MODEL->getModule()->getName()}" />
			<input type="hidden" name="parent" value="{$PARENT_MODULE}" />
			<input type="hidden" name="providertype" value="{$PROVIDER->getName()}" />
			<input type="hidden" id="record" name="record" value="{$RECORD_MODEL->getId()}">
			{if $PROVIDER->getAdditionalInfo()}
				<div class="alert alert-info" role="alert">
					<p class="my-0">
						<span class="fas fa-exclamation-circle"></span>&nbsp;&nbsp;
						{$PROVIDER->getAdditionalInfo()}
					</p>
				</div>
			{/if}
			{foreach from=$RECORD_MODEL->getEditFields() item=FIELD_MODEL key=FIELD_NAME name=fields}
				<div class="form-group form-row">
					<label class="col-form-label col-md-4 u-text-small-bold text-left text-md-right">
						{\App\Language::translate($FIELD_MODEL->getFieldLabel(), $QUALIFIED_MODULE)}
						{if $FIELD_MODEL->isMandatory()}<span class="redColor">*</span>{/if}
						{if $FIELD_MODEL->get('tooltip')}
							<div class="js-popover-tooltip ml-1 d-inline my-auto u-h-fit u-cursor-pointer" data-placement="top"
								data-content="{\App\Language::translate($FIELD_MODEL->get('tooltip'), $QUALIFIED_MODULE)}">
								<span class="fas fa-info-circle"></span>
							</div>
						{/if}
					</label>
					<div class="col-md-8 fieldValue">
						{include file=\App\Layout::getTemplatePath($FIELD_MODEL->getUITypeModel()->getTemplateName(), $QUALIFIED_MODULE) FIELD_MODEL=$FIELD_MODEL MODULE=$QUALIFIED_MODULE RECORD=false}
					</div>
				</div>
				{if $FIELD_MODEL->get('separator')}
					<hr>
				{/if}
			{/foreach}
		</form>
	</div>
	<!-- /tpl-Settings-UserAuth-Edit -->
{/strip}
