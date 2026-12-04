{* Custom: widget „Przepływ zapytań” (Home_QuoteEnquiriesFlow_Dashboard) – diagram Sankeya (ECharts):
   jak zapytania przechodzą przez statusy; szerokość strumienia = liczba zapytań. *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Chart_Widget_Js('YetiForce_QuoteEnquiriesFlow_Widget_Js', {}, {
			getType: function getType() {
				return 'sankey';
			},
			generateData: function generateData() {
				this.getWidgetData(true);
				return {};
			},
			getBasicOptions: function getBasicOptions() {
				const d = this.getWidgetData();
				const esc = (text) => $('<div></div>').text(String(text)).html();
				const count = (n) => n + (n === 1 ? ' zapytanie' : n % 10 >= 2 && n % 10 <= 4 && (n % 100 < 10 || n % 100 >= 20) ? ' zapytania' : ' zapytań');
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
							if (p.dataType === 'edge') {
								return esc(p.data.source) + ' → ' + esc(p.data.target) + '<br><b>' + count(p.data.value) + '</b>';
							}
							return '<b>' + esc(p.name) + '</b><br>' + count(p.value);
						}
					},
					series: [
						{
							type: 'sankey',
							left: 8,
							right: 110,
							top: 12,
							bottom: 12,
							nodeWidth: 14,
							nodeGap: 14,
							draggable: false,
							layoutIterations: 64,
							emphasis: { focus: 'adjacency' },
							label: {
								color: '#1d2433',
								fontSize: 12,
								formatter: (p) => p.name + '  {count|' + p.value + '}',
								rich: { count: { color: '#5b6474', fontWeight: 600 } }
							},
							lineStyle: { color: 'gradient', opacity: 0.35, curveness: 0.5 },
							itemStyle: { borderWidth: 0, borderRadius: 3 },
							data: d.nodes,
							links: d.links
						}
					]
				};
			}
		});
	{/literal}
	</script>
	<div class="dashboardWidgetHeader c-demo-widget__header">
		<div class="d-flex flex-row flex-nowrap no-gutters justify-content-between align-items-start">
			<div class="c-demo-min0">
				{include file=\App\Layout::getTemplatePath('dashboards/WidgetHeaderTitle.tpl', $MODULE_NAME)}
				<div class="c-demo-widget__subtitle text-truncate" title="{\App\Purifier::encodeHtml($SUBTITLE)}">{\App\Purifier::encodeHtml($SUBTITLE)}</div>
			</div>
			{include file=\App\Layout::getTemplatePath('dashboards/WidgetHeaderButtons.tpl', $MODULE_NAME)}
		</div>
	</div>
	<div class="dashboardWidgetContent">
		{include file=\App\Layout::getTemplatePath('dashboards/QuoteEnquiriesChartContents.tpl', $MODULE_NAME)}
	</div>
{/strip}
