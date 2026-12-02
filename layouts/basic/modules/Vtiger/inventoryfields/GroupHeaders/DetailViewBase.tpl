{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Base-inventoryfields-GroupHeaders-DetailViewBase -->
	{if $FIELD->isSummaryEnabled(\Vtiger_Basic_InventoryField::SUMMARY_BY_GROUP)}{{$FIELD->getDisplayValue($FIELD->getSummaryValuesFromData($INVENTORY_ROWS, $INVENTORY_ROW.groupid), $INVENTORY_ROW)}}{/if}
	<!-- /tpl-Base-inventoryfields-GroupHeaders-DetailViewBase -->
{/strip}
