{* Custom: treść widgetu „Mój dzień” – sekcje: po terminie, dziś, najbliższe dni, moje otwarte zapytania *}
{strip}
	{assign var=TITLES value=['overdue' => 'Po terminie', 'today' => 'Dziś', 'upcoming' => 'Najbliższe dni']}
	<ul class="c-list">
		{foreach from=$SECTIONS key=KEY item=ITEMS}
			{if 'upcoming' !== $KEY || $ITEMS}
				<li class="c-list__section"><span>{$TITLES[$KEY]}</span><span>{count($ITEMS)}</span></li>
				{foreach from=$ITEMS item=ITEM}
					<li class="c-list__item">
						<span class="c-list__icon{if 'overdue' === $KEY} c-list__icon--danger{elseif 'today' === $KEY} c-list__icon--info{/if}" title="{\App\Purifier::encodeHtml($ITEM['type'])}">
							<span class="{$ITEM['icon']}" aria-hidden="true"></span>
						</span>
						<span class="c-list__main">
							<a class="c-list__title" href="{$ITEM['url']}">{\App\Purifier::encodeHtml($ITEM['subject'])}</a>
							<span class="c-list__meta">{\App\Purifier::encodeHtml($ITEM['when'])}{if $ITEM['related']} · {\App\Purifier::encodeHtml($ITEM['related'])}{/if}</span>
						</span>
						<span class="c-list__side">
							{if $ITEM['daysLate']}<span class="c-badge c-badge--danger">{$ITEM['daysLate']} {if 1 == $ITEM['daysLate']}dzień{else}dni{/if}</span>{/if}
							{if $ITEM['canComplete']}
								<button type="button" class="c-icon-btn js-myday-done" data-id="{$ITEM['id']}" title="Oznacz jako wykonane"><span class="ti ti-check" aria-hidden="true"></span></button>
							{/if}
						</span>
					</li>
				{foreachelse}
					<li class="c-list__empty">{if 'overdue' === $KEY}Nic po terminie{else}Brak zaplanowanych zadań i spotkań{/if}</li>
				{/foreach}
			{/if}
		{/foreach}
		<li class="c-list__section"><span>Moje otwarte zapytania</span><span>{$ENQUIRIES_TOTAL}</span></li>
		{foreach from=$ENQUIRIES item=ITEM}
			<li class="c-list__item">
				<span class="c-list__icon"><span class="ti ti-file-dollar" aria-hidden="true"></span></span>
				<span class="c-list__main">
					<a class="c-list__title" href="{$ITEM['url']}">{\App\Purifier::encodeHtml($ITEM['subject'])}</a>
					<span class="c-list__meta">{\App\Purifier::encodeHtml($ITEM['number'])}</span>
				</span>
				<span class="c-list__side"><span class="c-badge">{\App\Purifier::encodeHtml($ITEM['status'])}</span></span>
			</li>
		{foreachelse}
			<li class="c-list__empty">Brak otwartych zapytań</li>
		{/foreach}
	</ul>
{/strip}
