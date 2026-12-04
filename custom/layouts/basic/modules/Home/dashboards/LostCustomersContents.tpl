{* Custom: treść widgetu „Klienci, którzy przestali zamawiać” *}
{strip}
	{if $ROWS}
		<ul class="c-list">
			{foreach from=$ROWS item=ROW}
				<li class="c-list__item">
					<span class="c-list__icon c-list__icon--danger"><span class="ti ti-user-off" aria-hidden="true"></span></span>
					<span class="c-list__main">
						<a class="c-list__title" href="{$ROW['url']}">{\App\Purifier::encodeHtml($ROW['name'])}</a>
						<span class="c-list__meta">zamawiał co ~{$ROW['rhythm']} dni ({$ROW['orders']} zamówień, średnio {\App\Purifier::encodeHtml($ROW['avg'])}) · ostatnie: {\App\Purifier::encodeHtml($ROW['lastDate'])}</span>
					</span>
					<span class="c-list__side">
						<span class="c-badge c-badge--{if $ROW['since'] > 3 * $ROW['rhythm']}danger{else}warning{/if}" title="Dni od ostatniego zamówienia">{$ROW['since']} dni ciszy</span>
						<span title="Pominięte zamówienia × średnia wartość">~{$ROW['missed']} zam. · <b>{\App\Purifier::encodeHtml($ROW['lostText'])}</b></span>
					</span>
				</li>
			{/foreach}
		</ul>
	{else}
		<div class="c-empty-state">
			<span class="c-empty-state__icon ti ti-heart-handshake" aria-hidden="true"></span>
			<p class="c-empty-state__text">Wszyscy stali klienci zamawiają w swoim rytmie</p>
		</div>
	{/if}
{/strip}
