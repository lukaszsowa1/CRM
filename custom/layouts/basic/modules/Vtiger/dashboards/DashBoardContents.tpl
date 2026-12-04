{*<!--
/************************************************************************************
* The contents of this file are subject to the vtiger CRM Public License Version 1.1
* ("License"); You may not use this file except in compliance with the License
* The Original Code is:  vtiger CRM Open Source
* The Initial Developer of the Original Code is vtiger.
* Portions created by vtiger are Copyright (C) vtiger.
* All Rights Reserved.
* Contributor(s): YetiForce S.A.
************************************************************************************/
-->*}
{* Custom: kopia layouts/basic/modules/Vtiger/dashboards/DashBoardContents.tpl (YetiForce 7.1.2) z prostym układem widgetów. *}
{strip}
	<div class="tpl-DashBoardContents d-flex flex-row">
		<div class="grid-stack">
			{assign var=COLUMNS value=3}
			{assign var=ROW value=0}
			{assign var=COLCOUNT value=0}
			{assign var=ROW_HEIGHT value=0}
			{assign var=SPECIAL_WIDTGETS value=Vtiger_DashBoard_Model::getWidgetSpecial()}
			{foreach from=$WIDGETS item=WIDGET name=count}
				{if $WIDGET->get('active') eq 0}
					{continue}
				{/if}
				{assign var=WIDGETDOMID value=$WIDGET->get('linkid')}
				{if in_array($WIDGET->getName(), $SPECIAL_WIDTGETS)}
					{assign var=WIDGETDOMID value=$WIDGET->get('linkid')|cat:'-':$WIDGET->get('widgetid')}
				{/if}
				{* Custom: układ „po kolei” – widgety ustawiane od lewej według szerokości,
				   nowy wiersz gdy brakuje miejsca w 12 kolumnach. Zapisane pozycje są ignorowane
				   (dashboard zablokowany). *}
				{assign var=W_WIDTH value=$WIDGET->getWidth()}
				{assign var=W_HEIGHT value=$WIDGET->getHeight()}
				{if $COLCOUNT + $W_WIDTH > 12}
					{assign var=ROW value=$ROW + $ROW_HEIGHT}
					{assign var=COLCOUNT value=0}
					{assign var=ROW_HEIGHT value=0}
				{/if}
				<div class="grid-stack-item js-css-element-queries"
					gs-y="{$ROW}" gs-x="{$COLCOUNT}"
					gs-w="{$W_WIDTH}" gs-h="{$W_HEIGHT}"
					data-js="css-element-queries">
					<div id="{$WIDGETDOMID}" {if $smarty.foreach.count.index % $COLUMNS == 0 and $smarty.foreach.count.index != 0} {/if}
						class="grid-stack-item-content dashboardWidget dashboardWidget_{$smarty.foreach.count.index}"
						data-url="{$WIDGET->getUrl()|escape}"
						data-mode="open" data-name="{\App\Purifier::encodeHtml($WIDGET->getName())}" data-cache="{$WIDGET->get('cache')|escape}"
						data-loader="widgetLoader">
					</div>
				</div>
				{assign var=COLCOUNT value=$COLCOUNT + $W_WIDTH}
				{if $W_HEIGHT > $ROW_HEIGHT}{assign var=ROW_HEIGHT value=$W_HEIGHT}{/if}
			{/foreach}
			<div class="alert alert-info {if count($WIDGETS) > 0} d-none {/if} js-dashboards-alert" role="alert" data-js=”container”>
				<span class="ti ti-info-square-rounded"></span>&nbsp;&nbsp;
				{\App\Language::translate('LBL_EMPTY_DASHBOARD','Dashboard')}
			</div>
			<input type="hidden" id="row" value="{$ROW}" />
			<input type="hidden" id="col" value="{$COLCOUNT}" />
		</div>
		<div class="o-tablet-scroll__container mx-1 d-none" data-js="class: d-none">
			<div class="o-tablet-scroll__content js-tablet-scroll position-fixed u-hide-underneath border" data-js="scroll | parent">
				<div class="o-tablet-scroll__icons d-flex flex-column u-hide-underneath px-1">
					<span class="fas fa-arrow-up"></span>
					<span class="far fa-hand-pointer my-2"></span>
					<span class="fas fa-arrow-down"></span>
				</div>
			</div>
		</div>
	</div>
	</div> {*dashboardViewContainer closing tag*}
{/strip}
