{* Custom: wspólny nagłówek widgetów analiz: tytuł, podtytuł, przełączniki
   (FILTERS: lista [name, label, options => [wartość => etykieta], selected]) i przyciski widgetu.
   Treść: CONTENTS_TPL (domyślnie dashboards/AnalyticsContents.tpl – wykres/mapa). *}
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
		.c-list { list-style: none; margin: 0; padding: 0 .5rem .5rem; }
		.c-list__section { display: flex; justify-content: space-between; font-size: .7rem; text-transform: uppercase; letter-spacing: .04em; color: #5b6474; font-weight: 600; padding: .65rem .25rem .3rem; }
		.c-list__item { display: flex; align-items: center; gap: .6rem; padding: .45rem .25rem; border-bottom: 1px solid #f2f4f7; }
		.c-list__item:last-child { border-bottom: 0; }
		.c-list__icon { flex: none; width: 1.9rem; height: 1.9rem; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: #f2f4f7; color: #475467; font-size: 1rem; }
		.c-list__icon--danger { background: #fdecea; color: #b42318; }
		.c-list__icon--info { background: #e8f1fb; color: #1d5fa8; }
		.c-list__main { min-width: 0; flex: 1 1 auto; }
		.c-list__title { display: block; font-weight: 600; color: #1d2433; font-size: .83rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		a.c-list__title:hover { color: #01374d; text-decoration: underline; }
		.c-list__meta { display: block; font-size: .74rem; color: #5b6474; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.c-list__side { flex: none; display: flex; align-items: center; gap: .4rem; font-size: .75rem; color: #5b6474; text-align: right; }
		.c-list__empty { color: #98a2b3; font-size: .8rem; padding: .35rem .25rem .5rem; }
		.c-badge { display: inline-block; padding: 0 .45rem; border-radius: 999px; font-size: .72rem; font-weight: 600; line-height: 1.35rem; white-space: nowrap; background: #f2f4f7; color: #475467; }
		.c-badge--danger { background: #fdecea; color: #b42318; }
		.c-badge--warning { background: #fdf1df; color: #8a4f06; }
		.c-badge--info { background: #e8f1fb; color: #1d5fa8; }
		.c-badge--success { background: #e7f6ec; color: #0a6b35; }
		.c-icon-btn { border: 1px solid #d0d5dd; background: #fff; border-radius: 6px; height: 1.75rem; padding: 0 .5rem; font-size: .75rem; color: #344054; white-space: nowrap; }
		.c-icon-btn:hover:not(:disabled) { background: #f2f4f7; }
		.c-icon-btn:disabled { opacity: .55; }
		.c-kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: .75rem; padding: .25rem .5rem .5rem; }
		.c-kpi__tile { border: 1px solid #e4e7ec; border-radius: 10px; padding: .65rem .85rem .5rem; background: #fff; display: flex; flex-direction: column; gap: .1rem; min-width: 0; }
		.c-kpi__label { font-size: .75rem; color: #5b6474; }
		.c-kpi__value { font-size: 1.4rem; font-weight: 700; color: #1d2433; line-height: 1.25; white-space: nowrap; }
		.c-kpi__change { font-size: .75rem; font-weight: 600; color: #5b6474; }
		.c-kpi__change--up { color: #0a6b35; }
		.c-kpi__change--down { color: #b42318; }
		.c-kpi__cmp { font-size: .72rem; color: #5b6474; font-weight: 400; }
		.c-kpi__spark { display: block; width: 100%; height: 34px; margin-top: .25rem; }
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
		{if empty($CONTENTS_TPL)}{assign var=CONTENTS_TPL value='dashboards/AnalyticsContents.tpl'}{/if}
		{include file=\App\Layout::getTemplatePath($CONTENTS_TPL, $MODULE_NAME)}
	</div>
{/strip}
