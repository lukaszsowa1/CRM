{* Custom: treść widgetu „Zapytania ofertowe” – lista rekordów albo pusty stan *}
{strip}
	{if $ROWS}
		<ul class="c-enq">
			{foreach from=$ROWS item=ROW}
				<li>
					<a class="c-enq__item" href="{$ROW['url']}">
						<span class="c-demo-avatar" title="{\App\Purifier::encodeHtml($ROW['owner'])}" aria-hidden="true">{\App\Purifier::encodeHtml($ROW['initials'])}</span>
						<span class="c-enq__main c-demo-min0">
							<span class="c-enq__title text-truncate">{\App\Purifier::encodeHtml($ROW['subject'])}</span>
							<span class="c-enq__meta text-truncate">{\App\Purifier::encodeHtml($ROW['number'])} · {\App\Purifier::encodeHtml($ROW['owner'])}</span>
						</span>
						<span class="c-enq__side">
							<span class="c-demo-pill c-demo-pill--{$ROW['variant']}">{\App\Purifier::encodeHtml($ROW['status'])}</span>
							<span class="c-enq__date">{$ROW['date']}</span>
						</span>
					</a>
				</li>
			{/foreach}
		</ul>
		{if $TOTAL > count($ROWS)}
			<a class="c-enq__more" href="{$LIST_URL}">Pokaż wszystkie ({$TOTAL})<span class="ti ti-arrow-right ml-1" aria-hidden="true"></span></a>
		{/if}
	{else}
		<div class="c-empty-state">
			<span class="c-empty-state__icon {\App\Purifier::encodeHtml($EMPTY_ICON)}" aria-hidden="true"></span>
			<p class="c-empty-state__text">{\App\Purifier::encodeHtml($EMPTY_TEXT)}</p>
		</div>
	{/if}
{/strip}
