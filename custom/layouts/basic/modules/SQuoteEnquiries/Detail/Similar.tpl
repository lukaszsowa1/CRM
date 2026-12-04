{* Custom: panel „Podobne zapytania z przeszłości” (SQuoteEnquiries_Detail_View::showSimilar, SQuoteEnquiries_Similar_Model).
   Doładowywany do zakładki „Proces” otwartego zapytania. *}
{strip}
<div class="c-sqe-card c-sqe-similar">
	{literal}<style>
		.c-sqe-similar__list { list-style: none; margin: 0; padding: 0; }
		.c-sqe-similar__item { padding: .7rem 1rem; }
		.c-sqe-similar__item + .c-sqe-similar__item { border-top: 1px solid #f0f1f4; }
		.c-sqe-similar__top { display: flex; align-items: flex-start; gap: .5rem; }
		.c-sqe-similar__title { flex: 1; min-width: 0; font-weight: 600; font-size: .86rem; line-height: 1.25; }
		.c-sqe-similar__title a { color: var(--sqe-text, #1d2433) !important; }
		.c-sqe-similar__sub { font-size: .74rem; color: var(--sqe-muted, #667085); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.c-sqe-similar__score { flex: none; font-size: .72rem; font-weight: 700; color: #1d5fa8; background: #eef4fb; border-radius: 999px; padding: 0 .45rem; line-height: 1.3rem; }
		.c-sqe-similar__grid { display: grid; grid-template-columns: 1fr 1fr; gap: .35rem .6rem; margin-top: .5rem; font-size: .78rem; }
		.c-sqe-similar__k { font-size: .66rem; text-transform: uppercase; letter-spacing: .03em; color: var(--sqe-muted, #667085); }
		.c-sqe-similar__v { font-weight: 600; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.c-sqe-similar__v small { font-weight: 400; color: var(--sqe-muted, #667085); }
		.c-sqe-similar__why { margin-top: .45rem; display: flex; flex-wrap: wrap; gap: .25rem; }
		.c-sqe-similar__tag { font-size: .7rem; background: #f2f4f7; color: #475467; border-radius: 4px; padding: 0 .35rem; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.c-sqe-similar__actions { margin-top: .5rem; display: flex; gap: .35rem; flex-wrap: wrap; }
		.c-sqe-similar__actions .btn { border-radius: 6px; font-size: .74rem; padding: .1rem .5rem; }
	</style>{/literal}
	<div class="c-sqe-card__head">
		<span class="fas fa-history c-sqe-muted"></span>
		<h5 class="c-sqe-card__title">Podobne zapytania z przeszłości</h5>
		<span class="c-sqe-counter" title="Podobieństwo liczone z opisu i tematu, kontrahenta, branży i produktów (tylko zapytania zakończone lub anulowane)"><span class="far fa-question-circle"></span></span>
	</div>
	{if $SIMILAR}
		<ul class="c-sqe-similar__list">
			{foreach from=$SIMILAR item=S}
				{assign var=O value=$S['outcomeView']}
				<li class="c-sqe-similar__item">
					<div class="c-sqe-similar__top">
						<div class="c-sqe-similar__title">
							<a href="{$S['url']}" target="_blank" rel="noopener" title="{\App\Purifier::encodeHtml($S['subject'])}">{\App\Purifier::encodeHtml($S['subject'])}</a>
							<div class="c-sqe-similar__sub">{\App\Purifier::encodeHtml($S['number'])}{if $S['account']} · {\App\Purifier::encodeHtml($S['account'])}{/if} · {$S['createdDate']}</div>
						</div>
						<span class="c-sqe-similar__score" title="Podobieństwo">{$S['score']}%</span>
					</div>
					<div class="c-sqe-similar__grid">
						<div>
							<div class="c-sqe-similar__k">Wynik</div>
							<span class="c-sqe-pill" style="background: {$O['bg']}; color: {$O['color']}; line-height: 1.15rem;"><span class="{$O['icon']}"></span> {$O['label']}</span>
						</div>
						<div>
							<div class="c-sqe-similar__k">Czas realizacji</div>
							<div class="c-sqe-similar__v">{if $S['duration']}{$S['duration']}{else}<small>brak danych</small>{/if}</div>
						</div>
						<div>
							<div class="c-sqe-similar__k">Cena</div>
							<div class="c-sqe-similar__v" title="{\App\Purifier::encodeHtml($S['priceSource'])}">{if $S['price']}{\App\Purifier::encodeHtml($S['price'])} <small>{\App\Purifier::encodeHtml($S['priceSource'])}</small>{else}<small>brak oferty</small>{/if}</div>
						</div>
						<div>
							<div class="c-sqe-similar__k">Kalkulacja</div>
							<div class="c-sqe-similar__v">
								{if $S['calculation']}
									<a href="{$S['calculation']['url']}" target="_blank" rel="noopener" title="{\App\Purifier::encodeHtml($S['calculation']['label'])}">{\App\Purifier::encodeHtml($S['calculation']['label'])}</a>
									{if $S['calculation']['margin']} <small>marża {$S['calculation']['margin']}</small>{/if}
								{else}<small>brak kalkulacji</small>{/if}
							</div>
						</div>
					</div>
					{if $S['reasons']}
						<div class="c-sqe-similar__why">
							{foreach from=$S['reasons'] item=R}
								<span class="c-sqe-similar__tag" title="{\App\Purifier::encodeHtml($R['text'])}"><span class="{$R['icon']} mr-1"></span>{\App\Purifier::encodeHtml($R['text'])}</span>
							{/foreach}
						</div>
					{/if}
					{if $S['calculation'] && $S['calculation']['copyUrl']}
						<div class="c-sqe-similar__actions">
							<a class="btn btn-outline-primary" href="{$S['calculation']['copyUrl']}" target="_blank" rel="noopener" title="Nowa kalkulacja z pozycjami i cenami tej kalkulacji, podpięta pod kartę wymagań bieżącego zapytania">
								<span class="far fa-copy mr-1"></span> Użyj kalkulacji jako wzoru
							</a>
						</div>
					{/if}
				</li>
			{/foreach}
		</ul>
	{else}
		<div class="c-sqe-card__body">
			<div class="c-sqe-empty">Nie znaleziono podobnych zamkniętych zapytań. Uzupełnij opis, kontrahenta lub pozycje karty wymagań – lista odświeży się po zmianach.</div>
		</div>
	{/if}
</div>
{/strip}
