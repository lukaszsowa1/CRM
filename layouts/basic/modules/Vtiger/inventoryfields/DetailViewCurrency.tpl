{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Base-inventoryfields-DetailViewCurrency -->
	{$FIELD->getDisplayValue($ITEM_VALUE, $INVENTORY_ROW)}
	{assign var="DEFAULT_CURRENCY" value=\App\Fields\Currency::getDefault()}
	{if !empty($INVENTORY_ROW['currencyparam']) && $INVENTORY_ROW['currency'] !== $DEFAULT_CURRENCY['id']}
        {assign var="CURRENCY_PARAM" value=$FIELD->createCurrencyParamObject($INVENTORY_ROW['currencyparam'])}
        {assign var="VAT" value=$CURRENCY_PARAM->getVatFor($INVENTORY_ROW['currency'])}
        {assign var="CIT" value=$CURRENCY_PARAM->getCitFor($INVENTORY_ROW['currency'])}
		<span class="js-popover-tooltip m-2" data-js="popover" data-trigger="hover focus" data-content="
			<div class='text-nowrap'>{\App\Language::translate('LBL_INV_CURRENCY_VAT', $MODULE_NAME)}: {$VAT->getDateUserFormat()}, {$VAT->getValueUserFormat()}</div>
		{if $FIELD->getParamConfig('cit_exchange') && $CIT}
			<div class='text-nowrap'>{\App\Language::translate('LBL_INV_CURRENCY_CIT', $MODULE_NAME)}: {$CIT->getDateUserFormat()}, {$CIT->getValueUserFormat()}</div>
		{/if}
		">
			<span class="fas fa-info-circle"></span>
		</span>
	{/if}
	<!-- /tpl-Base-inventoryfields-DetailViewCurrency -->
{/strip}
