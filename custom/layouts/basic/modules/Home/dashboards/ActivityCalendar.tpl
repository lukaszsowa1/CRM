{* Custom: widget „Kalendarz aktywności” (Home_ActivityCalendar_Dashboard) – ECharts calendar + heatmap *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_ActivityCalendar_Widget_Js', {}, {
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
				const format = (v) => (d.isValue ? Number(v).toLocaleString('pl-PL', { maximumFractionDigits: 0 }) + ' zł' : String(v));
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					tooltip: {
						trigger: 'item',
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						padding: [8, 12],
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18);',
						appendToBody: true,
						formatter: (p) => {
							const date = new Date(p.value[0] + 'T12:00:00');
							return date.toLocaleDateString('pl-PL', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) +
								'<br><b>' + format(p.value[1]) + '</b> · ' + $('<div></div>').text(d.label).html();
						}
					},
					visualMap: {
						min: 0,
						max: d.max || 1,
						calculable: false,
						orient: 'horizontal',
						left: 'right',
						bottom: 0,
						itemWidth: 10,
						itemHeight: 120,
						text: ['więcej', 'mniej'],
						textStyle: { color: muted, fontSize: 11 },
						inRange: { color: ['#dbe7ee', '#8fb3c6', '#3f7896', primary] }
					},
					calendar: {
						range: d.range,
						left: 36,
						right: 12,
						top: 22,
						bottom: 34,
						cellSize: ['auto', 'auto'],
						splitLine: { show: true, lineStyle: { color: '#ffffff', width: 3 } },
						itemStyle: { color: '#f2f4f7', borderColor: '#ffffff', borderWidth: 2 },
						yearLabel: { show: false },
						dayLabel: { firstDay: 1, nameMap: ['Nd', 'Pn', 'Wt', 'Śr', 'Cz', 'Pt', 'So'], color: muted, fontSize: 10 },
						monthLabel: { nameMap: ['sty', 'lut', 'mar', 'kwi', 'maj', 'cze', 'lip', 'sie', 'wrz', 'paź', 'lis', 'gru'], color: muted, fontSize: 11 }
					},
					series: [
						{
							type: 'heatmap',
							coordinateSystem: 'calendar',
							data: d.days,
							itemStyle: { borderRadius: 2 },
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
