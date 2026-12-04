{* Custom: przykładowy wykres złożony – przychód (słupki) + marża % (linia na drugiej osi) z linią celu *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_DemoCombo_Widget_Js', {}, {
			getType: function getType() {
				return 'bar';
			},
			generateData: function generateData() {
				this.getWidgetData(true);
				return {};
			},
			getBasicOptions: function getBasicOptions() {
				const d = this.getWidgetData();
				const primary = getComputedStyle(document.documentElement).getPropertyValue('--colorPrimary').trim() || '#01374d';
				const muted = '#5b6474';
				const accent = '#b54708';
				const axisLabel = { color: muted, fontSize: 11 };
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					legend: {
						top: 0,
						left: 0,
						icon: 'roundRect',
						itemWidth: 10,
						itemHeight: 10,
						textStyle: { color: muted, fontSize: 11 }
					},
					grid: { left: 4, right: 4, top: 30, bottom: 0, containLabel: true },
					tooltip: {
						trigger: 'axis',
						axisPointer: { type: 'shadow', shadowStyle: { color: 'rgba(1, 55, 77, 0.06)' } },
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						padding: [8, 12],
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18);',
						appendToBody: true
					},
					xAxis: {
						type: 'category',
						data: d.categories,
						axisLine: { show: false },
						axisTick: { show: false },
						axisLabel: axisLabel
					},
					yAxis: [
						{
							type: 'value',
							splitNumber: 3,
							axisLabel: axisLabel,
							splitLine: { lineStyle: { color: '#e9ecf1', type: 'dashed' } }
						},
						{
							type: 'value',
							min: 0,
							max: 35,
							splitNumber: 3,
							axisLabel: Object.assign({ formatter: '{value}%' }, axisLabel),
							splitLine: { show: false }
						}
					],
					series: [
						{
							name: 'Przychód',
							type: 'bar',
							data: d.revenue,
							barMaxWidth: 14,
							itemStyle: { color: '#7095a7', borderRadius: [4, 4, 1, 1] },
							emphasis: { itemStyle: { color: '#4f7a8f' } },
							tooltip: { valueFormatter: (v) => v + ' tys. zł' }
						},
						{
							name: 'Marża',
							type: 'line',
							yAxisIndex: 1,
							data: d.margin,
							smooth: true,
							symbol: 'circle',
							symbolSize: 5,
							lineStyle: { width: 2.5, color: primary },
							itemStyle: { color: primary },
							areaStyle: { color: 'rgba(1, 55, 77, 0.08)' },
							tooltip: { valueFormatter: (v) => v.toLocaleString('pl-PL') + '%' },
							markLine: {
								silent: true,
								symbol: 'none',
								lineStyle: { color: accent, type: 'dashed', width: 1.5 },
								label: { formatter: 'cel ' + d.marginTarget + '%', color: accent, fontSize: 11, position: 'insideEndTop' },
								data: [{ yAxis: d.marginTarget }]
							}
						}
					]
				};
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/DemoHeader.tpl', $MODULE_NAME)}
{/strip}
