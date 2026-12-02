{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Settings-Map-ConfigModal -->
	<div class="modal-body pb-0">
		<form class="validateForm">
			{assign var="CONFIG" value=$DRIVER->getConfig()}

			<input type="hidden" name="module" value="{$MODULE_NAME}" />
			<input type="hidden" name="parent" value="{$PARENT_MODULE}" />
			<input type="hidden" name="action" value="Config" />
			<input type="hidden" name="mode" value="saveConfiguration" />
			<input type="hidden" name="tab" value="{$TAB}" />
			<input type="hidden" name="driver" value="{$CONFIG['driver']}" />

			<div class="row no-gutters">
				<div class="col-sm-18 col-md-12">
					{foreach key=FIELD_NAME item=FIELD_MODEL from=$DRIVER_FIELDS}
						<div class="form-group form-row">
							<label class="col-form-label col-md-3 u-text-small-bold text-left text-md-right">
								{App\Language::translate($FIELD_MODEL->getFieldLabel(), $QUALIFIED_MODULE)}
                                {if $FIELD_MODEL->isMandatory()}<span class="redColor">*</span>{/if}

								{if $FIELD_MODEL->get('doc')}
									<a
										href="{$FIELD_MODEL->get('doc')}"
										target="_blank"
										title="{App\Language::translate('LBL_DOCUMENTATION', $QUALIFIED_MODULE)}">
										<span class="fas fa-info-circle paddingLeft5px"></span>
									</a>
                                {/if}
							</label>
							<div class="col-md-9 fieldValue">
								{include file=App\Layout::getTemplatePath($FIELD_MODEL->getUITypeModel()->getTemplateName(), $QUALIFIED_MODULE) FIELD_MODEL=$FIELD_MODEL MODULE=$QUALIFIED_MODULE RECORD=false}
							</div>
						</div>
                    {/foreach}
				</div>
			</div>
		</form>
	</div>
	<!-- /tpl-Settings-Map-ConfigModal -->
{/strip}
