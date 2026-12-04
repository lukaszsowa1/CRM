{* Custom: widget „Cel a wykonanie” (Home_SalesTarget_Dashboard) – ECharts: wskaźnik + linie narastająco *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_SalesTarget_Widget_Js', {}, {
			getType: function getType() {
				return 'gauge';
			},
			generateData: function generateData() {
				this.getWidgetData(true);
				return {};
			},
			getBasicOptions: function getBasicOptions() {
				const d = this.getWidgetData();
				const muted = '#5b6474';
				const money = (v) => (v === null || v === undefined ? '—' : Number(v).toLocaleString('pl-PL', { maximumFractionDigits: 0 }) + ' zł');
				const color = d.forecastPercent >= 100 ? '#12a150' : d.forecastPercent >= 85 ? '#d98a0b' : '#d92d20';
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					legend: { data: ['Wykonanie', 'Prognoza (obecne tempo)', 'Ścieżka celu'], top: 0, right: 8, icon: 'roundRect', itemWidth: 14, itemHeight: 3, textStyle: { color: muted, fontSize: 11 } },
					tooltip: {
						trigger: 'axis',
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18);',
						appendToBody: true,
						formatter: (items) =>
							'Dzień ' + items[0].axisValue + items.filter((i) => i.value !== null && i.value !== undefined).map((i) => '<br>' + i.marker + i.seriesName + ': <b>' + money(i.value) + '</b>').join('')
					},
					grid: { left: '36%', right: 12, top: 28, bottom: 24, containLabel: true },
					xAxis: { type: 'category', data: d.days, axisLabel: { color: muted, fontSize: 10, interval: 4 }, axisLine: { lineStyle: { color: '#d0d5dd' } }, axisTick: { show: false } },
					yAxis: { type: 'value', axisLabel: { color: muted, fontSize: 10, formatter: (v) => (v >= 1000 ? Math.round(v / 1000) + ' tys.' : v) }, splitLine: { lineStyle: { color: '#f2f4f7' } } },
					series: [
						{
							type: 'gauge',
							center: ['17%', '58%'],
							radius: '78%',
							startAngle: 210,
							endAngle: -30,
							min: 0,
							max: 120,
							splitNumber: 6,
							progress: { show: true, width: 14, roundCap: true, itemStyle: { color: color } },
							axisLine: { roundCap: true, lineStyle: { width: 14, color: [[1, '#eef1f5']] } },
							axisTick: { show: false },
							splitLine: { show: false },
							axisLabel: { show: false },
							pointer: { show: false },
							anchor: { show: false },
							title: { offsetCenter: [0, '38%'], color: muted, fontSize: 11 },
							detail: { offsetCenter: [0, '0%'], valueAnimation: true, formatter: (v) => v.toFixed(0) + '%', color: '#1d2433', fontSize: 26, fontWeight: 700 },
							data: [{ value: Math.min(d.percent, 120), name: 'celu (prognoza ' + Math.round(d.forecastPercent) + '%)' }],
							tooltip: { show: false }
						},
						{ name: 'Wykonanie', type: 'line', data: d.actual, smooth: false, symbol: 'none', lineStyle: { width: 2.5, color: '#2e78c7' }, itemStyle: { color: '#2e78c7' }, areaStyle: { color: 'rgba(46,120,199,0.08)' } },
						{ name: 'Prognoza (obecne tempo)', type: 'line', data: d.projection, symbol: 'none', lineStyle: { width: 2, type: 'dashed', color: color }, itemStyle: { color: color } },
						{ name: 'Ścieżka celu', type: 'line', data: d.target, symbol: 'none', lineStyle: { width: 1.5, color: '#98a2b3' }, itemStyle: { color: '#98a2b3' } }
					]
				};
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/AnalyticsHeader.tpl', $MODULE_NAME)}
{/strip}
