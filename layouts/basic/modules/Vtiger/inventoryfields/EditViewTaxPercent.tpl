{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Base-inventoryfields-EditViewTaxPecent -->
	{assign var=VALUE value=$INVENTORY_MODEL->getEditValue($ITEM_DATA, $FIELD->getColumnName())}
	{assign var=TAX_PERCENT_NAME value=$FIELD->getTaxPercentName($ITEM_DATA, false)|escape}
	<div class="input-group input-group-sm">
		<span class="input-group-prepend">
			<span class="input-group-text js-tax-name {if !$TAX_PERCENT_NAME}d-none{/if}">
				{$TAX_PERCENT_NAME}
			</span>
		</span>
		<input name="inventory[{$ROW_NO}][{$FIELD->getColumnName()}]" value="{$VALUE|escape}" type="text"
			class="js-tax-percent form-control form-control-sm js-tax text-right" readonly="readonly" data-js="data-default-tax|value" />
		{assign var=TAXPARAM_VALUE value=$INVENTORY_MODEL->getEditValue($ITEM_DATA, 'taxparam')}
		{assign var=TAX_MODE value=$INVENTORY_MODEL->getEditValue($ITEM_DATA, 'taxmode', Vtiger_Inventory_Model::getTaxesConfig('default_mode'))}
		<input name="inventory[{$ROW_NO}][taxparam]" type="hidden" value="{\App\Purifier::encodeHtml($TAXPARAM_VALUE)}"
			class="taxParam" {if $FIELD->isReadOnly()}readonly="readonly" {/if} />
		<span class="input-group-append u-cursor-pointer changeTax {if empty($TAX_MODE)}d-none{/if}">
			<button type="button" class="btn btn-light">
				<span class="small">
					<span class="fas fa-long-arrow-alt-up"></span>
					<span class="fas fa-percent"></span>
				</span>
			</button>
		</span>
	</div>
	<!-- /tpl-Base-inventoryfields-EditViewTaxPecent -->
{/strip}
