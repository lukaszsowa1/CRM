{* Custom: treść okna „Konfiguracja pulpitów” (Home_DashboardSyncModal_View).
   Sekcja „Układy”: podgląd każdego układu jako siatka 12 kolumn (jak na pulpicie) – kafelek ma szerokość w
   i wysokość h z custom/config/dashboards.php. Sekcja „Role”: który układ dostaje każda rola i czy wymaga zapisu. *}
{strip}
	{assign var=STATUS_LABELS value=[
		'ok' => ['Zgodny', 'success'],
		'update' => ['Do aktualizacji', 'warning'],
		'remove' => ['Do usunięcia', 'danger'],
		'none' => ['Bez układu', 'neutral']
	]}
	<div class="modal-body c-dsync js-dashboard-sync-modal" data-changes="{$RESULT['changes']}" data-error="{if $ERROR}1{else}0{/if}" data-js="container">
		{if $ERROR}
			<div class="alert alert-danger mb-0">
				<strong>Błąd w konfiguracji:</strong> {\App\Purifier::encodeHtml($ERROR)}
				<div class="small mt-1">Popraw plik custom/config/dashboards.php – synchronizacja jest zablokowana.</div>
			</div>
		{else}
			<div class="c-dsync__summary">
				<span class="c-demo-pill c-demo-pill--{if $RESULT['changes']}warning{else}success{/if}">
					{if $RESULT['changes']}Zmiany do zapisania: {$RESULT['changes']}{else}Wszystkie role zgodne z konfiguracją{/if}
				</span>
				<span class="c-dsync__hint">Źródło: custom/config/dashboards.php · role bez układu mają pusty pulpit</span>
			</div>
			{if $RESULT['lines']}
				<ul class="c-dsync__changes">
					{foreach from=$RESULT['lines'] item=LINE}
						<li>{\App\Purifier::encodeHtml($LINE)}</li>
					{/foreach}
				</ul>
			{/if}

			<h6 class="c-dsync__section">Układy</h6>
			{foreach from=$RESULT['layouts'] key=LAYOUT_NAME item=LAYOUT}
				<section class="c-dsync__layout-card">
					<header class="c-dsync__layout-head">
						<span class="ti ti-layout-dashboard c-dsync__layout-icon" aria-hidden="true"></span>
						<span class="c-dsync__layout">{\App\Purifier::encodeHtml($LAYOUT_NAME)}</span>
						<span class="c-dsync__muted">
							{if $LAYOUT['roles']}
								Role: {\App\Purifier::encodeHtml(implode(', ', $LAYOUT['roles']))}
							{else}
								nieprzypisany do żadnej roli
							{/if}
						</span>
					</header>
					{if $LAYOUT['widgets']}
						<div class="c-dsync__grid" aria-label="Podgląd układu {\App\Purifier::encodeHtml($LAYOUT_NAME)}">
							{foreach from=$LAYOUT['widgets'] item=W}
								<div class="c-dsync__tile" style="grid-column: span {$W['w']}; grid-row: span {$W['h']};">
									<div class="c-dsync__tile-head">
										<span class="{\App\Purifier::encodeHtml($W['icon'])} c-dsync__tile-icon" aria-hidden="true"></span>
										<span class="c-dsync__tile-title">{\App\Purifier::encodeHtml($W['title'])}</span>
										<span class="c-dsync__chip" title="szerokość × wysokość (siatka 12 kolumn)">{$W['size']}</span>
									</div>
									<div class="c-dsync__tile-type">{\App\Purifier::encodeHtml($W['description'])}</div>
									{foreach from=$W['details'] item=DETAIL}
										<div class="c-dsync__muted">{\App\Purifier::encodeHtml($DETAIL)}</div>
									{/foreach}
									<div class="c-dsync__tile-code">{\App\Purifier::encodeHtml($W['widget'])}</div>
								</div>
							{/foreach}
						</div>
					{else}
						<div class="c-dsync__muted">Układ bez widgetów.</div>
					{/if}
				</section>
			{foreachelse}
				<div class="c-dsync__muted mb-3">Brak zdefiniowanych układów.</div>
			{/foreach}

			<h6 class="c-dsync__section">Role</h6>
			<table class="c-dsync__table">
				<thead>
					<tr>
						<th>Zakładka</th>
						<th>Rola</th>
						<th>Układ</th>
						<th>Widgety</th>
						<th class="text-right">Stan</th>
					</tr>
				</thead>
				<tbody>
					{foreach from=$RESULT['roles'] item=ROLE}
						<tr class="{if 'none' === $ROLE['status']}c-dsync__row--muted{/if}">
							<td class="c-dsync__muted">{\App\Purifier::encodeHtml($ROLE['tab'])}</td>
							<td class="c-dsync__role">
								<span style="padding-left: {$ROLE['depth'] * 0.875}rem">
									{if $ROLE['depth']}<span class="c-dsync__branch" aria-hidden="true">└</span>{/if}
									<span class="c-dsync__role-name">{\App\Purifier::encodeHtml($ROLE['roleName'])}</span>
								</span>
							</td>
							<td>
								{if $ROLE['layout']}
									<span class="c-dsync__layout">{\App\Purifier::encodeHtml($ROLE['layout'])}</span>
									<span class="c-dsync__muted"> · {\App\Purifier::encodeHtml($ROLE['source'])}</span>
								{else}
									<span class="c-dsync__muted">{\App\Purifier::encodeHtml($ROLE['source'])}</span>
								{/if}
							</td>
							<td>
								{if $ROLE['widgets']}
									{count($ROLE['widgets'])}
								{elseif $ROLE['current']}
									<span class="c-dsync__muted">obecnie {$ROLE['current']} – zostaną usunięte</span>
								{else}
									<span class="c-dsync__muted">—</span>
								{/if}
							</td>
							<td class="text-right">
								<span class="c-demo-pill c-demo-pill--{$STATUS_LABELS[$ROLE['status']][1]}">{$STATUS_LABELS[$ROLE['status']][0]}</span>
							</td>
						</tr>
					{/foreach}
				</tbody>
			</table>
		{/if}
	</div>
{/strip}
