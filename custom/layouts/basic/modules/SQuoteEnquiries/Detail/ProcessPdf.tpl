{* Custom: treść PDF „Podsumowanie procesu zapytania” (SQuoteEnquiries_ProcessPdf_Action, dane: SQuoteEnquiries_Process_Model::getSummary()).
   Biblioteka YetiForcePDF obsługuje uproszczony CSS – układ oparty na tabelach, style inline.
   Ten sam szablon służy do okna „Podsumowanie” w zakładce Proces (SQuoteEnquiries_Detail_View::showProcessSummary):
   MODAL = true → font interfejsu, większa skala i odnośniki do rekordów/dokumentów. *}
{if empty($MODAL)}{assign var=MODAL value=false}{/if}
{strip}
<div style="{if $MODAL}font-size:8.5px;zoom:1.45;{else}font-family:'DejaVu Sans';font-size:8.5px;{/if}color:#1d2433;">
	{* ===== Nagłówek ===== *}
	<table style="width:100%;border-collapse:collapse;">
		<tr>
			<td style="width:65%;vertical-align:top;">
				<div style="font-size:7.5px;color:#667085;text-transform:uppercase;letter-spacing:1px;">Podsumowanie procesu zapytania ofertowego</div>
				<div style="font-size:16px;font-weight:bold;margin-top:3px;">{\App\Purifier::encodeHtml($S['subject'])}</div>
				<div style="font-size:9px;color:#475467;margin-top:2px;">{\App\Purifier::encodeHtml($S['number'])}{if $S['account']} · {\App\Purifier::encodeHtml($S['account']['label'])}{/if}</div>
			</td>
			<td style="width:35%;vertical-align:top;text-align:right;">
				{if $S['company']}<div style="font-weight:bold;font-size:9px;">{\App\Purifier::encodeHtml($S['company'])}</div>{/if}
				<div style="color:#667085;font-size:7.5px;margin-top:2px;">Wygenerowano: {$S['generatedAt']}</div>
				<div style="color:#667085;font-size:7.5px;">przez: {\App\Purifier::encodeHtml($S['generatedBy'])}</div>
			</td>
		</tr>
	</table>
	<div style="border-bottom:2px solid {if $S['cancelled']}#d92d20{elseif $S['completed']}#12a150{else}#2e78c7{/if};margin:8px 0 10px;"></div>

	{* ===== Kluczowe informacje ===== *}
	<table style="width:100%;border-collapse:collapse;">
		<tr>
			<td style="width:25%;padding:6px 8px;background-color:#f6f7f9;border:1px solid #e4e7ec;">
				<div style="font-size:6.5px;color:#667085;text-transform:uppercase;">Status</div>
				<div style="font-size:10px;font-weight:bold;color:{if $S['cancelled']}#d92d20{elseif $S['completed']}#12a150{else}#1d2433{/if};">{\App\Purifier::encodeHtml($S['statusLabel'])}</div>
			</td>
			<td style="width:25%;padding:6px 8px;background-color:#f6f7f9;border:1px solid #e4e7ec;">
				<div style="font-size:6.5px;color:#667085;text-transform:uppercase;">Czas procesu</div>
				<div style="font-size:10px;font-weight:bold;">{$S['totalDuration']}</div>
			</td>
			<td style="width:25%;padding:6px 8px;background-color:#f6f7f9;border:1px solid #e4e7ec;">
				<div style="font-size:6.5px;color:#667085;text-transform:uppercase;">Realizacja listy kontrolnej</div>
				<div style="font-size:10px;font-weight:bold;">{$S['checklistPercent']}% <span style="font-size:7px;font-weight:normal;color:#667085;">({$S['checklistDone']} z {$S['checklistCount']} pkt)</span></div>
			</td>
			<td style="width:25%;padding:6px 8px;background-color:#f6f7f9;border:1px solid #e4e7ec;">
				<div style="font-size:6.5px;color:#667085;text-transform:uppercase;">Opiekun</div>
				<div style="font-size:10px;font-weight:bold;">{\App\Purifier::encodeHtml($S['owner'])}</div>
			</td>
		</tr>
	</table>
	<table style="width:100%;border-collapse:collapse;margin-top:8px;">
		<tr>
			<td style="width:18%;padding:2px 0;color:#667085;">Kontrahent</td>
			<td style="width:32%;padding:2px 0;font-weight:bold;">{if $S['account']}{if $MODAL}<a href="{$S['account']['url']}">{\App\Purifier::encodeHtml($S['account']['label'])}</a>{else}{\App\Purifier::encodeHtml($S['account']['label'])}{/if}{else}—{/if}</td>
			<td style="width:18%;padding:2px 0;color:#667085;">Utworzono</td>
			<td style="width:32%;padding:2px 0;font-weight:bold;">{$S['createdTime']}</td>
		</tr>
		<tr>
			<td style="padding:2px 0;color:#667085;">Szansa sprzedaży</td>
			<td style="padding:2px 0;font-weight:bold;">{if $S['salesProcess']}{if $MODAL}<a href="{$S['salesProcess']['url']}">{\App\Purifier::encodeHtml($S['salesProcess']['label'])}</a>{else}{\App\Purifier::encodeHtml($S['salesProcess']['label'])}{/if}{else}—{/if}</td>
			<td style="padding:2px 0;color:#667085;">{if $S['cancelled']}Anulowano{else}Kategoria{/if}</td>
			<td style="padding:2px 0;font-weight:bold;">{if $S['cancelled']}{$S['cancelledAt']}{elseif $S['category']}{\App\Purifier::encodeHtml($S['category'])}{else}—{/if}</td>
		</tr>
	</table>
	{if $S['description']}
		<div style="margin-top:8px;padding:6px 8px;border-left:3px solid #2e78c7;background-color:#f5f9ff;">
			<div style="font-size:6.5px;color:#667085;text-transform:uppercase;margin-bottom:2px;">Potrzeby klienta</div>
			{nl2br(\App\Purifier::encodeHtml(\App\TextUtils::textTruncate($S['description'], 1500)))}
		</div>
	{/if}

	{* ===== Przebieg etapów ===== *}
	<div style="font-size:11px;font-weight:bold;margin:14px 0 5px;">Przebieg procesu</div>
	<table style="width:100%;border-collapse:collapse;">
		<thead>
			<tr>
				<th style="text-align:left;padding:4px 6px;background-color:#1d2433;color:#ffffff;font-size:7.5px;width:6%;">#</th>
				<th style="text-align:left;padding:4px 6px;background-color:#1d2433;color:#ffffff;font-size:7.5px;width:32%;">Etap</th>
				<th style="text-align:left;padding:4px 6px;background-color:#1d2433;color:#ffffff;font-size:7.5px;width:16%;">Stan</th>
				<th style="text-align:left;padding:4px 6px;background-color:#1d2433;color:#ffffff;font-size:7.5px;width:18%;">Rozpoczęty</th>
				<th style="text-align:left;padding:4px 6px;background-color:#1d2433;color:#ffffff;font-size:7.5px;width:12%;">Czas</th>
				<th style="text-align:right;padding:4px 6px;background-color:#1d2433;color:#ffffff;font-size:7.5px;width:16%;">Lista kontrolna</th>
			</tr>
		</thead>
		<tbody>
			{foreach from=$S['steps'] item=ST}
				<tr>
					<td style="padding:4px 6px;border-bottom:1px solid #e4e7ec;">{$ST['index']}</td>
					<td style="padding:4px 6px;border-bottom:1px solid #e4e7ec;font-weight:bold;">{\App\Purifier::encodeHtml($ST['label'])}</td>
					<td style="padding:4px 6px;border-bottom:1px solid #e4e7ec;color:{if $ST['state'] eq 'done'}#12a150{elseif $ST['state'] eq 'stopped'}#d92d20{elseif $ST['state'] eq 'active'}#2e78c7{else}#98a2b3{/if};">
						{if $ST['state'] eq 'done'}zakończony{elseif $ST['state'] eq 'active'}w toku{elseif $ST['state'] eq 'stopped'}przerwany{elseif $ST['state'] eq 'skipped'}pominięty{else}nierozpoczęty{/if}
					</td>
					<td style="padding:4px 6px;border-bottom:1px solid #e4e7ec;">{if $ST['enteredAt']}{$ST['enteredAt']}{else}—{/if}</td>
					<td style="padding:4px 6px;border-bottom:1px solid #e4e7ec;">{if $ST['duration']}{$ST['duration']}{else}—{/if}</td>
					<td style="padding:4px 6px;border-bottom:1px solid #e4e7ec;text-align:right;">{$ST['done']} / {$ST['count']}</td>
				</tr>
			{/foreach}
		</tbody>
	</table>

	{* ===== Szczegóły etapów ===== *}
	{foreach from=$S['steps'] item=ST}
		<div style="margin-top:14px;">
			<table style="width:100%;border-collapse:collapse;">
				<tr>
					<td style="padding:5px 8px;background-color:{$ST['color']};color:#ffffff;font-size:10px;font-weight:bold;">Etap {$ST['index']}. {\App\Purifier::encodeHtml($ST['label'])}</td>
					<td style="padding:5px 8px;background-color:{$ST['color']};color:#ffffff;font-size:7.5px;text-align:right;">status „{\App\Purifier::encodeHtml($ST['statusLabel'])}”{if $ST['enteredAt']} · od {$ST['enteredAt']}{/if}{if $ST['duration']} · {$ST['duration']}{/if}</td>
				</tr>
			</table>

			<table style="width:100%;border-collapse:collapse;">
				{foreach from=$ST['checks'] item=C}
					<tr>
						<td style="width:5%;padding:3px 6px;border-bottom:1px solid #f0f1f4;font-weight:bold;color:{if $C['done']}#12a150{else}#d92d20{/if};">{if $C['done']}✓{else}✗{/if}</td>
						<td style="width:45%;padding:3px 6px;border-bottom:1px solid #f0f1f4;">{\App\Purifier::encodeHtml($C['label'])}{if $C['required']} <span style="color:#b42318;font-size:6.5px;">(wymagane)</span>{/if}</td>
						<td style="width:50%;padding:3px 6px;border-bottom:1px solid #f0f1f4;color:#667085;">{\App\Purifier::encodeHtml($C['detail'])}</td>
					</tr>
				{/foreach}
				{foreach from=$ST['tasks'] item=T}
					<tr>
						<td style="width:5%;padding:3px 6px;border-bottom:1px solid #f0f1f4;font-weight:bold;color:{if $T['done']}#12a150{else}#d92d20{/if};">{if $T['done']}✓{else}✗{/if}</td>
						<td style="width:45%;padding:3px 6px;border-bottom:1px solid #f0f1f4;">{\App\Purifier::encodeHtml($T['label'])}</td>
						<td style="width:50%;padding:3px 6px;border-bottom:1px solid #f0f1f4;color:#667085;">{if $T['done']}{\App\Purifier::encodeHtml($T['detail'])}{else}niewykonane{/if}</td>
					</tr>
				{/foreach}
			</table>

			<div style="margin-top:6px;font-size:7px;font-weight:bold;color:#475467;text-transform:uppercase;">Dokumenty ({count($ST['documents'])})</div>
			{if $ST['documents']}
				<table style="width:100%;border-collapse:collapse;margin-top:2px;">
					{foreach from=$ST['documents'] item=D}
						<tr>
							<td style="width:45%;padding:2px 6px;border-bottom:1px solid #f0f1f4;font-weight:bold;">{if $MODAL}<a href="{$D['url']}">{\App\Purifier::encodeHtml($D['title'])}</a>{if $D['download'] && $D['isFile']} <a href="{\App\Purifier::encodeHtml($D['download'])}" title="Pobierz"><span class="fas fa-download"></span></a>{/if}{else}{\App\Purifier::encodeHtml($D['title'])}{/if}</td>
							<td style="width:30%;padding:2px 6px;border-bottom:1px solid #f0f1f4;color:#667085;">{\App\Purifier::encodeHtml($D['filename'])}{if $D['size']} ({$D['size']}){/if}</td>
							<td style="width:25%;padding:2px 6px;border-bottom:1px solid #f0f1f4;color:#667085;text-align:right;">{\App\Purifier::encodeHtml($D['addedBy'])}, {$D['addedAt']}</td>
						</tr>
					{/foreach}
				</table>
			{else}
				<div style="color:#98a2b3;padding:2px 6px;">brak</div>
			{/if}

			<div style="margin-top:6px;font-size:7px;font-weight:bold;color:#475467;text-transform:uppercase;">Notatki ({count($ST['notes'])})</div>
			{if $ST['notes']}
				{foreach from=$ST['notes'] item=N}
					<div style="margin-top:3px;padding:4px 6px;background-color:#f6f7f9;border-left:2px solid #c9d2dd;">
						<div style="font-size:7px;color:#667085;">{\App\Purifier::encodeHtml($N['user'])} · {$N['time']}</div>
						<div>{nl2br(\App\Purifier::encodeHtml($N['text']))}</div>
					</div>
				{/foreach}
			{else}
				<div style="color:#98a2b3;padding:2px 6px;">brak</div>
			{/if}
		</div>
	{/foreach}

	{* ===== Łańcuch sprzedaży ===== *}
	<div style="font-size:11px;font-weight:bold;margin:16px 0 5px;">Dokumenty sprzedaży</div>
	<table style="width:100%;border-collapse:collapse;">
		<thead>
			<tr>
				<th style="text-align:left;padding:4px 6px;background-color:#1d2433;color:#ffffff;font-size:7.5px;width:20%;">Rodzaj</th>
				<th style="text-align:left;padding:4px 6px;background-color:#1d2433;color:#ffffff;font-size:7.5px;width:40%;">Rekord</th>
				<th style="text-align:left;padding:4px 6px;background-color:#1d2433;color:#ffffff;font-size:7.5px;width:20%;">Status</th>
				<th style="text-align:right;padding:4px 6px;background-color:#1d2433;color:#ffffff;font-size:7.5px;width:20%;">Wartość brutto</th>
			</tr>
		</thead>
		<tbody>
			{foreach from=$S['allChains'] key=LEVEL item=ROWS}
				{foreach from=$ROWS item=R}
					<tr>
						<td style="padding:3px 6px;border-bottom:1px solid #e4e7ec;color:#667085;">{\App\Purifier::encodeHtml($S['chainLabels'][$LEVEL])}</td>
						<td style="padding:3px 6px;border-bottom:1px solid #e4e7ec;font-weight:bold;">{if $MODAL}<a href="{$R['url']}">{\App\Purifier::encodeHtml($R['label'])}</a>{else}{\App\Purifier::encodeHtml($R['label'])}{/if}</td>
						<td style="padding:3px 6px;border-bottom:1px solid #e4e7ec;">{\App\Purifier::encodeHtml($R['statusLabel'])}</td>
						<td style="padding:3px 6px;border-bottom:1px solid #e4e7ec;text-align:right;">{if $R['sum']}{$R['sum']}{else}—{/if}</td>
					</tr>
				{foreachelse}
					<tr>
						<td style="padding:3px 6px;border-bottom:1px solid #e4e7ec;color:#667085;">{\App\Purifier::encodeHtml($S['chainLabels'][$LEVEL])}</td>
						<td style="padding:3px 6px;border-bottom:1px solid #e4e7ec;color:#98a2b3;" colspan="3">brak</td>
					</tr>
				{/foreach}
			{/foreach}
		</tbody>
	</table>
</div>
{/strip}
