{* Custom: widget „Produkty kupowane razem” (Home_ProductPairs_Dashboard) – ECharts graph, układ kołowy *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_ProductPairs_Widget_Js', {}, {
			getType: function getType() {
				return 'graph';
			},
			generateData: function generateData() {
				this.getWidgetData(true);
				return {};
			},
			getBasicOptions: function getBasicOptions() {
				const d = this.getWidgetData();
				const esc = (text) => $('<div></div>').text(String(text)).html();
				const maxNode = Math.max(1, ...d.nodes.map((n) => n.value));
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					tooltip: {
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						padding: [8, 12],
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18); max-width: 340px; white-space: normal;',
						appendToBody: true,
						formatter: (p) =>
							p.dataType === 'edge'
								? '<b>' + p.data.value + '</b> wspólnych zamówień<br>' + esc(p.data.text) + '<br>' + esc(p.data.text2)
								: '<b>' + esc(p.name) + '</b><br>w ' + p.value + ' zamówieniach'
					},
					series: [
						{
							type: 'graph',
							layout: 'circular',
							circular: { rotateLabel: false },
							top: 30,
							bottom: 30,
							left: 90,
							right: 90,
							roam: false,
							emphasis: { focus: 'adjacency', lineStyle: { opacity: 0.9 } },
							label: { show: true, position: 'right', color: '#1d2433', fontSize: 11, width: 150, overflow: 'truncate' },
							labelLayout: { hideOverlap: true },
							lineStyle: { color: 'source', curveness: 0.3, opacity: 0.45 },
							data: d.nodes.map((n) => Object.assign({}, n, { symbolSize: 14 + Math.sqrt(n.value / maxNode) * 26 })),
							links: d.links.map((l) => Object.assign({}, l, { lineStyle: { width: 1 + (l.value / d.maxLink) * 9 } }))
						}
					]
				};
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/AnalyticsHeader.tpl', $MODULE_NAME)}
{/strip}
