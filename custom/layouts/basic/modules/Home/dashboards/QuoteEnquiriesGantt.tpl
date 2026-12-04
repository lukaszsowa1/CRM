{* Custom: widget „Gantt zapytań” (Home_QuoteEnquiriesGantt_Dashboard) – ECharts, seria „custom”:
   wiersz = zapytanie, odcinek = status w czasie, znacznik = zamknięcie, przerywana linia = dziś. *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_QuoteEnquiriesGantt_Widget_Js', {}, {
			getType: function getType() {
				return 'custom';
			},
			generateData: function generateData() {
				this.getWidgetData(true);
				return {};
			},
			formatDate: function (ms) {
				return new Date(ms).toLocaleString('pl-PL', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
			},
			formatDuration: function (ms) {
				const hours = ms / 36e5;
				if (hours < 24) {
					return Math.max(1, Math.round(hours)) + ' h';
				}
				const days = Math.round(hours / 24);
				return days + (days === 1 ? ' dzień' : ' dni');
			},
			getBasicOptions: function getBasicOptions() {
				const d = this.getWidgetData();
				const muted = '#5b6474';
				const visibleRows = 14;
				const renderBar = (params, api) => {
					const row = api.value(0);
					const start = api.coord([api.value(1), row]);
					const end = api.coord([api.value(2), row]);
					const height = api.size([0, 1])[1] * 0.56;
					const rect = echarts.graphic.clipRectByRect(
						{ x: start[0], y: start[1] - height / 2, width: Math.max(end[0] - start[0], 3), height: height },
						{ x: params.coordSys.x, y: params.coordSys.y, width: params.coordSys.width, height: params.coordSys.height }
					);
					return rect && { type: 'rect', transition: ['shape'], shape: Object.assign(rect, { r: 3 }), style: api.style() };
				};
				const series = d.statuses.map((status) => ({
					name: status.label,
					type: 'custom',
					renderItem: renderBar,
					itemStyle: { color: status.color, opacity: 0.9 },
					emphasis: { itemStyle: { opacity: 1, borderColor: '#1d2433', borderWidth: 1 } },
					encode: { x: [1, 2], y: 0 },
					data: status.segments
				}));
				series.push({
					name: 'Zamknięcie',
					type: 'scatter',
					symbol: 'diamond',
					symbolSize: 11,
					itemStyle: { borderColor: '#fff', borderWidth: 1 },
					z: 5,
					data: d.closed
				});
				series[0].markLine = {
					silent: true,
					symbol: 'none',
					label: { formatter: 'dziś', color: muted, fontSize: 10 },
					lineStyle: { color: '#1d2433', type: 'dashed', width: 1, opacity: 0.6 },
					data: [{ xAxis: d.now }]
				};
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					color: d.statuses.map((s) => s.color).concat(['#475467']),
					legend: { top: 0, left: 0, icon: 'roundRect', itemWidth: 12, itemHeight: 8, textStyle: { color: muted, fontSize: 11 } },
					grid: { left: 8, right: d.rows.length > visibleRows ? 34 : 16, top: 30, bottom: 44, containLabel: true },
					tooltip: {
						trigger: 'item',
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						padding: [8, 12],
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18); max-width: 320px; white-space: normal;',
						appendToBody: true,
						formatter: (p) => {
							const esc = (text) => $('<div></div>').text(String(text)).html();
							if (p.seriesType === 'scatter') {
								const row = d.rows[p.value[1]];
								return '<b>' + esc(row.number) + '</b> ' + esc(row.subject) + '<br>' + esc(d.closedLabels[p.data.status] || '') + ': ' + this.formatDate(p.value[0]);
							}
							const row = d.rows[p.value[0]];
							return '<b>' + esc(row.number) + '</b> ' + esc(row.subject) +
								'<br><span style="display:inline-block;width:8px;height:8px;border-radius:2px;margin-right:6px;background:' + p.color + '"></span>' +
								esc(p.seriesName) + ' · <b>' + this.formatDuration(p.value[2] - p.value[1]) + '</b>' +
								'<br><span style="color:' + muted + '">' + this.formatDate(p.value[1]) + ' – ' + this.formatDate(p.value[2]) + '</span>' +
								(row.owner ? '<br><span style="color:' + muted + '">' + esc(row.owner) + '</span>' : '');
						}
					},
					xAxis: {
						type: 'time',
						min: d.min,
						max: d.now + 2 * 864e5,
						axisLine: { lineStyle: { color: '#d0d5dd' } },
						axisLabel: { color: muted, fontSize: 11 },
						splitLine: { show: true, lineStyle: { color: '#f2f4f7' } }
					},
					yAxis: {
						type: 'category',
						inverse: true,
						data: d.rows.map((r) => r.label),
						axisTick: { show: false },
						axisLine: { lineStyle: { color: '#d0d5dd' } },
						axisLabel: { color: '#344054', fontSize: 11, width: 190, overflow: 'truncate' }
					},
					dataZoom: [
						{ type: 'slider', xAxisIndex: 0, height: 16, bottom: 6, filterMode: 'weakFilter', borderColor: '#e4e7ec', labelFormatter: '' },
						{ type: 'inside', xAxisIndex: 0, filterMode: 'weakFilter', zoomOnMouseWheel: 'ctrl', moveOnMouseWheel: false, moveOnMouseMove: true },
						{
							type: 'slider',
							yAxisIndex: 0,
							show: d.rows.length > visibleRows,
							width: 12,
							right: 6,
							startValue: 0,
							endValue: visibleRows - 1,
							zoomLock: true,
							filterMode: 'weakFilter',
							showDetail: false,
							borderColor: '#e4e7ec'
						}
					],
					series: series
				};
			}
		});
	{/literal}
	</script>
	<div class="dashboardWidgetHeader c-demo-widget__header">
		<div class="d-flex flex-row flex-nowrap no-gutters justify-content-between align-items-start">
			<div class="c-demo-min0">
				{include file=\App\Layout::getTemplatePath('dashboards/WidgetHeaderTitle.tpl', $MODULE_NAME)}
				<div class="c-demo-widget__subtitle text-truncate">{\App\Purifier::encodeHtml($SUBTITLE)}</div>
			</div>
			{include file=\App\Layout::getTemplatePath('dashboards/WidgetHeaderButtons.tpl', $MODULE_NAME)}
		</div>
	</div>
	<div class="dashboardWidgetContent">
		{include file=\App\Layout::getTemplatePath('dashboards/QuoteEnquiriesChartContents.tpl', $MODULE_NAME)}
	</div>
{/strip}
