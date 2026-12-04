{* Custom: widget „Analiza ABC (Pareto)” (Home_CustomersPareto_Dashboard) – słupki + linia skumulowana *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_CustomersPareto_Widget_Js', {}, {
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
				const esc = (text) => $('<div></div>').text(String(text)).html();
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					tooltip: {
						trigger: 'axis',
						axisPointer: { type: 'shadow' },
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18);',
						appendToBody: true,
						formatter: (items) => {
							const it = d.items[items[0].dataIndex];
							return '<b>' + esc(it.name) + '</b> · klasa ' + it.class + '<br>Sprzedaż: <b>' + money(it.value) + '</b><br>Udział skumulowany: ' + String(it.cumulative).replace('.', ',') + '%';
						}
					},
					grid: { left: 8, right: 8, top: 14, bottom: 8, containLabel: true },
					xAxis: { type: 'category', data: d.items.map((i) => i.name), axisLabel: { show: false }, axisTick: { show: false }, axisLine: { lineStyle: { color: '#d0d5dd' } } },
					yAxis: [
						{ type: 'value', axisLabel: { color: muted, fontSize: 10, formatter: (v) => (v >= 1000 ? Math.round(v / 1000) + ' tys.' : v) }, splitLine: { lineStyle: { color: '#f2f4f7' } } },
						{ type: 'value', min: 0, max: 100, axisLabel: { color: muted, fontSize: 10, formatter: '{value}%' }, splitLine: { show: false } }
					],
					series: [
						{
							name: 'Sprzedaż',
							type: 'bar',
							data: d.items.map((i) => ({ value: i.value, itemStyle: { color: i.color }, link: i.link })),
							barCategoryGap: '20%',
							itemStyle: { borderRadius: [3, 3, 0, 0] }
						},
						{
							name: 'Udział skumulowany',
							type: 'line',
							yAxisIndex: 1,
							data: d.items.map((i) => i.cumulative),
							symbol: 'none',
							smooth: true,
							lineStyle: { color: '#d98a0b', width: 2 },
							itemStyle: { color: '#d98a0b' },
							markLine: {
								silent: true,
								symbol: 'none',
								lineStyle: { color: '#98a2b3', type: 'dashed' },
								label: { formatter: '{c}%', color: muted, fontSize: 10 },
								data: [{ yAxis: 80 }, { yAxis: 95 }]
							}
						}
					]
				};
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/AnalyticsHeader.tpl', $MODULE_NAME)}
{/strip}
