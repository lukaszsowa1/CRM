{* Custom: treść wykresów zapytań (Gantt, przepływ) – dane dla JS + kontener wykresu albo pusty stan *}
{strip}
	{if $EMPTY}
		<div class="c-empty-state noDataMsg">
			<span class="c-empty-state__icon ti ti-chart-dots-3" aria-hidden="true"></span>
			<p class="c-empty-state__text">Brak zapytań ofertowych do pokazania</p>
		</div>
	{else}
		<input class="widgetData" type="hidden" value='{\App\Purifier::encodeHtml(\App\Json::encode($DATA))}' />
		<div class="widgetChartContainer c-demo-plot h-100">
			<div class="js-chart-container h-100"></div>
		</div>
	{/if}
{/strip}
