{* Custom: treść widgetu „Wiszące zapytania” *}
{strip}
	{if $ROWS}
		<ul class="c-list">
			{foreach from=$ROWS item=ROW}
				<li class="c-list__item">
					<span class="c-badge c-badge--{$ROW['variant']}" title="Dni bez zmiany statusu">{$ROW['idle']} {if 1 == $ROW['idle']}dzień{else}dni{/if}</span>
					<span class="c-list__main">
						<a class="c-list__title" href="{$ROW['url']}">{\App\Purifier::encodeHtml($ROW['subject'])}</a>
						<span class="c-list__meta">{\App\Purifier::encodeHtml($ROW['number'])} · {\App\Purifier::encodeHtml($ROW['status'])}{if $ROW['account']} · {\App\Purifier::encodeHtml($ROW['account'])}{/if} · {\App\Purifier::encodeHtml($ROW['owner'])}</span>
					</span>
					<span class="c-list__side">
						<button type="button" class="c-icon-btn js-stale-remind" data-id="{$ROW['id']}" title="Wyślij przypomnienie do: {\App\Purifier::encodeHtml($ROW['owner'])}">
							<span class="ti ti-bell mr-1" aria-hidden="true"></span>Przypomnij
						</button>
					</span>
				</li>
			{/foreach}
		</ul>
	{else}
		<div class="c-empty-state">
			<span class="c-empty-state__icon ti ti-confetti" aria-hidden="true"></span>
			<p class="c-empty-state__text">Żadne zapytanie nie czeka za długo</p>
		</div>
	{/if}
{/strip}
