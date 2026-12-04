{* Custom: treść przykładowych wykresów – dane dla JS + kontener wykresu na całą wysokość *}
{strip}
	<input class="widgetData" type="hidden" value='{\App\Purifier::encodeHtml(\App\Json::encode($DATA))}' />
	<div class="widgetChartContainer c-demo-plot">
		<div class="js-chart-container h-100"></div>
	</div>
{/strip}
