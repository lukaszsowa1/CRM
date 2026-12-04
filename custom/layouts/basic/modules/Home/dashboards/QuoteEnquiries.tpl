{* Custom: widget „Zapytania ofertowe” – nagłówek + treść *}
{strip}
	<div class="dashboardWidgetHeader c-demo-widget__header">
		<div class="d-flex flex-row flex-nowrap no-gutters justify-content-between align-items-start">
			<div class="c-demo-min0">
				{include file=\App\Layout::getTemplatePath('dashboards/WidgetHeaderTitle.tpl', $MODULE_NAME)}
				<div class="c-demo-widget__subtitle text-truncate">
					{if $TOTAL}Do obsłużenia: {$TOTAL}{else}Wszystko obsłużone{/if}
				</div>
			</div>
			{include file=\App\Layout::getTemplatePath('dashboards/WidgetHeaderButtons.tpl', $MODULE_NAME)}
		</div>
	</div>
	<div class="dashboardWidgetContent">
		{include file=\App\Layout::getTemplatePath('dashboards/QuoteEnquiriesContents.tpl', $MODULE_NAME)}
	</div>
{/strip}
