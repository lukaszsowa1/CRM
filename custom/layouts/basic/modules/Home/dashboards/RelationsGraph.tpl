{* Custom: widget „Mapa powiązań” (Home_RelationsGraph_Dashboard) – ECharts graph (układ siłowy).
   Klik w grupę / osobę kontaktową = rozwiń lub zwiń, dwuklik w węzeł = otwórz rekord. *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_RelationsGraph_Widget_Js', {}, {
			COLORS: { account: '#01374d', group: '#667085', contact: '#12a150', enquiry: '#d98a0b', order: '#2e78c7' },
			getType: function getType() {
				return 'graph';
			},
			generateData: function generateData() {
				this.getWidgetData(true);
				this.expanded = new Set(['g:contacts']);
				return {};
			},
			/** Widoczne węzły i krawędzie wg rozwiniętych grup i osób. */
			buildSeries: function () {
				const d = this.getWidgetData();
				const expanded = this.expanded;
				const maxValue = Math.max(1, ...d.nodes.filter((n) => n.type === 'order').map((n) => n.value || 0));
				const visible = new Set();
				d.nodes.forEach((n) => {
					if (
						n.type === 'account' ||
						n.type === 'group' ||
						expanded.has('g:' + n.group) ||
						(n.type === 'order' && n.contact && expanded.has(n.contact) && expanded.has('g:contacts'))
					) {
						visible.add(n.id);
					}
				});
				const size = (n) => {
					switch (n.type) {
						case 'account':
							return 46;
						case 'group':
							return 30;
						case 'contact':
							return 18;
						case 'enquiry':
							return 14;
						default:
							return 9 + Math.sqrt((n.value || 0) / maxValue) * 15;
					}
				};
				const toggleable = (n) => n.type === 'group' || (n.type === 'contact' && d.links.some((l) => l.source === n.id));
				return {
					type: 'graph',
					layout: 'force',
					roam: true,
					draggable: true,
					force: { repulsion: 220, edgeLength: [40, 110], gravity: 0.08, friction: 0.25 },
					emphasis: { focus: 'adjacency', lineStyle: { width: 2 } },
					lineStyle: { color: '#c3cad5', width: 1, curveness: 0.08, opacity: 0.9 },
					label: { position: 'right', color: '#1d2433', fontSize: 11 },
					data: d.nodes
						.filter((n) => visible.has(n.id))
						.map((n) => ({
							id: n.id,
							name: n.name,
							symbolSize: size(n),
							itemStyle: {
								color: this.COLORS[n.type],
								borderColor: toggleable(n) && expanded.has(n.id) ? '#1d2433' : '#ffffff',
								borderWidth: toggleable(n) ? 2 : 1
							},
							label: {
								show: n.type === 'account' || n.type === 'group' || n.type === 'contact',
								fontWeight: n.type === 'account' ? 700 : 400,
								width: 160,
								overflow: 'truncate'
							},
							node: n
						})),
					links: d.links
						.filter((l) => visible.has(l.source) && visible.has(l.target))
						.map((l) => (l.viaContact ? Object.assign({}, l, { lineStyle: { color: '#12a150', type: 'dashed', opacity: 0.6 } }) : l))
				};
			},
			getBasicOptions: function getBasicOptions() {
				const esc = (text) => $('<div></div>').text(String(text)).html();
				const hints = { group: 'kliknij, aby rozwinąć / zwinąć', contact: 'kliknij, aby pokazać zamówienia · dwuklik otwiera', account: 'dwuklik otwiera kartę kontrahenta' };
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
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
							if (p.dataType !== 'node') {
								return '';
							}
							const n = p.data.node;
							return '<b>' + esc(n.name) + '</b>' + (n.info ? '<br>' + esc(n.info) : '') +
								'<br><span style="color:#5b6474">' + esc(hints[n.type] || 'dwuklik otwiera rekord') + '</span>';
						}
					},
					series: [this.buildSeries()]
				};
			},
			postLoadWidget: function () {
				this._super();
				this.registerGraphEvents();
			},
			postRefreshWidget: function () {
				this._super();
				this.registerGraphEvents();
			},
			registerGraphEvents: function () {
				const chart = this.getChartInstance();
				if (!chart) {
					return;
				}
				chart.off('click');
				chart.off('dblclick');
				chart.on('click', (e) => {
					if (e.dataType !== 'node') {
						return;
					}
					const n = e.data.node;
					if (n.type === 'group' || n.type === 'contact') {
						this.expanded.has(n.id) ? this.expanded.delete(n.id) : this.expanded.add(n.id);
						chart.setOption({ series: [this.buildSeries()] });
					}
				});
				chart.on('dblclick', (e) => {
					if (e.dataType === 'node' && e.data.node.url) {
						window.open(e.data.node.url, '_blank', 'noopener');
					}
				});
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/AnalyticsHeader.tpl', $MODULE_NAME)}
{/strip}
