{* Custom: widget „Kohorty klientów” (Home_CustomerCohorts_Dashboard) – mapa ciepła z procentami *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_CustomerCohorts_Widget_Js', {}, {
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
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					tooltip: {
						trigger: 'item',
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18);',
						appendToBody: true,
						formatter: (p) =>
							'Kohorta: <b>' + d.rows[p.value[1]] + '</b><br>' + (p.value[0] === 0 ? 'Miesiąc pierwszego zamówienia' : p.value[0] + ' mies. później') +
							'<br><b>' + p.value[2] + '%</b> (' + p.value[3] + ' z ' + p.value[4] + ' klientów)'
					},
					grid: { left: 8, right: 8, top: 4, bottom: 4, containLabel: true },
					xAxis: { type: 'category', data: d.columns, position: 'top', axisLine: { show: false }, axisTick: { show: false }, axisLabel: { color: muted, fontSize: 10 } },
					yAxis: { type: 'category', data: d.rows, inverse: true, axisLine: { show: false }, axisTick: { show: false }, axisLabel: { color: muted, fontSize: 10 } },
					visualMap: { show: false, min: 0, max: 100, dimension: 2, inRange: { color: ['#eef3f6', '#8fb3c6', primary] } },
					series: [
						{
							type: 'heatmap',
							data: d.cells,
							label: { show: true, formatter: (p) => p.value[2] + '%', fontSize: 10, color: '#1d2433', textBorderColor: '#ffffff', textBorderWidth: 2 },
							itemStyle: { borderColor: '#fff', borderWidth: 2, borderRadius: 3 },
							emphasis: { itemStyle: { borderColor: '#1d2433', borderWidth: 1 } }
						}
					]
				};
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/AnalyticsHeader.tpl', $MODULE_NAME)}
{/strip}
