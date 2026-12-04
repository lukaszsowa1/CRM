{* Custom: treść widgetu „Zapytania ofertowe – kanban” – kolumny statusów z kartami rekordów *}
{strip}
	{if !$PERMITTED}
		<div class="c-kanban-message">{\App\Language::translate('LBL_PERMISSION_DENIED')}</div>
	{elseif !$BOARD}
		<div class="c-kanban-message">Brak dostępnych statusów zapytań ofertowych.</div>
	{else}
		<div class="c-kanban" role="list">
			{foreach from=$BOARD key=STATUS item=COLUMN}
				<section class="c-kanban__col c-kanban__col--{$COLUMN['variant']} js-kanban-column" role="listitem" data-module="{$SOURCE_MODULE}" data-field="{$STATUS_FIELD}" data-status="{\App\Purifier::encodeHtml($STATUS)}" data-label="{\App\Purifier::encodeHtml($COLUMN['label'])}" aria-label="{\App\Purifier::encodeHtml($COLUMN['label'])}">
					<header class="c-kanban__col-head">
						<span class="c-kanban__dot" aria-hidden="true"></span>
						<span class="c-kanban__col-title">{\App\Purifier::encodeHtml($COLUMN['label'])}</span>
						<span class="c-kanban__count js-kanban-count" title="Liczba zapytań">{$COLUMN['total']}</span>
						{if $CAN_CREATE}
							<button type="button" class="c-kanban__add js-kanban-add" data-js="click" data-module="{$SOURCE_MODULE}" data-field="{$STATUS_FIELD}" data-status="{\App\Purifier::encodeHtml($STATUS)}" title="Nowe zapytanie ofertowe – {\App\Purifier::encodeHtml($COLUMN['label'])}">
								<span class="ti ti-plus" aria-hidden="true"></span>
								<span class="sr-only">Nowe zapytanie ofertowe</span>
							</button>
						{/if}
					</header>
					<ul class="c-kanban__list js-kanban-list">
						{foreach from=$COLUMN['cards'] item=CARD}
							<li class="c-kanban__card js-kanban-card" data-id="{$CARD['id']}" draggable="{if $CARD['draggable']}true{else}false{/if}" {if $CARD['locked']}title="Rekord zablokowany – nie można zmienić statusu"{elseif !$CARD['draggable']}title="Brak uprawnień do zmiany statusu"{/if}>
								<a class="c-kanban__card-title" href="{$CARD['url']}" draggable="false">{\App\Purifier::encodeHtml($CARD['subject'])}</a>
								{if $CARD['account']}
									<span class="c-kanban__account"><span class="ti ti-building mr-1" aria-hidden="true"></span>{\App\Purifier::encodeHtml($CARD['account'])}</span>
								{/if}
								<div class="c-kanban__card-meta">
									<span>{\App\Purifier::encodeHtml($CARD['number'])}</span>
									<span>· {$CARD['date']}</span>
									{if $CARD['locked']}
										<span class="ti ti-lock c-kanban__lock" aria-hidden="true"></span>
									{/if}
									<span class="c-kanban__avatar" title="{\App\Purifier::encodeHtml($CARD['owner'])}">{\App\Purifier::encodeHtml($CARD['initials'])}</span>
								</div>
							</li>
						{/foreach}
						<li class="c-kanban__empty">Upuść tutaj</li>
					</ul>
					{if $COLUMN['total'] > count($COLUMN['cards'])}
						<a class="c-kanban__more" href="{$COLUMN['listUrl']}">Pokaż wszystkie ({$COLUMN['total']})<span class="ti ti-arrow-right ml-1" aria-hidden="true"></span></a>
					{/if}
				</section>
			{/foreach}
		</div>
	{/if}
{/strip}
