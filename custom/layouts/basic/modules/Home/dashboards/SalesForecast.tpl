{* Custom: widget „Prognoza sprzedaży” (Home_SalesForecast_Dashboard) – słupki (historia), linia prognozy z pasmem *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_SalesForecast_Widget_Js', {}, {
			getType: function getType() {
				return 'bar';
			},
			generateData: function generateData() {
				this.getWidgetData(true);
				return {};
			},
			getBasicOptions: function getBasicOptions() {
				const d = this.getWidgetData();
				const muted = '#5b6474';
				const money = (v) => Number(v).toLocaleString('pl-PL', { maximumFractionDigits: 0 }) + ' zł';
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					legend: { data: ['Sprzedaż', 'Bieżący miesiąc (do dziś)', 'Prognoza', 'Pasmo ~80%'], top: 0, left: 0, icon: 'roundRect', itemWidth: 12, itemHeight: 8, textStyle: { color: muted, fontSize: 11 } },
					tooltip: {
						trigger: 'axis',
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18);',
						appendToBody: true,
						formatter: (items) => {
							const i = items[0].dataIndex;
							let html = '<b>' + items[0].axisValue + '</b>';
							if (d.actual[i] !== null) html += '<br>Sprzedaż: <b>' + money(d.actual[i]) + '</b>';
							if (d.partial[i] !== null) html += '<br>Do dziś: <b>' + money(d.partial[i]) + '</b>';
							if (d.forecast[i] !== null && d.actual[i] === null) {
								html += '<br>Prognoza: <b>' + money(d.forecast[i]) + '</b><br><span style="color:' + muted + '">' + money(d.lower[i]) + ' – ' + money(d.lower[i] + d.band[i]) + '</span>';
							}
							return html;
						}
					},
					grid: { left: 8, right: 12, top: 30, bottom: 8, containLabel: true },
					xAxis: { type: 'category', data: d.labels, axisLabel: { color: muted, fontSize: 11 }, axisLine: { lineStyle: { color: '#d0d5dd' } }, axisTick: { show: false } },
					yAxis: { type: 'value', axisLabel: { color: muted, fontSize: 10, formatter: (v) => (v >= 1000 ? Math.round(v / 1000) + ' tys.' : v) }, splitLine: { lineStyle: { color: '#f2f4f7' } } },
					series: [
						{ name: 'Sprzedaż', type: 'bar', data: d.actual, barMaxWidth: 34, itemStyle: { color: '#2e78c7', borderRadius: [4, 4, 0, 0] } },
						{ name: 'Bieżący miesiąc (do dziś)', type: 'bar', data: d.partial, barMaxWidth: 34, barGap: '-100%', itemStyle: { color: '#a9c8e8', borderRadius: [4, 4, 0, 0] } },
						{ name: 'pasmo-dol', type: 'line', data: d.lower, stack: 'band', symbol: 'none', lineStyle: { opacity: 0 }, tooltip: { show: false } },
						{ name: 'Pasmo ~80%', type: 'line', data: d.band, stack: 'band', symbol: 'none', lineStyle: { opacity: 0 }, itemStyle: { color: '#f5c98a' }, areaStyle: { color: 'rgba(217,138,11,0.16)' } },
						{ name: 'Prognoza', type: 'line', data: d.forecast, symbol: 'circle', symbolSize: 6, lineStyle: { width: 2, type: 'dashed', color: '#d98a0b' }, itemStyle: { color: '#d98a0b' } }
					]
				};
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/AnalyticsHeader.tpl', $MODULE_NAME)}
{/strip}
