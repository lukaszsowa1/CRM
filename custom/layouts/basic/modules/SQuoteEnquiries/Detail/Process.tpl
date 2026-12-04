{* Custom: zakładka „Proces” zapytania ofertowego (SQuoteEnquiries_Detail_View::showProcess, SQuoteEnquiries_Process_Model).
   Oś etapów → karta wybranego etapu (lista kontrolna, dokumenty, notatki) + pasek przejścia do kolejnego etapu, z boku łańcuch sprzedaży.
   Akcje: index.php?module=SQuoteEnquiries&action=Process (SQuoteEnquiries_Process_Action). *}
{assign var=P value=$PROCESS}
{assign var=V value=$P['view']}
{strip}
<div class="c-sqe-process js-sqe-process" id="sqeProcess{$P['recordId']}" data-record="{$P['recordId']}" data-step="{$P['viewKey']}" data-current="{$P['currentKey']}" data-editable="{if $P['editable']}1{else}0{/if}">
	{literal}<style>
		.c-sqe-process { --sqe-border: #e4e7ec; --sqe-muted: #667085; --sqe-text: #1d2433; --sqe-soft: #f6f7f9; --sqe-green: #12a150; --sqe-red: #d92d20; --sqe-amber: #d98a0b; --sqe-blue: #2e78c7; color: var(--sqe-text); padding: .75rem 0 1.5rem; }
		.c-sqe-process a:not(.btn) { color: #1d5fa8; }
		.c-sqe-process a.btn-danger, .c-sqe-process a.btn-danger:hover, .c-sqe-process a.btn-danger:focus { color: #fff; }
		.c-sqe-card { background: #fff; border: 1px solid var(--sqe-border); border-radius: 12px; box-shadow: 0 1px 2px rgba(16, 24, 40, .04); }
		.c-sqe-card + .c-sqe-card { margin-top: 1rem; }
		.c-sqe-card__head { display: flex; align-items: center; gap: .5rem; padding: .75rem 1rem; border-bottom: 1px solid var(--sqe-border); }
		.c-sqe-card__title { font-weight: 600; font-size: .95rem; margin: 0; }
		.c-sqe-card__body { padding: .9rem 1rem; }
		.c-sqe-muted { color: var(--sqe-muted); }
		.c-sqe-small { font-size: .8rem; }

		/* Nagłówek: postęp i czasy */
		.c-sqe-top { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem 1.5rem; padding: .9rem 1.1rem; }
		.c-sqe-top__main { flex: 1 1 18rem; min-width: 0; }
		.c-sqe-top__title { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem; font-size: 1.05rem; font-weight: 600; }
		.c-sqe-pill { display: inline-flex; align-items: center; gap: .35rem; border-radius: 999px; padding: .1rem .6rem; font-size: .75rem; font-weight: 600; line-height: 1.4rem; white-space: nowrap; }
		.c-sqe-pill--status { color: #fff; }
		.c-sqe-progress { display: flex; align-items: center; gap: .6rem; margin-top: .55rem; }
		.c-sqe-progress__bar { flex: 1; height: .5rem; background: #eef0f3; border-radius: 999px; overflow: hidden; }
		.c-sqe-progress__fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #2e78c7, #12a150); transition: width .4s; }
		.c-sqe-progress__value { font-weight: 700; font-size: .85rem; min-width: 2.75rem; text-align: right; }
		.c-sqe-stats { display: flex; gap: .6rem; flex-wrap: wrap; }
		.c-sqe-stat { background: var(--sqe-soft); border: 1px solid var(--sqe-border); border-radius: 10px; padding: .4rem .75rem; min-width: 7.5rem; }
		.c-sqe-stat__label { font-size: .7rem; text-transform: uppercase; letter-spacing: .03em; color: var(--sqe-muted); }
		.c-sqe-stat__value { font-weight: 700; font-size: .95rem; white-space: nowrap; }
		.c-sqe-stat--warning { background: #fff8eb; border-color: #f5d9a3; }
		.c-sqe-stat--warning .c-sqe-stat__value { color: #b26b00; }
		.c-sqe-stat--danger { background: #fef3f2; border-color: #f9c7c2; }
		.c-sqe-stat--danger .c-sqe-stat__value { color: var(--sqe-red); }

		/* Baner anulowania / zakończenia */
		.c-sqe-banner { display: flex; align-items: center; gap: .75rem; border-radius: 12px; padding: .75rem 1rem; margin-top: 1rem; font-size: .9rem; }
		.c-sqe-banner__icon { font-size: 1.35rem; flex: none; }
		.c-sqe-banner--cancelled { background: #fef3f2; border: 1px solid #f9c7c2; color: #912018; }
		.c-sqe-banner--completed { background: #ecfdf3; border: 1px solid #abefc6; color: #05603a; }

		/* Oś etapów */
		.c-sqe-steps { display: flex; list-style: none; margin: 1rem 0 0; padding: 0; gap: 0; }
		.c-sqe-step { flex: 1 1 0; position: relative; min-width: 0; }
		.c-sqe-step::before { content: ''; position: absolute; top: 1.35rem; left: calc(-50% + 1.6rem); right: calc(50% + 1.6rem); height: 3px; border-radius: 3px; background: #e4e7ec; }
		.c-sqe-step:first-child::before { display: none; }
		.c-sqe-step.is-done::before, .c-sqe-step.is-active::before, .c-sqe-step.is-stopped::before { background: var(--sqe-green); }
		.c-sqe-step__btn { display: flex; flex-direction: column; align-items: center; gap: .3rem; width: 100%; border: 0; background: transparent; padding: .25rem .35rem .6rem; border-radius: 12px; cursor: pointer; color: inherit; text-align: center; }
		.c-sqe-step__btn:hover { background: var(--sqe-soft); }
		.c-sqe-step__btn:focus { outline: 2px solid #9ec5f0; outline-offset: 1px; }
		.c-sqe-step.is-viewed .c-sqe-step__btn { background: #eef4fb; box-shadow: inset 0 -3px 0 var(--sqe-step-color); }
		.c-sqe-step__dot { position: relative; width: 2.7rem; height: 2.7rem; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 1.05rem; background: #fff; border: 2px solid #d0d5dd; color: #98a2b3; transition: transform .15s; }
		.c-sqe-step__btn:hover .c-sqe-step__dot { transform: scale(1.06); }
		.c-sqe-step.is-done .c-sqe-step__dot { background: var(--sqe-green); border-color: var(--sqe-green); color: #fff; }
		.c-sqe-step.is-active .c-sqe-step__dot { background: var(--sqe-step-color); border-color: var(--sqe-step-color); color: #fff; box-shadow: 0 0 0 5px color-mix(in srgb, var(--sqe-step-color) 20%, transparent); animation: sqePulse 2.4s infinite; }
		.c-sqe-step.is-stopped .c-sqe-step__dot { background: var(--sqe-red); border-color: var(--sqe-red); color: #fff; }
		.c-sqe-step.is-skipped .c-sqe-step__dot { border-style: dashed; opacity: .6; }
		@keyframes sqePulse { 0%, 100% { box-shadow: 0 0 0 4px color-mix(in srgb, var(--sqe-step-color) 22%, transparent); } 50% { box-shadow: 0 0 0 8px color-mix(in srgb, var(--sqe-step-color) 8%, transparent); } }
		.c-sqe-step__badge { position: absolute; top: -.3rem; right: -.55rem; background: #fff; color: var(--sqe-text); border: 1px solid var(--sqe-border); border-radius: 999px; font-size: .65rem; font-weight: 700; line-height: 1rem; padding: 0 .3rem; }
		.c-sqe-step__no { font-size: .68rem; text-transform: uppercase; letter-spacing: .04em; color: var(--sqe-muted); }
		.c-sqe-step__label { font-weight: 600; font-size: .85rem; line-height: 1.2; }
		.c-sqe-step__meta { font-size: .72rem; color: var(--sqe-muted); line-height: 1.25; }
		.c-sqe-step__meta--warning { color: #b26b00; font-weight: 600; }
		.c-sqe-step__meta--danger { color: var(--sqe-red); font-weight: 600; }

		/* Karta etapu */
		.c-sqe-stephead { display: flex; align-items: flex-start; gap: .85rem; padding: 1rem 1.1rem .85rem; border-bottom: 1px solid var(--sqe-border); }
		.c-sqe-stephead__icon { flex: none; width: 2.6rem; height: 2.6rem; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; color: #fff; font-size: 1.1rem; background: var(--sqe-step-color); }
		.c-sqe-stephead__title { font-size: 1.1rem; font-weight: 700; margin: 0; }
		.c-sqe-hint { display: flex; gap: .6rem; background: #f5f9ff; border: 1px solid #d6e6f8; border-radius: 10px; padding: .65rem .8rem; font-size: .85rem; color: #24456b; margin: 1rem 1.1rem 0; }
		.c-sqe-pdf { display: flex; align-items: center; gap: .75rem; margin: .75rem 1.1rem 0; padding: .7rem .85rem; border: 1px solid #f9c7c2; background: #fffbfa; border-radius: 10px; flex-wrap: wrap; }
		.c-sqe-pdf__icon { flex: none; width: 2.3rem; height: 2.3rem; border-radius: 8px; background: #fef3f2; color: #d92d20; display: inline-flex; align-items: center; justify-content: center; font-size: 1.15rem; }
		.c-sqe-pdf .btn { border-radius: 8px; }
		.c-sqe-section { padding: 1rem 1.1rem 0; }
		.c-sqe-section:last-child { padding-bottom: 1.1rem; }
		.c-sqe-section__head { display: flex; align-items: center; gap: .5rem; margin-bottom: .55rem; }
		.c-sqe-section__title { font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #475467; margin: 0; }
		.c-sqe-counter { margin-left: auto; font-size: .75rem; color: var(--sqe-muted); }

		/* Lista kontrolna */
		.c-sqe-checks { list-style: none; margin: 0; padding: 0; border: 1px solid var(--sqe-border); border-radius: 10px; overflow: hidden; }
		.c-sqe-check { display: flex; align-items: center; gap: .75rem; padding: .6rem .8rem; background: #fff; }
		.c-sqe-check + .c-sqe-check { border-top: 1px solid #f0f1f4; }
		.c-sqe-check__icon { flex: none; width: 1.5rem; height: 1.5rem; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .75rem; border: 2px solid #d0d5dd; color: transparent; }
		.c-sqe-check.is-done .c-sqe-check__icon { background: var(--sqe-green); border-color: var(--sqe-green); color: #fff; }
		.c-sqe-check.is-missing .c-sqe-check__icon { border-color: #f5b4ad; }
		.c-sqe-check__body { flex: 1; min-width: 0; }
		.c-sqe-check__label { font-weight: 600; font-size: .87rem; }
		.c-sqe-check.is-done .c-sqe-check__label { color: #344054; }
		.c-sqe-check__detail { font-size: .78rem; color: var(--sqe-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.c-sqe-check__tag { font-size: .65rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; border-radius: 4px; padding: 0 .3rem; margin-left: .4rem; vertical-align: middle; }
		.c-sqe-check__tag--required { background: #fef3f2; color: #b42318; }
		.c-sqe-check__tag--auto { background: #f2f4f7; color: #667085; }
		.c-sqe-check__action { flex: none; }
		.c-sqe-task { cursor: pointer; margin: 0; width: 100%; }
		.c-sqe-task input { position: absolute; opacity: 0; pointer-events: none; }
		.c-sqe-task.is-disabled { cursor: default; }
		.c-sqe-task:not(.is-disabled):hover { background: #fafbfc; }
		.c-sqe-task input:focus-visible + .c-sqe-check__icon { outline: 2px solid #9ec5f0; outline-offset: 2px; }
		.c-sqe-task.is-saving { opacity: .55; pointer-events: none; }

		/* Dokumenty */
		.c-sqe-drop { position: relative; border: 2px dashed #c9d2dd; border-radius: 12px; background: #fafbfc; padding: 1rem; text-align: center; transition: background-color .15s, border-color .15s; cursor: pointer; }
		.c-sqe-drop:hover, .c-sqe-drop:focus { border-color: #8fb3dc; background: #f5f9ff; outline: none; }
		.c-sqe-drop.is-over { border-color: var(--sqe-blue); background: #eaf2fb; }
		.c-sqe-drop.is-uploading { pointer-events: none; opacity: .7; }
		.c-sqe-drop__icon { font-size: 1.6rem; color: #8fb3dc; }
		.c-sqe-drop__text { font-weight: 600; font-size: .88rem; margin-top: .25rem; }
		.c-sqe-drop__progress { height: .3rem; border-radius: 999px; background: #e4e7ec; overflow: hidden; margin-top: .6rem; display: none; }
		.c-sqe-drop.is-uploading .c-sqe-drop__progress { display: block; }
		.c-sqe-drop__progress > span { display: block; height: 100%; width: 0; background: var(--sqe-blue); transition: width .2s; }
		.c-sqe-docs { list-style: none; margin: .6rem 0 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); gap: .5rem; }
		.c-sqe-doc { display: flex; align-items: center; gap: .6rem; border: 1px solid var(--sqe-border); border-radius: 10px; padding: .5rem .6rem; background: #fff; min-width: 0; }
		.c-sqe-doc:hover { border-color: #c9d2dd; box-shadow: 0 2px 6px -2px rgba(16, 24, 40, .1); }
		.c-sqe-doc__icon { flex: none; width: 2.1rem; height: 2.1rem; border-radius: 8px; background: #eef4fb; color: #1d5fa8; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; }
		.c-sqe-doc__body { flex: 1; min-width: 0; line-height: 1.25; }
		.c-sqe-doc__title { display: block; font-weight: 600; font-size: .84rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--sqe-text) !important; }
		.c-sqe-doc__meta { font-size: .72rem; color: var(--sqe-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.c-sqe-doc__actions { flex: none; display: flex; gap: .1rem; }
		.c-sqe-iconbtn { border: 0; background: transparent; color: var(--sqe-muted); width: 1.9rem; height: 1.9rem; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; padding: 0; }
		.c-sqe-iconbtn:hover, .c-sqe-iconbtn:focus { background: var(--sqe-soft); color: var(--sqe-text); text-decoration: none; }
		.c-sqe-empty { font-size: .8rem; color: #98a2b3; text-align: center; padding: .5rem; }

		/* Notatki */
		.c-sqe-noteform { display: flex; gap: .5rem; align-items: flex-start; }
		.c-sqe-noteform textarea { resize: vertical; min-height: 2.6rem; font-size: .87rem; }
		.c-sqe-notes { list-style: none; margin: .75rem 0 0; padding: 0; }
		.c-sqe-note { display: flex; gap: .6rem; }
		.c-sqe-note + .c-sqe-note { margin-top: .65rem; }
		.c-sqe-avatar { flex: none; width: 1.9rem; height: 1.9rem; border-radius: 50%; background: #e5eef2; color: #01374d; font-size: .68rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
		.c-sqe-note__bubble { flex: 1; min-width: 0; background: var(--sqe-soft); border: 1px solid #eceef2; border-radius: 0 10px 10px 10px; padding: .45rem .7rem; font-size: .85rem; }
		.c-sqe-note__meta { font-size: .72rem; color: var(--sqe-muted); margin-bottom: .15rem; }
		.c-sqe-note__content { word-break: break-word; }
		.c-sqe-note__content p { margin: 0; }

		/* Pasek akcji etapu */
		.c-sqe-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; padding: .85rem 1.1rem; border-top: 1px solid var(--sqe-border); background: #fbfcfd; border-radius: 0 0 12px 12px; }
		.c-sqe-actions__spacer { flex: 1; }
		.c-sqe-actions .btn { border-radius: 8px; }
		.c-sqe-next { font-weight: 600; padding-left: 1rem; padding-right: 1rem; }
		.c-sqe-info { display: flex; align-items: center; gap: .5rem; font-size: .85rem; color: #475467; }

		/* Panel boczny */
		.c-sqe-chain { list-style: none; margin: 0; padding: 0; position: relative; }
		.c-sqe-chain__item { position: relative; padding: 0 0 .9rem 2.4rem; }
		.c-sqe-chain__item:last-child { padding-bottom: 0; }
		.c-sqe-chain__item::before { content: ''; position: absolute; left: .82rem; top: 1.8rem; bottom: .1rem; width: 2px; background: #e4e7ec; }
		.c-sqe-chain__item:last-child::before { display: none; }
		.c-sqe-chain__item.has-records::before { background: #a6e3bf; }
		.c-sqe-chain__dot { position: absolute; left: 0; top: 0; width: 1.75rem; height: 1.75rem; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; background: #f2f4f7; color: #98a2b3; font-size: .85rem; }
		.c-sqe-chain__item.has-records .c-sqe-chain__dot { background: #ecfdf3; color: var(--sqe-green); }
		.c-sqe-chain__label { font-weight: 600; font-size: .85rem; display: flex; align-items: center; gap: .4rem; min-height: 1.75rem; }
		.c-sqe-chain__rec { display: flex; align-items: center; gap: .4rem; font-size: .8rem; margin-top: .15rem; min-width: 0; }
		.c-sqe-chain__rec a { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
		.c-sqe-chain__status { flex: none; font-size: .68rem; background: #f2f4f7; border-radius: 4px; padding: 0 .3rem; color: #475467; }
		.c-sqe-chain__sum { flex: none; margin-left: auto; font-size: .72rem; color: var(--sqe-muted); white-space: nowrap; }
		.c-sqe-facts { margin: 0; display: grid; grid-template-columns: auto 1fr; gap: .4rem .75rem; font-size: .84rem; }
		.c-sqe-facts dt { font-weight: 400; color: var(--sqe-muted); }
		.c-sqe-facts dd { margin: 0; font-weight: 600; min-width: 0; overflow: hidden; text-overflow: ellipsis; }
		.c-sqe-unassigned { list-style: none; margin: 0; padding: 0; }
		.c-sqe-unassigned li { display: flex; align-items: center; gap: .5rem; font-size: .8rem; padding: .35rem 0; }
		.c-sqe-unassigned li + li { border-top: 1px solid #f0f1f4; }
		.c-sqe-unassigned a { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.c-sqe-unassigned select { flex: none; width: auto; max-width: 9.5rem; font-size: .75rem; height: 1.8rem; padding: 0 .3rem; }
		.c-sqe-process.is-loading { opacity: .6; pointer-events: none; transition: opacity .15s; }
		@media (max-width: 767px) {
			.c-sqe-step__meta, .c-sqe-step__no { display: none; }
			.c-sqe-step__label { font-size: .72rem; }
			.c-sqe-step::before { left: calc(-50% + 1.5rem); right: calc(50% + 1.5rem); }
		}
	</style>{/literal}

	{* ===== Nagłówek ===== *}
	<div class="c-sqe-card">
		<div class="c-sqe-top">
			<div class="c-sqe-top__main">
				<div class="c-sqe-top__title">
					<span class="fas fa-route c-sqe-muted"></span>
					Proces zapytania
					<span class="c-sqe-pill c-sqe-pill--status" style="background: {if $P['cancelled']}#d92d20{elseif $P['completed']}#12a150{else}{$P['steps'][$P['currentKey']]['color']}{/if};">
						{if $P['locked']}<span class="fas fa-lock"></span>{/if}
						{\App\Purifier::encodeHtml($P['statusLabel'])}
					</span>
				</div>
				<div class="c-sqe-progress" title="Wykonane punkty listy kontrolnej we wszystkich etapach">
					<div class="c-sqe-progress__bar"><div class="c-sqe-progress__fill" style="width: {$P['progress']}%;"></div></div>
					<span class="c-sqe-progress__value">{$P['progress']}%</span>
				</div>
			</div>
			<div class="c-sqe-stats">
				<div class="c-sqe-stat">
					<div class="c-sqe-stat__label">{if $P['cancelled'] || $P['completed']}Czas procesu{else}W procesie{/if}</div>
					<div class="c-sqe-stat__value">{$P['totalDuration']}</div>
				</div>
				{if !$P['cancelled'] && !$P['completed']}
					<div class="c-sqe-stat{if $P['currentLevel'] eq 'warning'} c-sqe-stat--warning{elseif $P['currentLevel'] eq 'danger'} c-sqe-stat--danger{/if}" title="Od wejścia w bieżący etap{if $P['currentLevel'] eq 'danger'} – zapytanie długo czeka na kolejny krok{/if}">
						<div class="c-sqe-stat__label">Na tym etapie</div>
						<div class="c-sqe-stat__value">{if $P['currentLevel'] eq 'danger'}<span class="fas fa-exclamation-triangle mr-1"></span>{/if}{$P['currentDuration']}</div>
					</div>
				{/if}
				<div class="c-sqe-stat">
					<div class="c-sqe-stat__label">Opiekun</div>
					<div class="c-sqe-stat__value text-truncate" style="max-width: 11rem;">{\App\Purifier::encodeHtml($P['owner'])}</div>
				</div>
			</div>
		</div>
	</div>

	{if $P['cancelled']}
		<div class="c-sqe-banner c-sqe-banner--cancelled">
			<span class="fas fa-ban c-sqe-banner__icon"></span>
			<div><strong>Zapytanie anulowane{if $P['cancelledAt']} {$P['cancelledAt']}{/if}.</strong> Proces zatrzymał się na etapie „{\App\Purifier::encodeHtml($P['steps'][$P['currentKey']]['label'])}”. Rekord jest zablokowany – możesz przeglądać etapy, dokumenty i notatki (powód anulowania znajdziesz w notatkach etapu).</div>
		</div>
	{elseif $P['completed']}
		<div class="c-sqe-banner c-sqe-banner--completed">
			<span class="fas fa-check-circle c-sqe-banner__icon"></span>
			<div><strong>Zapytanie zakończone.</strong> Wszystkie etapy procesu zostały ukończone. Możesz nadal dołączać dokumenty (np. zamówienie, umowę) i dodawać notatki.</div>
		</div>
	{/if}

	{* ===== Oś etapów ===== *}
	<ol class="c-sqe-steps" aria-label="Etapy procesu">
		{foreach from=$P['steps'] item=S}
			<li class="c-sqe-step is-{$S['state']}{if $S['key'] eq $P['viewKey']} is-viewed{/if}" style="--sqe-step-color: {$S['color']};">
				<button type="button" class="c-sqe-step__btn js-sqe-goto" data-step="{$S['key']}" {if $S['key'] eq $P['viewKey']}aria-current="step"{/if}>
					<span class="c-sqe-step__dot">
						{if $S['state'] eq 'done'}<span class="fas fa-check"></span>{elseif $S['state'] eq 'stopped'}<span class="fas fa-times"></span>{else}<span class="{$S['icon']}"></span>{/if}
						{if $S['docsCount']}<span class="c-sqe-step__badge" title="Dokumenty etapu"><span class="fas fa-paperclip"></span> {$S['docsCount']}</span>{/if}
					</span>
					<span class="c-sqe-step__no">Etap {$S['index']}</span>
					<span class="c-sqe-step__label">{\App\Purifier::encodeHtml($S['label'])}</span>
					<span class="c-sqe-step__meta{if $S['durationLevel']} c-sqe-step__meta--{$S['durationLevel']}{/if}">
						{if $S['state'] eq 'active'}
							teraz{if $S['duration']} · {$S['duration']}{/if}
						{elseif $S['state'] eq 'stopped'}
							przerwano
						{elseif $S['state'] eq 'done' && $S['duration']}
							{$S['duration']}
						{elseif $S['state'] eq 'done'}
							{$S['done']}/{$S['count']} pkt
						{else}
							{$S['count']} pkt do wykonania
						{/if}
					</span>
				</button>
			</li>
		{/foreach}
	</ol>

	<div class="row mt-2">
		{* ===== Karta etapu ===== *}
		<div class="col-xl-8 col-lg-7">
			<div class="c-sqe-card" style="--sqe-step-color: {$V['color']};">
				<div class="c-sqe-stephead">
					<span class="c-sqe-stephead__icon"><span class="{$V['icon']}"></span></span>
					<div class="flex-grow-1" style="min-width: 0;">
						<div class="c-sqe-muted c-sqe-small">Etap {$V['index']} z {count($P['steps'])} · status „{\App\Purifier::encodeHtml($V['statusLabel'])}”{if $V['enteredAt']} · rozpoczęty {$V['enteredAt']}{/if}</div>
						<h4 class="c-sqe-stephead__title">{\App\Purifier::encodeHtml($V['label'])}</h4>
					</div>
					{if $V['state'] eq 'active'}
						<span class="c-sqe-pill" style="background: #eaf2fb; color: #1d5fa8;"><span class="fas fa-play-circle"></span> Bieżący etap</span>
					{elseif $V['state'] eq 'done'}
						<span class="c-sqe-pill" style="background: #ecfdf3; color: #05603a;"><span class="fas fa-check"></span> Zakończony</span>
					{elseif $V['state'] eq 'stopped'}
						<span class="c-sqe-pill" style="background: #fef3f2; color: #b42318;"><span class="fas fa-ban"></span> Przerwany</span>
					{else}
						<span class="c-sqe-pill" style="background: #f2f4f7; color: #475467;"><span class="far fa-clock"></span> Przed nami</span>
					{/if}
				</div>

				<div class="c-sqe-hint">
					<span class="fas fa-lightbulb mt-1" style="color: #d98a0b;"></span>
					<div>{\App\Purifier::encodeHtml($V['hint'])}</div>
				</div>

				{if $V['key'] eq 'closing'}
					<div class="c-sqe-pdf">
						<span class="c-sqe-pdf__icon"><span class="fas fa-file-pdf"></span></span>
						<div class="flex-grow-1" style="min-width: 0;">
							<div class="u-font-weight-600">Podsumowanie procesu</div>
							<div class="c-sqe-muted c-sqe-small">Wszystkie etapy: czasy, listy kontrolne, dokumenty, notatki i dokumenty sprzedaży.</div>
						</div>
						<button type="button" class="btn btn-outline-secondary js-sqe-summary">
							<span class="far fa-eye mr-1"></span> Podgląd podsumowania
						</button>
						<a class="btn btn-danger js-sqe-pdf" href="index.php?module=SQuoteEnquiries&action=ProcessPdf&record={$P['recordId']}" download>
							<span class="fas fa-download mr-1"></span> Pobierz PDF
						</a>
					</div>
				{/if}

				{* --- Lista kontrolna --- *}
				<div class="c-sqe-section">
					<div class="c-sqe-section__head">
						<h5 class="c-sqe-section__title"><span class="fas fa-tasks mr-1"></span> Lista kontrolna</h5>
						<span class="c-sqe-counter">{$V['done']} z {$V['count']} · {$V['percent']}%</span>
					</div>
					<ul class="c-sqe-checks">
						{foreach from=$V['checks'] item=C}
							<li class="c-sqe-check{if $C['done']} is-done{elseif $C['required']} is-missing{/if}">
								<span class="c-sqe-check__icon"><span class="fas fa-check"></span></span>
								<div class="c-sqe-check__body">
									<div class="c-sqe-check__label">
										{\App\Purifier::encodeHtml($C['label'])}
										{if $C['required'] && !$C['done']}<span class="c-sqe-check__tag c-sqe-check__tag--required">wymagane</span>{/if}
										<span class="c-sqe-check__tag c-sqe-check__tag--auto" title="Sprawdzane automatycznie na podstawie danych w systemie"><span class="fas fa-magic"></span> auto</span>
									</div>
									<div class="c-sqe-check__detail" title="{\App\Purifier::encodeHtml($C['detail'])}">
										{if !empty($C['link'])}<a href="{$C['link']}">{\App\Purifier::encodeHtml($C['detail'])}</a>{else}{\App\Purifier::encodeHtml($C['detail'])}{/if}
									</div>
								</div>
								{if $C['action']}
									{assign var=A value=$C['action']}
									<div class="c-sqe-check__action">
										<button type="button" class="btn btn-sm {if $C['done']}btn-light{else}btn-outline-primary{/if} js-sqe-action"
											data-type="{$A['type']}"
											{if isset($A['module'])}data-module="{$A['module']}"{/if}
											{if isset($A['url'])}data-url="{$A['url']}"{/if}
											{if isset($A['fields'])}data-fields="{\App\Purifier::encodeHtml(\App\Json::encode($A['fields']))}"{/if}
											{if isset($A['values'])}data-values="{\App\Purifier::encodeHtml(\App\Json::encode($A['values']))}"{/if}>
											{if $A['type'] eq 'create'}<span class="fas fa-plus mr-1"></span>{elseif $A['type'] eq 'quickCreate'}<span class="fas fa-plus mr-1"></span>{else}<span class="fas fa-pen mr-1"></span>{/if}
											{\App\Purifier::encodeHtml($A['label'])}
										</button>
									</div>
								{/if}
							</li>
						{/foreach}
						{foreach from=$V['tasks'] item=T}
							<li class="c-sqe-check{if $T['done']} is-done{/if} p-0">
								<label class="c-sqe-check c-sqe-task js-sqe-task{if !$P['editable']} is-disabled{/if}" data-task="{$T['key']}">
									<input type="checkbox" {if $T['done']}checked{/if} {if !$P['editable']}disabled{/if} />
									<span class="c-sqe-check__icon"><span class="fas fa-check"></span></span>
									<span class="c-sqe-check__body">
										<span class="c-sqe-check__label d-block">{\App\Purifier::encodeHtml($T['label'])}</span>
										<span class="c-sqe-check__detail d-block">{if $T['done']}<span class="fas fa-user-check mr-1"></span>{\App\Purifier::encodeHtml($T['detail'])}{elseif $P['editable']}Kliknij, aby oznaczyć jako wykonane{else}Niewykonane{/if}</span>
									</span>
								</label>
							</li>
						{/foreach}
					</ul>
				</div>

				{* --- Dokumenty etapu --- *}
				<div class="c-sqe-section">
					<div class="c-sqe-section__head">
						<h5 class="c-sqe-section__title"><span class="fas fa-paperclip mr-1"></span> Dokumenty etapu</h5>
						<span class="c-sqe-counter">{count($P['documents'])}</span>
					</div>
					{if $P['canAddDocuments']}
						<div class="c-sqe-drop js-sqe-drop" tabindex="0" role="button" aria-label="Dodaj pliki do etapu">
							<input type="file" class="d-none js-sqe-file" multiple />
							<div class="c-sqe-drop__icon"><span class="fas fa-cloud-upload-alt"></span></div>
							<div class="c-sqe-drop__text js-sqe-drop-text">Przeciągnij pliki tutaj lub <u>kliknij, aby wybrać</u></div>
							<div class="c-sqe-muted c-sqe-small">{\App\Purifier::encodeHtml($V['docsHint'])} · maks. {$P['maxUploadMb']} MB na plik</div>
							<div class="c-sqe-drop__progress"><span class="js-sqe-progress"></span></div>
						</div>
					{/if}
					{if $P['documents']}
						<ul class="c-sqe-docs">
							{foreach from=$P['documents'] item=D}
								<li class="c-sqe-doc">
									<span class="c-sqe-doc__icon"><span class="{$D['icon']}"></span></span>
									<div class="c-sqe-doc__body">
										<a class="c-sqe-doc__title" href="{$D['url']}" title="{\App\Purifier::encodeHtml($D['title'])}">{\App\Purifier::encodeHtml($D['title'])}</a>
										<div class="c-sqe-doc__meta" title="{\App\Purifier::encodeHtml($D['filename'])}">{if $D['size']}{$D['size']} · {/if}{\App\Purifier::encodeHtml($D['addedBy'])} · {$D['addedAt']}</div>
									</div>
									<div class="c-sqe-doc__actions">
										{if $D['download']}
											<a class="c-sqe-iconbtn" href="{\App\Purifier::encodeHtml($D['download'])}" title="{if $D['isFile']}Pobierz{else}Otwórz link{/if}" {if !$D['isFile']}target="_blank" rel="noopener noreferrer"{/if}><span class="fas {if $D['isFile']}fa-download{else}fa-external-link-alt{/if}"></span></a>
										{/if}
										{if $P['editable']}
											<button type="button" class="c-sqe-iconbtn js-sqe-unassign" data-document="{$D['id']}" title="Odepnij od etapu (dokument pozostanie w zakładce Dokumenty)"><span class="fas fa-unlink"></span></button>
										{/if}
									</div>
								</li>
							{/foreach}
						</ul>
					{elseif !$P['canAddDocuments']}
						<div class="c-sqe-empty">Brak dokumentów na tym etapie.</div>
					{/if}
				</div>

				{* --- Notatki etapu --- *}
				<div class="c-sqe-section">
					<div class="c-sqe-section__head">
						<h5 class="c-sqe-section__title"><span class="far fa-comment-dots mr-1"></span> Notatki etapu</h5>
						<span class="c-sqe-counter">{count($P['notes'])}</span>
					</div>
					{if $P['canAddNotes']}
						<div class="c-sqe-noteform">
							<textarea class="form-control js-sqe-note" rows="1" maxlength="5000" placeholder="Dodaj notatkę do etapu – ustalenia, uwagi, kolejne kroki… (Ctrl+Enter zapisuje)"></textarea>
							<button type="button" class="btn btn-primary js-sqe-note-save" title="Dodaj notatkę"><span class="fas fa-paper-plane"></span></button>
						</div>
					{/if}
					{if $P['notes']}
						<ul class="c-sqe-notes">
							{foreach from=$P['notes'] item=N}
								<li class="c-sqe-note">
									<span class="c-sqe-avatar" title="{\App\Purifier::encodeHtml($N['user'])}">{\App\Purifier::encodeHtml($N['initials'])}</span>
									<div class="c-sqe-note__bubble">
										<div class="c-sqe-note__meta"><strong>{\App\Purifier::encodeHtml($N['user'])}</strong> · {$N['time']}</div>
										<div class="c-sqe-note__content">{$N['content']}</div>
									</div>
								</li>
							{/foreach}
						</ul>
					{elseif !$P['canAddNotes']}
						<div class="c-sqe-empty">Brak notatek na tym etapie.</div>
					{/if}
				</div>

				{* --- Pasek akcji --- *}
				{if $P['isCurrentView'] && ($P['next'] || $P['prev'] || $P['canCancel'])}
					<div class="c-sqe-actions">
						{if $P['prev']}
							<button type="button" class="btn btn-light js-sqe-status" data-status="{$P['prev']['status']}" data-label="{\App\Purifier::encodeHtml($P['prev']['label'])}" data-kind="prev">
								<span class="fas fa-undo-alt mr-1"></span> {if $P['completed']}Otwórz ponownie{else}Cofnij{/if}
							</button>
						{/if}
						{if $P['canCancel']}
							<button type="button" class="btn btn-outline-danger js-sqe-status" data-status="{$P['cancelStatus']}" data-label="Anulowane" data-kind="cancel">
								<span class="fas fa-ban mr-1"></span> Anuluj zapytanie
							</button>
						{/if}
						<span class="c-sqe-actions__spacer"></span>
						{if $P['next']}
							{if $V['missingRequired']}
								<span class="c-sqe-muted c-sqe-small mr-1" title="{\App\Purifier::encodeHtml(implode(', ', $V['missingRequired']))}"><span class="fas fa-exclamation-circle text-warning mr-1"></span>Brakuje: {count($V['missingRequired'])} wymag.</span>
							{/if}
							<button type="button" class="btn {if $P['next']['key'] eq 'closing'}btn-success{else}btn-primary{/if} c-sqe-next js-sqe-status" data-status="{$P['next']['status']}" data-label="{\App\Purifier::encodeHtml($P['next']['label'])}" data-kind="next" data-missing="{\App\Purifier::encodeHtml(\App\Json::encode($V['missingRequired']))}">
								{if $P['next']['key'] eq 'closing'}<span class="fas fa-flag-checkered mr-1"></span> Zakończ zapytanie{else}Dalej: {\App\Purifier::encodeHtml($P['next']['label'])} <span class="fas fa-arrow-right ml-1"></span>{/if}
							</button>
						{/if}
					</div>
				{elseif !$P['isCurrentView']}
					<div class="c-sqe-actions">
						<span class="c-sqe-info">
							<span class="fas fa-info-circle"></span>
							{if $V['state'] eq 'done'}Przeglądasz zakończony etap.{elseif $V['state'] eq 'todo'}Ten etap jeszcze się nie rozpoczął – możesz już dołączać do niego dokumenty.{else}Etap pominięty.{/if}
						</span>
						<span class="c-sqe-actions__spacer"></span>
						<button type="button" class="btn btn-light js-sqe-goto" data-step="{$P['currentKey']}">
							{if $P['cancelled']}Etap przerwania{else}Wróć do bieżącego etapu{/if} <span class="fas fa-arrow-right ml-1"></span>
						</button>
					</div>
				{/if}
			</div>
		</div>

		{* ===== Panel boczny ===== *}
		<div class="col-xl-4 col-lg-5 mt-3 mt-lg-0">
			{if $SHOW_SIMILAR}
				<div class="js-sqe-similar mb-3">
					<div class="c-sqe-card">
						<div class="c-sqe-card__head">
							<span class="fas fa-history c-sqe-muted"></span>
							<h5 class="c-sqe-card__title">Podobne zapytania z przeszłości</h5>
						</div>
						<div class="c-sqe-card__body c-sqe-muted c-sqe-small"><span class="fas fa-spinner fa-spin mr-1"></span> Szukam podobnych zapytań…</div>
					</div>
				</div>
			{/if}
			<div class="c-sqe-card">
				<div class="c-sqe-card__head">
					<span class="fas fa-link c-sqe-muted"></span>
					<h5 class="c-sqe-card__title">Łańcuch sprzedaży</h5>
				</div>
				<div class="c-sqe-card__body">
					<ul class="c-sqe-chain">
						{foreach from=$P['chain'] item=L}
							<li class="c-sqe-chain__item{if $L['count']} has-records{/if}">
								<span class="c-sqe-chain__dot"><span class="{if $L['count']}fas fa-check{else}{$L['icon']}{/if}"></span></span>
								<div class="c-sqe-chain__label">{\App\Purifier::encodeHtml($L['label'])}{if $L['count'] > 1} <span class="badge badge-light">{$L['count']}</span>{/if}</div>
								{foreach from=$L['rows'] item=R}
									<div class="c-sqe-chain__rec">
										<a href="{$R['url']}" title="{\App\Purifier::encodeHtml($R['label'])}">{\App\Purifier::encodeHtml($R['label'])}</a>
										{if $R['statusLabel']}<span class="c-sqe-chain__status">{\App\Purifier::encodeHtml($R['statusLabel'])}</span>{/if}
										{if $R['sum']}<span class="c-sqe-chain__sum">{$R['sum']}</span>{/if}
									</div>
								{foreachelse}
									<div class="c-sqe-muted c-sqe-small">jeszcze brak</div>
								{/foreach}
								{if $L['more']}<div class="c-sqe-muted c-sqe-small">+ {$L['more']} więcej</div>{/if}
							</li>
						{/foreach}
					</ul>
				</div>
			</div>

			{if $P['unassigned']}
				<div class="c-sqe-card">
					<div class="c-sqe-card__head">
						<span class="far fa-folder-open c-sqe-muted"></span>
						<h5 class="c-sqe-card__title">Dokumenty bez etapu</h5>
						<span class="c-sqe-counter">{count($P['unassigned'])}</span>
					</div>
					<div class="c-sqe-card__body pt-2 pb-2">
						<div class="c-sqe-muted c-sqe-small mb-1">Powiązane z zapytaniem, ale nieprzypisane do etapu.</div>
						<ul class="c-sqe-unassigned">
							{foreach from=$P['unassigned'] item=D}
								<li>
									<span class="{$D['icon']} c-sqe-muted"></span>
									<a href="{$D['url']}" title="{\App\Purifier::encodeHtml($D['title'])}">{\App\Purifier::encodeHtml($D['title'])}</a>
									{if $P['editable']}
										<select class="form-control form-control-sm js-sqe-assign" data-document="{$D['id']}" aria-label="Przypisz do etapu">
											<option value="">Przypisz do…</option>
											{foreach from=$P['stepOptions'] key=KEY item=LABEL}
												<option value="{$KEY}">{\App\Purifier::encodeHtml($LABEL)}</option>
											{/foreach}
										</select>
									{/if}
								</li>
							{/foreach}
						</ul>
					</div>
				</div>
			{/if}

			<div class="c-sqe-card">
				<div class="c-sqe-card__head">
					<span class="fas fa-info-circle c-sqe-muted"></span>
					<h5 class="c-sqe-card__title">Informacje</h5>
				</div>
				<div class="c-sqe-card__body">
					<dl class="c-sqe-facts">
						<dt>Kontrahent</dt>
						<dd>{if $P['account']}<a href="{$P['account']['url']}">{\App\Purifier::encodeHtml($P['account']['label'])}</a>{else}<span class="text-danger font-weight-normal">nie wskazano</span>{/if}</dd>
						{if $P['salesProcess']}
							<dt>Szansa sprzedaży</dt>
							<dd><a href="{$P['salesProcess']['url']}">{\App\Purifier::encodeHtml($P['salesProcess']['label'])}</a></dd>
						{/if}
						<dt>Utworzono</dt>
						<dd>{$P['createdTime']}</dd>
						<dt>Czas procesu</dt>
						<dd>{$P['totalDuration']}</dd>
					</dl>
				</div>
			</div>
		</div>
	</div>
</div>
{/strip}
<script>
{literal}
(function ($) {
	'use strict';
	/* Logika zakładki „Proces” – definiowana raz, inicjalizowana dla każdego wczytania treści zakładki. */
	if (!window.SQuoteEnquiriesProcess) {
		window.SQuoteEnquiriesProcess = {
			esc: function (text) {
				return $('<div></div>').text(String(text == null ? '' : text)).html();
			},
			url: function (container, step) {
				return 'index.php?module=SQuoteEnquiries&view=Detail&record=' + container.data('record') + '&mode=showProcess&tab_label=LBL_PROCESS&step=' + (step || container.data('step'));
			},
			/* Przeładowanie treści zakładki (URL w pasku adresu jest aktualizowany – odświeżenie strony wraca do tego etapu). */
			reload: function (container, step) {
				container.addClass('is-loading');
				AppConnector.requestPjax(this.url(container, step))
					.done((html) => {
						const holder = container.parent();
						container.replaceWith(html);
						if (step) {
							const fresh = holder.find('.js-sqe-process').first();
							if (fresh.length && fresh[0].getBoundingClientRect().top < 0) {
								fresh[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
							}
						}
					})
					.fail(() => {
						container.removeClass('is-loading');
						app.showNotify({ type: 'error', title: app.vtranslate('JS_ERROR') });
					});
			},
			post: function (container, data) {
				return AppConnector.request($.extend({ module: 'SQuoteEnquiries', action: 'Process', record: container.data('record') }, data));
			},
			fail: function (textStatus) {
				app.showNotify({ type: 'error', textTrusted: false, title: app.vtranslate('JS_ERROR'), text: typeof textStatus === 'string' ? textStatus : '' });
			},
			init: function (container) {
				if (!container.length || container.data('sqeInit')) {
					return;
				}
				container.data('sqeInit', true);
				const self = this;

				self.loadSimilar(container);

				container.on('click', '.js-sqe-goto', function () {
					self.reload(container, $(this).data('step'));
				});

				/* Szybkie akcje listy kontrolnej. */
				container.on('click', '.js-sqe-action', function () {
					const button = $(this);
					const type = button.data('type');
					if ('edit' === type) {
						App.Components.QuickEdit.showModal({
							module: 'SQuoteEnquiries',
							record: container.data('record'),
							editFields: button.data('fields')
						}, button);
					} else if ('quickCreate' === type) {
						const values = button.data('values') || {};
						App.Components.QuickCreate.createRecord(button.data('module'), {
							noCache: true,
							data: $.extend({ sourceModule: 'SQuoteEnquiries', sourceRecord: container.data('record'), relationOperation: true }, values),
							callbackFunction: function () {
								self.reload(container);
							}
						});
					} else if ('create' === type) {
						/* Moduły z produktami – pełny formularz w nowej karcie; po powrocie do tej karty widok sam się odświeży. */
						window.open(button.data('url'), '_blank');
						$(window).off('focus.sqeProcess').one('focus.sqeProcess', function () {
							if ($.contains(document, container[0])) {
								self.reload(container);
							}
						});
						app.showNotify({ type: 'info', text: 'Formularz otwarto w nowej karcie. Po zapisaniu wróć tutaj – widok procesu odświeży się automatycznie.' });
					}
				});

				/* Zadania odhaczane ręcznie. */
				container.on('change', '.js-sqe-task input', function () {
					const input = $(this);
					const label = input.closest('.js-sqe-task');
					const done = input.is(':checked');
					label.addClass('is-saving');
					self.post(container, { mode: 'toggleTask', step: container.data('step'), task: label.data('task'), done: done ? 1 : 0 })
						.done(() => self.reload(container, container.data('step')))
						.fail((t) => {
							input.prop('checked', !done);
							label.removeClass('is-saving');
							self.fail(t);
						});
				});

				/* Dokumenty: przeciągnij i upuść / wybór plików. */
				const drop = container.find('.js-sqe-drop');
				const fileInput = container.find('.js-sqe-file');
				drop.on('click', function (e) {
					if (!$(e.target).is(fileInput)) {
						fileInput.trigger('click');
					}
				});
				drop.on('keydown', function (e) {
					if (13 === e.which || 32 === e.which) {
						e.preventDefault();
						fileInput.trigger('click');
					}
				});
				fileInput.on('change', function () {
					self.upload(container, this.files);
					this.value = '';
				});
				drop.on('dragenter dragover', function (e) {
					e.preventDefault();
					e.stopPropagation();
					drop.addClass('is-over');
				});
				drop.on('dragleave', function (e) {
					if (!this.contains(e.originalEvent.relatedTarget)) {
						drop.removeClass('is-over');
					}
				});
				drop.on('drop', function (e) {
					e.preventDefault();
					e.stopPropagation();
					drop.removeClass('is-over');
					const files = e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files;
					if (files && files.length) {
						self.upload(container, files);
					}
				});

				container.on('click', '.js-sqe-unassign', function () {
					const button = $(this).prop('disabled', true);
					self.post(container, { mode: 'unassignDocument', document: button.data('document') })
						.done(() => {
							app.showNotify({ type: 'success', text: 'Dokument odpięty od etapu – znajdziesz go w „Dokumenty bez etapu”.' });
							self.reload(container, container.data('step'));
						})
						.fail((t) => {
							button.prop('disabled', false);
							self.fail(t);
						});
				});

				container.on('change', '.js-sqe-assign', function () {
					const select = $(this);
					const step = select.val();
					if (!step) {
						return;
					}
					select.prop('disabled', true);
					self.post(container, { mode: 'assignDocument', document: select.data('document'), step: step })
						.done(() => {
							app.showNotify({ type: 'success', text: 'Dokument przypisany do etapu „' + select.find('option:selected').text() + '”.' });
							self.reload(container, step);
						})
						.fail((t) => {
							select.prop('disabled', false).val('');
							self.fail(t);
						});
				});

				/* Notatki. */
				const note = container.find('.js-sqe-note');
				note.on('input', function () {
					this.style.height = 'auto';
					this.style.height = Math.min(this.scrollHeight + 2, 240) + 'px';
				});
				note.on('keydown', function (e) {
					if (13 === e.which && (e.ctrlKey || e.metaKey)) {
						e.preventDefault();
						container.find('.js-sqe-note-save').trigger('click');
					}
				});
				container.on('click', '.js-sqe-note-save', function () {
					const text = $.trim(note.val());
					if (!text) {
						note.trigger('focus');
						return;
					}
					const button = $(this).prop('disabled', true);
					self.post(container, { mode: 'addNote', step: container.data('step'), note: text })
						.done(() => {
							app.showNotify({ type: 'success', text: 'Notatka dodana (widoczna też w zakładce Komentarze).' });
							self.reload(container, container.data('step'));
						})
						.fail((t) => {
							button.prop('disabled', false);
							self.fail(t);
						});
				});

				/* Okno z podsumowaniem wszystkich danych procesu (ta sama treść co PDF). */
				container.on('click', '.js-sqe-summary', function () {
					self.showSummary(container, $(this));
				});

				/* Zmiana etapu. */
				container.on('click', '.js-sqe-status', function () {
					self.showStatusModal(container, $(this));
				});
			},
			/* Panel „Podobne zapytania z przeszłości” – osobne żądanie, żeby nie spowalniać zakładki. */
			loadSimilar: function (container) {
				const holder = container.find('.js-sqe-similar');
				if (!holder.length) {
					return;
				}
				AppConnector.request({ module: 'SQuoteEnquiries', view: 'Detail', record: container.data('record'), mode: 'showSimilar' })
					.done((html) => holder.html(html))
					.fail(() => holder.find('.c-sqe-card__body').text('Nie udało się wczytać podobnych zapytań.'));
			},
			upload: function (container, files) {
				if (!files || !files.length) {
					return;
				}
				const self = this;
				const drop = container.find('.js-sqe-drop');
				const text = container.find('.js-sqe-drop-text');
				const bar = container.find('.js-sqe-progress');
				const formData = new FormData();
				formData.append('module', 'SQuoteEnquiries');
				formData.append('action', 'Process');
				formData.append('mode', 'upload');
				formData.append('record', container.data('record'));
				formData.append('step', container.data('step'));
				if (typeof csrfMagicName !== 'undefined') {
					formData.append(csrfMagicName, csrfMagicToken);
				}
				$.each(files, function (i, file) {
					formData.append('files[]', file, file.name);
				});
				drop.addClass('is-uploading');
				text.text('Wysyłanie ' + files.length + (1 === files.length ? ' pliku…' : ' plików…'));
				AppConnector.request({
					url: 'index.php',
					type: 'POST',
					data: formData,
					processData: false,
					contentType: false,
					xhr: function () {
						const xhr = new window.XMLHttpRequest();
						xhr.upload.addEventListener('progress', function (e) {
							if (e.lengthComputable) {
								bar.css('width', Math.round((e.loaded / e.total) * 100) + '%');
							}
						});
						return xhr;
					}
				})
					.done((response) => {
						const result = (response && response.result) || {};
						if (result.added && result.added.length) {
							app.showNotify({ type: 'success', text: 'Dodano: ' + result.added.map(self.esc).join(', ') });
						}
						if (result.errors && result.errors.length) {
							app.showNotify({ type: 'error', title: 'Nie dodano części plików', text: result.errors.map(self.esc).join('<br>') });
						}
						self.reload(container, container.data('step'));
					})
					.fail((t) => {
						drop.removeClass('is-uploading');
						text.html('Przeciągnij pliki tutaj lub <u>kliknij, aby wybrać</u>');
						self.fail(t);
					});
			},
			showSummary: function (container, button) {
				button.prop('disabled', true);
				const record = container.data('record');
				const pdfUrl = 'index.php?module=SQuoteEnquiries&action=ProcessPdf&record=' + record;
				AppConnector.request({ module: 'SQuoteEnquiries', view: 'Detail', record: record, mode: 'showProcessSummary' })
					.done((html) => {
						app.showModalHtml({
							class: 'modal-xl',
							header: 'Podsumowanie procesu',
							headerIcon: 'fas fa-clipboard-list',
							bodyClass: 'c-sqe-summary-modal',
							body: '<div style="max-height:72vh;overflow:auto;padding:.25rem .5rem;">' + html + '</div>',
							footer:
								'<a class="btn btn-danger" href="' + pdfUrl + '" download><span class="fas fa-file-pdf mr-2"></span>Pobierz PDF</a>' +
								'<button type="button" class="btn btn-outline-secondary js-sqe-summary-print"><span class="fas fa-print mr-2"></span>Drukuj</button>' +
								'<button type="button" class="btn btn-light" data-dismiss="modal"><span class="fas fa-times mr-2"></span>Zamknij</button>',
							cb: function (modal) {
								modal.find('.js-sqe-summary-print').on('click', function () {
									const win = window.open('', '_blank');
									if (!win) {
										return;
									}
									/* Dokument budowany przez DOM – bez dosłownych znaczników zamykających body/head w kodzie strony
									   (csrf-magic dokleja swój skrypt przed każdym takim znacznikiem i przerwałby ten skrypt). */
									const doc = win.document;
									doc.open();
									doc.write('<!DOCTYPE html>');
									doc.close();
									doc.title = 'Podsumowanie procesu';
									const style = doc.createElement('style');
									style.textContent = 'body{font-family:Arial,Helvetica,sans-serif;margin:24px;}a{color:inherit;text-decoration:none;}.fas{display:none;}';
									doc.head.appendChild(style);
									doc.body.innerHTML = html;
									win.focus();
									setTimeout(() => win.print(), 300);
								});
							}
						});
					})
					.fail((t) => this.fail(t))
					.always(() => button.prop('disabled', false));
			},
			/* Okno potwierdzenia zmiany etapu: notatka (przy anulowaniu wymagana), ostrzeżenie o brakujących punktach. */
			showStatusModal: function (container, button) {
				const self = this;
				const kind = button.data('kind');
				const missing = button.data('missing') || [];
				const isCancel = 'cancel' === kind;
				let header, icon, intro, saveClass, saveText;
				if (isCancel) {
					header = 'Anulowanie zapytania';
					icon = 'fas fa-ban';
					intro = '<div class="alert alert-danger py-2 mb-3"><span class="fas fa-lock mr-1"></span> Po anulowaniu zapytanie zostanie <strong>zablokowane</strong> – nie będzie można go edytować ani wznowić.</div>';
					saveClass = 'btn-danger';
					saveText = 'Anuluj zapytanie';
				} else {
					header = 'prev' === kind ? 'Powrót do etapu' : 'Przejście do kolejnego etapu';
					icon = 'prev' === kind ? 'fas fa-undo-alt' : 'fas fa-arrow-right';
					intro = '<p class="mb-3">Zapytanie przejdzie do etapu <strong>' + self.esc(button.data('label')) + '</strong>.</p>';
					if (missing.length) {
						intro += '<div class="alert alert-warning py-2 mb-3"><strong><span class="fas fa-exclamation-triangle mr-1"></span> Nie wszystkie wymagane punkty są spełnione:</strong><ul class="mb-0 mt-1 pl-3">' +
							missing.map((m) => '<li>' + self.esc(m) + '</li>').join('') + '</ul><div class="mt-1 small">Możesz mimo to przejść dalej.</div></div>';
					}
					saveClass = 'btn-success';
					saveText = 'prev' === kind ? 'Cofnij etap' : (missing.length ? 'Przejdź mimo to' : 'Przejdź dalej');
				}
				app.showModalHtml({
					class: 'modal-md',
					header: header,
					headerIcon: icon,
					body: intro +
						'<label class="u-font-weight-600" for="sqeStatusNote">' + (isCancel ? 'Powód anulowania <span class="text-danger">*</span>' : 'Notatka (opcjonalnie)') + '</label>' +
						'<textarea class="form-control js-sqe-status-note" id="sqeStatusNote" rows="4" maxlength="5000" placeholder="' + (isCancel ? 'Np. klient zrezygnował, wybrał inną ofertę…' : 'Np. ustalenia, które doprowadziły do zmiany etapu') + '"></textarea>' +
						'<div class="small text-muted mt-1">Notatka trafi do etapu procesu i do komentarzy zapytania.</div>',
					footerButtons: [
						{ text: saveText, icon: 'fas fa-check', class: saveClass + ' js-sqe-status-save', data: {} },
						{ text: 'Zamknij', icon: 'fas fa-times', class: 'btn-light', data: { dismiss: 'modal' } }
					],
					cb: function (modal) {
						const textarea = modal.find('.js-sqe-status-note');
						setTimeout(() => textarea.trigger('focus'), 300);
						modal.find('.js-sqe-status-save').on('click', function () {
							const note = $.trim(textarea.val());
							if (isCancel && !note) {
								textarea.addClass('is-invalid').trigger('focus');
								return;
							}
							const save = $(this).prop('disabled', true);
							self.post(container, { mode: 'changeStatus', status: button.data('status'), note: note })
								.done((response) => {
									modal.modal('hide');
									const result = (response && response.result) || {};
									app.showNotify({ type: 'success', text: isCancel ? 'Zapytanie anulowane.' : 'Etap zmieniony: ' + self.esc(result.statusLabel || button.data('label')) });
									/* Pełne przeładowanie – nagłówek rekordu (status, blokada) też musi się odświeżyć. */
									window.location.href = self.url(container, result.step || '');
								})
								.fail((t) => {
									save.prop('disabled', false);
									self.fail(t);
								});
						});
					}
				});
			}
		};
	}
	$(function () {
		$('.js-sqe-process').each(function () {
			window.SQuoteEnquiriesProcess.init($(this));
		});
	});
})(jQuery);
{/literal}
</script>
