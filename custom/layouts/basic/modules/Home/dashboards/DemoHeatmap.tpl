{* Custom: przykładowa mapa ciepła – aktywność zespołu (dzień tygodnia × godzina) *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_DemoHeatmap_Widget_Js', {}, {
			getType: function getType() {
				return 'heatmap';
			},
			generateData: function generateData() {
				this.getWidgetData(true);
				return {};
			},
			getBasicOptions: function getBasicOptions() {
				const d = this.getWidgetData();
				const primary = getComputedStyle(document.documentElement).getPropertyValue('--colorPrimary').trim() || '#01374d';
				const muted = '#5b6474';
				const axisLabel = { color: muted, fontSize: 11 };
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					grid: { left: 4, right: 4, top: 4, bottom: 0, containLabel: true },
					tooltip: {
						trigger: 'item',
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						padding: [8, 12],
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18);',
						appendToBody: true,
						formatter: (p) => d.days[p.value[1]] + ', ' + d.hours[p.value[0]] + '<br><b>' + p.value[2] + '</b> aktywności'
					},
					xAxis: {
						type: 'category',
						data: d.hours,
						axisLine: { show: false },
						axisTick: { show: false },
						axisLabel: Object.assign({ interval: 1 }, axisLabel)
					},
					yAxis: {
						type: 'category',
						data: d.days,
						inverse: true,
						axisLine: { show: false },
						axisTick: { show: false },
						axisLabel: axisLabel
					},
					visualMap: {
						show: false,
						min: 0,
						max: d.max,
						inRange: { color: ['#eef3f6', '#8fadbc', primary] }
					},
					series: [
						{
							name: 'Aktywność',
							type: 'heatmap',
							data: d.cells,
							itemStyle: { borderColor: '#fff', borderWidth: 2, borderRadius: 4 },
							emphasis: { itemStyle: { borderColor: '#1d2433', borderWidth: 1 } }
						}
					]
				};
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/DemoHeader.tpl', $MODULE_NAME)}
{/strip}
