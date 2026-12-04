{* Custom: widget „Segmentacja klientów (RFM)” (Home_CustomersRfm_Dashboard) – wykres punktowy, kolor = segment *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_CustomersRfm_Widget_Js', {}, {
			getType: function getType() {
				return 'scatter';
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
				const max = Math.max(1, d.maxM);
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					color: d.series.map((s) => s.color),
					legend: { top: 0, left: 0, icon: 'circle', itemWidth: 8, itemHeight: 8, itemGap: 8, textStyle: { color: muted, fontSize: 10 } },
					tooltip: {
						trigger: 'item',
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18);',
						appendToBody: true,
						formatter: (p) => {
							const s = d.series[p.seriesIndex];
							return '<b>' + esc(p.name) + '</b><br>' + p.marker + esc(s.segment) + ' <span style="color:' + muted + '">– ' + esc(s.description) + '</span>' +
								'<br>Ostatnie zamówienie: ' + p.value[0] + ' dni temu<br>Zamówienia (12 mies.): ' + p.value[1] + '<br>Sprzedaż (12 mies.): <b>' + money(p.value[2]) + '</b>';
						}
					},
					grid: { left: 8, right: 16, top: 44, bottom: 22, containLabel: true },
					xAxis: { type: 'value', name: 'dni od ostatniego zamówienia', nameLocation: 'middle', nameGap: 22, nameTextStyle: { color: muted, fontSize: 10 }, axisLabel: { color: muted, fontSize: 10 }, splitLine: { lineStyle: { color: '#f2f4f7' } } },
					yAxis: { type: 'value', name: 'zamówienia', nameTextStyle: { color: muted, fontSize: 10 }, axisLabel: { color: muted, fontSize: 10 }, splitLine: { lineStyle: { color: '#f2f4f7' } } },
					series: d.series.map((s) => ({
						name: s.name,
						type: 'scatter',
						data: s.data,
						symbolSize: (v) => 8 + Math.sqrt(v[2] / max) * 26,
						itemStyle: { color: s.color, opacity: 0.8, borderColor: '#fff', borderWidth: 1 },
						emphasis: { focus: 'series' }
					}))
				};
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/AnalyticsHeader.tpl', $MODULE_NAME)}
{/strip}
