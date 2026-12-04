{* Custom: treść przykładowego widgetu z tabelką *}
{strip}
	<table class="c-demo-table">
		<thead>
			<tr>
				<th>Kontrahent</th>
				<th>Etap</th>
				<th class="text-right">Wartość</th>
				<th class="text-right">Termin</th>
			</tr>
		</thead>
		<tbody>
			{foreach from=$ROWS item=ROW}
				<tr>
					<td>
						<div class="d-flex align-items-center">
							<span class="c-demo-avatar" aria-hidden="true">{\App\Purifier::encodeHtml($ROW['initials'])}</span>
							<div class="c-demo-min0">
								<div class="c-demo-table__name text-truncate">{\App\Purifier::encodeHtml($ROW['name'])}</div>
								<div class="c-demo-table__sub text-truncate">{\App\Purifier::encodeHtml($ROW['topic'])}</div>
							</div>
						</div>
					</td>
					<td><span class="c-demo-pill c-demo-pill--{$ROW['stageClass']}">{\App\Purifier::encodeHtml($ROW['stage'])}</span></td>
					<td class="text-right text-nowrap c-demo-table__value">{$ROW['valueDisplay']}</td>
					<td class="text-right text-nowrap c-demo-table__sub">{$ROW['date']}</td>
				</tr>
			{/foreach}
		</tbody>
	</table>
{/strip}
