{* Custom: widget „Sprzedaż miesięczna” – suma „Razem Netto” z Zamówień, ostatnie 12 pełnych miesięcy *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Bar_Widget_Js('YetiForce_DemoChart_Widget_Js', {}, {
			getBasicOptions: function getBasicOptions() {
				const css = getComputedStyle(document.documentElement);
				const primary = css.getPropertyValue('--colorPrimary').trim() || '#01374d';
				const muted = '#5b6474';
				const soft = '#7095a7';
				const widgetData = this.getWidgetData();
				const unit = widgetData.unit || '';
				const lastIndex = ((widgetData.dataset || {}).source || []).length - 1;
				return {
					textStyle: { fontFamily: 'Inter, sans-serif' },
					grid: { left: 4, right: 8, top: 12, bottom: 4, containLabel: true },
					xAxis: {
						type: 'category',
						axisLine: { show: false },
						axisTick: { show: false },
						axisLabel: { color: muted, fontSize: 12, margin: 10 }
					},
					yAxis: {
						type: 'value',
						splitNumber: 4,
						axisLabel: { color: muted, fontSize: 12, formatter: (v) => this.formatNumber(v) },
						splitLine: { lineStyle: { color: '#e9ecf1', type: 'dashed' } }
					},
					tooltip: {
						trigger: 'axis',
						axisPointer: { type: 'shadow', shadowStyle: { color: 'rgba(1, 55, 77, 0.06)' } },
						backgroundColor: '#fff',
						borderColor: '#e4e7ec',
						borderWidth: 1,
						padding: [8, 12],
						textStyle: { color: '#1d2433', fontSize: 12 },
						extraCssText: 'border-radius: 8px; box-shadow: 0 8px 24px -6px rgba(16, 24, 40, 0.18);',
						valueFormatter: (v) => this.formatNumber(v) + ' ' + unit,
						appendToBody: true
					},
					series: [
						{
							type: 'bar',
							name: 'Sprzedaż',
							barMaxWidth: 26,
							label: { show: false },
							itemStyle: {
								borderRadius: [6, 6, 2, 2],
								color: (p) => (p.dataIndex === lastIndex ? primary : soft)
							},
							emphasis: { itemStyle: { color: primary } }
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
				<div class="c-demo-widget__subtitle text-truncate">Zamówienia, {\App\Purifier::encodeHtml($FILTER_NAME)} · Razem Netto, {$KPI['unit']}</div>
			</div>
			{include file=\App\Layout::getTemplatePath('dashboards/WidgetHeaderButtons.tpl', $MODULE_NAME)}
		</div>
		<div class="c-demo-widget__filters">
			<select class="widgetFilter select2 form-control form-control-sm" name="status" multiple="multiple"
				title="Status" aria-label="Status" data-placeholder="Wszystkie statusy">
				{foreach from=$STATUSES key=STATUS_VALUE item=STATUS_LABEL}
					<option value="{\App\Purifier::encodeHtml($STATUS_VALUE)}" {if in_array($STATUS_VALUE, $SELECTED_STATUSES)}selected{/if}>{\App\Purifier::encodeHtml($STATUS_LABEL)}</option>
				{/foreach}
			</select>
		</div>
	</div>
	<div class="dashboardWidgetContent">
		{include file=\App\Layout::getTemplatePath('dashboards/DemoChartContents.tpl', $MODULE_NAME)}
	</div>
{/strip}
