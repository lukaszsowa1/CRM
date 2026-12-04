{* Custom: widget „Drzewo przychodów” (Home_RevenueTreemap_Dashboard) – ECharts treemap z przybliżaniem.
   Klik = przybliż poziom, dwuklik w kontrahenta = otwórz kartę. *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_RevenueTreemap_Widget_Js', {}, {
			getType: function getType() {
				return 'treemap';
			},
			generateData: function generateData() {
				this.getWidgetData(true);
				return {};
			},
			getBasicOptions: function getBasicOptions() {
				const d = this.getWidgetData();
				const money = (v) => Number(v).toLocaleString('pl-PL', { maximumFractionDigits: 0 }) + ' zł';
				const esc = (text) => $('<div></div>').text(String(text)).html();
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					tooltip: {
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						padding: [8, 12],
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18);',
						appendToBody: true,
						formatter: (p) => {
							const path = (p.treePathInfo || []).slice(1).map((x) => esc(x.name)).join(' › ');
							return path + '<br><b>' + money(p.value) + '</b> · ' + ((p.value / d.total) * 100).toFixed(1).replace('.', ',') + '% sprzedaży';
						}
					},
					series: [
						{
							type: 'treemap',
							name: 'Sprzedaż',
							data: d.tree,
							top: 4,
							left: 4,
							right: 4,
							bottom: 30,
							roam: false,
							leafDepth: 2,
							nodeClick: 'zoomToNode',
							visibleMin: 300,
							breadcrumb: {
								show: true,
								bottom: 4,
								height: 20,
								itemStyle: { color: '#f2f4f7', borderColor: '#e4e7ec', textStyle: { color: '#344054' } },
								emphasis: { itemStyle: { color: '#e4e7ec' } }
							},
							label: {
								show: true,
								formatter: (p) => p.name + '\n' + money(p.value),
								fontSize: 11,
								lineHeight: 15,
								overflow: 'truncate'
							},
							upperLabel: { show: true, height: 22, color: '#ffffff', fontWeight: 600, fontSize: 11 },
							itemStyle: { borderColor: '#ffffff', borderWidth: 1, gapWidth: 1 },
							levels: [
								{ itemStyle: { borderWidth: 0, gapWidth: 4 }, upperLabel: { show: false } },
								{ itemStyle: { borderColor: '#ffffff', borderWidth: 4, gapWidth: 2 }, colorSaturation: [0.35, 0.6] },
								{ itemStyle: { borderColorSaturation: 0.65, gapWidth: 1, borderWidth: 2 }, colorSaturation: [0.3, 0.55] },
								{ itemStyle: { gapWidth: 1 }, colorSaturation: [0.3, 0.55] }
							]
						}
					]
				};
			},
			postLoadWidget: function () {
				this._super();
				this.registerTreemapEvents();
			},
			postRefreshWidget: function () {
				this._super();
				this.registerTreemapEvents();
			},
			registerTreemapEvents: function () {
				const chart = this.getChartInstance();
				if (!chart) {
					return;
				}
				chart.off('dblclick');
				chart.on('dblclick', (e) => {
					if (e.data && e.data.url) {
						window.open(e.data.url, '_blank', 'noopener');
					}
				});
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/AnalyticsHeader.tpl', $MODULE_NAME)}
{/strip}
