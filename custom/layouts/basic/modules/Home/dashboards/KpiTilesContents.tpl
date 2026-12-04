{* Custom: treść widgetu „Kluczowe liczby” – kafelki (SPARK to SVG generowany w Home_KpiTiles_Dashboard) *}
{strip}
	<div class="c-kpi">
		{foreach from=$TILES item=TILE}
			<div class="c-kpi__tile">
				<span class="c-kpi__label">{\App\Purifier::encodeHtml($TILE['label'])}</span>
				<span class="c-kpi__value">{\App\Purifier::encodeHtml($TILE['value'])}</span>
				<span class="c-kpi__change{if $TILE['direction']} c-kpi__change--{$TILE['direction']}{/if}">
					{\App\Purifier::encodeHtml($TILE['change'])} <span class="c-kpi__cmp">{\App\Purifier::encodeHtml($TILE['compare'])}</span>
				</span>
				{$TILE['spark']}
			</div>
		{/foreach}
	</div>
{/strip}
