{* Custom: treść widgetów analiz – podsumowanie (SUMMARY, HTML z kodu), legenda (LEGEND: [label, color]),
   dane dla JS i kontener wykresu (albo mapy, gdy IS_MAP), lub pusty stan (EMPTY + EMPTY_TEXT). *}
{strip}
	{if $EMPTY}
		<div class="c-empty-state noDataMsg">
			<span class="c-empty-state__icon ti ti-chart-dots-3" aria-hidden="true"></span>
			<p class="c-empty-state__text">{\App\Purifier::encodeHtml($EMPTY_TEXT)}</p>
		</div>
	{else}
		<input class="widgetData" type="hidden" value='{\App\Purifier::encodeHtml(\App\Json::encode($DATA))}' />
		<div class="c-an">
			{if !empty($SUMMARY)}
				<div class="c-an__summary">{$SUMMARY}</div>
			{/if}
			{if !empty($LEGEND)}
				<div class="c-an__legend">
					{foreach from=$LEGEND item=ITEM}
						<span><i style="background: {\App\Purifier::encodeHtml($ITEM['color'])}"></i>{\App\Purifier::encodeHtml($ITEM['label'])}</span>
					{/foreach}
				</div>
			{/if}
			<div class="c-an__chart widgetChartContainer">
				{if !empty($IS_MAP)}
					<div class="c-an__map js-map-container"></div>
				{else}
					<div class="js-chart-container h-100"></div>
				{/if}
			</div>
		</div>
	{/if}
{/strip}
