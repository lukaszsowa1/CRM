{* Custom: treść widgetu „Sprzedaż miesięczna” *}
{strip}
	<div class="c-demo-chart">
		<div class="c-demo-kpis">
			<div class="c-demo-kpi">
				<div class="c-demo-kpi__label">Suma 12 mies.</div>
				<div class="c-demo-kpi__value">{$KPI['total']}<small> {$KPI['unit']}</small></div>
			</div>
			<div class="c-demo-kpi">
				<div class="c-demo-kpi__label">Średnio / miesiąc</div>
				<div class="c-demo-kpi__value">{$KPI['average']}<small> {$KPI['unit']}</small></div>
			</div>
			<div class="c-demo-kpi">
				<div class="c-demo-kpi__label">{$KPI['lastLabel']} vs poprz. miesiąc</div>
				<div class="c-demo-kpi__value">
					<span class="c-demo-pill c-demo-pill--{if $KPI['changeUp']}success{else}danger{/if}">
						<span class="fas fa-arrow-{if $KPI['changeUp']}up{else}down{/if} mr-1"></span>{$KPI['change']}
					</span>
				</div>
			</div>
		</div>
		<input class="widgetData" type="hidden" value='{\App\Purifier::encodeHtml(\App\Json::encode($DATA))}' />
		{if $DATA['show_chart']}
			<div class="widgetChartContainer c-demo-chart__plot">
				<div class="js-chart-container h-100"></div>
			</div>
		{else}
			<span class="noDataMsg">{\App\Language::translate('LBL_NO_RECORDS_MATCHED_THIS_CRITERIA')}</span>
		{/if}
	</div>
{/strip}
