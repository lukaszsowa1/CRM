{* Custom: wspólny nagłówek widgetów analiz (kalendarz, mapa, graf, treemap): tytuł, podtytuł, przełączniki
   (FILTERS: lista [name, label, options => [wartość => etykieta], selected]) i przyciski widgetu. *}
{strip}
	{literal}<style>
		.c-an { display: flex; flex-direction: column; height: 100%; min-height: 0; }
		.c-an__summary { flex: none; font-size: .78rem; color: #5b6474; padding: 0 .5rem .25rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
		.c-an__summary b { color: #1d2433; font-weight: 600; }
		.c-an__chart { flex: 1 1 auto; min-height: 0; position: relative; padding: 0 .25rem .25rem; }
		.c-an__filters { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .4rem; }
		.c-an__filter { display: inline-flex; align-items: center; gap: .35rem; font-size: .75rem; color: #5b6474; margin: 0; }
		.c-an__filter select { height: 1.75rem; padding: 0 1.5rem 0 .5rem; font-size: .78rem; border: 1px solid #d0d5dd; border-radius: 6px; background-color: #fff; color: #1d2433; max-width: 18rem; }
		.c-an__map { position: absolute; inset: 0 .25rem .25rem; border-radius: 8px; overflow: hidden; border: 1px solid #e4e7ec; z-index: 0; }
		.c-an__legend { display: flex; flex-wrap: wrap; gap: .25rem .75rem; font-size: .72rem; color: #5b6474; padding: 0 .5rem .35rem; }
		.c-an__legend i { display: inline-block; width: .6rem; height: .6rem; border-radius: 50%; margin-right: .3rem; vertical-align: -1px; }
	</style>{/literal}
	<div class="dashboardWidgetHeader c-demo-widget__header">
		<div class="d-flex flex-row flex-nowrap no-gutters justify-content-between align-items-start">
			<div class="c-demo-min0">
				{include file=\App\Layout::getTemplatePath('dashboards/WidgetHeaderTitle.tpl', $MODULE_NAME)}
				<div class="c-demo-widget__subtitle text-truncate" title="{\App\Purifier::encodeHtml($SUBTITLE)}">{\App\Purifier::encodeHtml($SUBTITLE)}</div>
				{if !empty($FILTERS)}
					<div class="c-an__filters">
						{foreach from=$FILTERS item=FILTER}
							<label class="c-an__filter">
								{\App\Purifier::encodeHtml($FILTER['label'])}
								<select class="widgetFilter" name="{$FILTER['name']}">
									{foreach from=$FILTER['options'] key=VALUE item=LABEL}
										<option value="{\App\Purifier::encodeHtml($VALUE)}" {if (string) $VALUE === (string) $FILTER['selected']}selected{/if}>{\App\Purifier::encodeHtml($LABEL)}</option>
									{/foreach}
								</select>
							</label>
						{/foreach}
					</div>
				{/if}
			</div>
			{include file=\App\Layout::getTemplatePath('dashboards/WidgetHeaderButtons.tpl', $MODULE_NAME)}
		</div>
	</div>
	<div class="dashboardWidgetContent">
		{include file=\App\Layout::getTemplatePath('dashboards/AnalyticsContents.tpl', $MODULE_NAME)}
	</div>
{/strip}
