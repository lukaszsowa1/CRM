{* Custom: widget „Zapytania ofertowe – kanban” – style, skrypt, nagłówek i treść (Home_QuoteEnquiriesKanban_Dashboard).
   Przeciągnięcie karty do innej kolumny zmienia status (SaveAjax), „+” otwiera szybkie tworzenie z tym statusem. *}
{strip}
	{literal}<style>
		.c-kanban { display: flex; gap: .75rem; height: 100%; overflow-x: auto; overflow-y: hidden; padding: .25rem .25rem .5rem; }
		.c-kanban__col { flex: 1 1 0; min-width: 14rem; display: flex; flex-direction: column; min-height: 0; background: #f6f7f9; border: 1px solid #e4e7ec; border-radius: 10px; transition: background-color .15s, border-color .15s; }
		.c-kanban__col.is-drop-target { background: #eaf2fb; border-color: #1d5fa8; border-style: dashed; }
		.c-kanban__col-head { display: flex; align-items: center; gap: .5rem; padding: .6rem .6rem .5rem .75rem; border-bottom: 1px solid #e4e7ec; }
		.c-kanban__dot { width: .55rem; height: .55rem; border-radius: 50%; flex: none; background: #98a2b3; }
		.c-kanban__col--info .c-kanban__dot { background: #2e78c7; }
		.c-kanban__col--warning .c-kanban__dot { background: #d98a0b; }
		.c-kanban__col--success .c-kanban__dot { background: #12a150; }
		.c-kanban__col--danger .c-kanban__dot { background: #d92d20; }
		.c-kanban__col-title { font-weight: 600; color: #1d2433; font-size: .875rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.c-kanban__count { font-size: .75rem; color: #5b6474; background: #fff; border: 1px solid #e4e7ec; border-radius: 999px; padding: 0 .45rem; line-height: 1.3rem; }
		.c-kanban__add { margin-left: auto; border: 0; background: transparent; color: #5b6474; border-radius: 6px; width: 1.75rem; height: 1.75rem; line-height: 1; padding: 0; }
		.c-kanban__add:hover, .c-kanban__add:focus { background: #fff; color: #1d2433; }
		.c-kanban__list { flex: 1 1 auto; min-height: 3rem; overflow-y: auto; list-style: none; margin: 0; padding: .5rem; display: flex; flex-direction: column; gap: .5rem; }
		.c-kanban__card { position: relative; background: #fff; border: 1px solid #e4e7ec; border-radius: 8px; padding: .55rem .65rem; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
		.c-kanban__card[draggable="true"] { cursor: grab; }
		.c-kanban__card[draggable="true"]:hover { border-color: #d0d5dd; box-shadow: 0 4px 10px -2px rgba(16, 24, 40, .12); }
		.c-kanban__card.is-dragging { opacity: .45; }
		.c-kanban__card.is-saving { opacity: .6; pointer-events: none; }
		.c-kanban__card-title { display: block; font-weight: 600; color: #1d2433; font-size: .85rem; line-height: 1.3; word-break: break-word; }
		.c-kanban__card-title:hover { color: #01374d; text-decoration: underline; }
		.c-kanban__card-meta { display: flex; align-items: center; gap: .4rem; margin-top: .4rem; font-size: .75rem; color: #5b6474; min-width: 0; }
		.c-kanban__card-meta > span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.c-kanban__account { display: block; margin-top: .15rem; font-size: .78rem; color: #344054; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.c-kanban__lock { flex: none; color: #98a2b3; overflow: visible !important; }
		.c-kanban__avatar { flex: none; margin-left: auto; width: 1.5rem; height: 1.5rem; border-radius: 50%; background: #e5eef2; color: #01374d; font-size: .65rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
		.c-kanban__empty { color: #98a2b3; font-size: .8rem; text-align: center; padding: .75rem .25rem; border: 1px dashed #d0d5dd; border-radius: 8px; }
		.c-kanban__list > .c-kanban__card ~ .c-kanban__empty { display: none; }
		.c-kanban__more { display: block; padding: .4rem .75rem .6rem; font-size: .78rem; }
		.c-kanban-message { color: #5b6474; padding: 1rem; }
	</style>
	<script type="text/javascript">
		YetiForce_Widget_Js('YetiForce_QuoteEnquiriesKanban_Widget_Js', {}, {
			/** Wysokość treści = wysokość widgetu minus nagłówek; przewijanie natywne w kolumnach (bez perfect-scrollbar). */
			loadScrollbar: function () {
				const widget = this.getContainer();
				const content = widget.find('.dashboardWidgetContent');
				if (!content.length) {
					return;
				}
				const height = widget.innerHeight() - widget.find('.dashboardWidgetHeader').outerHeight();
				content.css({ height: height + 'px', 'max-height': height + 'px', overflow: 'hidden' });
			},
			postLoadWidget: function () {
				this._super();
				this.registerKanban();
			},
			/** Obsługa zdarzeń delegowana na kontener widgetu – działa też po odświeżeniu treści. */
			registerKanban: function () {
				const container = this.getContainer();
				let dragged = null;
				container.on('dragstart', '.js-kanban-card[draggable="true"]', (e) => {
					dragged = $(e.currentTarget);
					e.originalEvent.dataTransfer.effectAllowed = 'move';
					e.originalEvent.dataTransfer.setData('text/plain', dragged.data('id'));
					setTimeout(() => dragged && dragged.addClass('is-dragging'), 0);
				});
				container.on('dragend', '.js-kanban-card', () => {
					if (dragged) {
						dragged.removeClass('is-dragging');
					}
					dragged = null;
					container.find('.js-kanban-column').removeClass('is-drop-target');
				});
				container.on('dragover', '.js-kanban-column', (e) => {
					if (!dragged) {
						return;
					}
					const column = $(e.currentTarget);
					if (column.is(dragged.closest('.js-kanban-column'))) {
						return;
					}
					e.preventDefault();
					e.originalEvent.dataTransfer.dropEffect = 'move';
					column.addClass('is-drop-target');
				});
				container.on('dragleave', '.js-kanban-column', (e) => {
					if (!e.currentTarget.contains(e.originalEvent.relatedTarget)) {
						$(e.currentTarget).removeClass('is-drop-target');
					}
				});
				container.on('drop', '.js-kanban-column', (e) => {
					e.preventDefault();
					const column = $(e.currentTarget).removeClass('is-drop-target');
					if (!dragged) {
						return;
					}
					const card = dragged;
					const source = card.closest('.js-kanban-column');
					if (column.is(source)) {
						return;
					}
					this.showMoveModal(card, source, column);
				});
				container.on('click', '.js-kanban-add', (e) => {
					const button = $(e.currentTarget);
					const data = {};
					data[button.data('field')] = button.data('status');
					App.Components.QuickCreate.createRecord(button.data('module'), {
						data: data,
						noCache: true,
						callbackFunction: () => {
							this.refreshWidget();
						}
					});
				});
			},
			/** Okno „Zmiana statusu” z polem Uwagi; karta przesuwa się dopiero po „Zapisz”, „Anuluj” nic nie zmienia. */
			showMoveModal: function (card, source, target) {
				const esc = (text) => $('<div></div>').text(String(text)).html();
				app.showModalHtml({
					class: 'modal-md',
					header: 'Zmiana statusu',
					headerIcon: 'ti ti-arrows-exchange',
					bodyClass: '',
					body:
						'<p class="mb-2"><strong>' + esc(card.find('.c-kanban__card-title').text()) + '</strong></p>' +
						'<p class="mb-3 text-muted">' + esc(source.data('label')) + ' <span class="ti ti-arrow-right mx-1"></span> ' + esc(target.data('label')) + '</p>' +
						'<label class="u-font-weight-600" for="kanbanNote">Uwagi</label>' +
						'<textarea class="form-control js-kanban-note" id="kanbanNote" rows="4" placeholder="Opcjonalnie – zostanie dopisane do pola Uwagi zapytania"></textarea>',
					footerButtons: [
						{ text: 'Zapisz', icon: 'ti ti-check', class: 'btn-success js-kanban-note-save', data: {} },
						{ text: 'Anuluj', icon: 'ti ti-x', class: 'btn-danger', data: { dismiss: 'modal' } }
					],
					cb: (modal) => {
						const textarea = modal.find('.js-kanban-note');
						setTimeout(() => textarea.trigger('focus'), 300);
						modal.find('.js-kanban-note-save').on('click', (e) => {
							$(e.currentTarget).prop('disabled', true);
							this.moveCard(card, source, target, textarea.val());
							modal.modal('hide');
						});
					}
				});
			},
			/** Przeniesienie karty i zapis statusu (+ uwagi); przy błędzie karta wraca na miejsce. */
			moveCard: function (card, source, target, note) {
				const placeholder = $('<span class="d-none"></span>').insertAfter(card);
				target.find('.js-kanban-list').prepend(card);
				this.updateCount(source, -1);
				this.updateCount(target, 1);
				card.addClass('is-saving');
				const revert = () => {
					placeholder.replaceWith(card);
					this.updateCount(source, 1);
					this.updateCount(target, -1);
				};
				AppConnector.request({
					module: 'Home',
					action: 'QuoteEnquiriesKanban',
					record: card.data('id'),
					status: target.data('status'),
					note: note || ''
				})
					.done((response) => {
						if (response && response.success) {
							placeholder.remove();
							app.showNotify({
								type: 'success',
								text: 'Status zmieniony: ' + target.data('label') + (response.result && response.result.noteSaved ? ' (dodano uwagę)' : '')
							});
						} else {
							revert();
						}
					})
					.fail((textStatus) => {
						revert();
						app.showNotify({
							type: 'error',
							textTrusted: false,
							title: app.vtranslate('JS_ERROR'),
							text: typeof textStatus === 'string' ? textStatus : ''
						});
					})
					.always(() => {
						card.removeClass('is-saving');
					});
			},
			updateCount: function (column, delta) {
				const counter = column.find('.js-kanban-count');
				counter.text(Math.max(0, parseInt(counter.text(), 10) + delta));
			}
		});
	</script>{/literal}
	<div class="dashboardWidgetHeader c-demo-widget__header">
		<div class="d-flex flex-row flex-nowrap no-gutters justify-content-between align-items-start">
			<div class="c-demo-min0">
				{include file=\App\Layout::getTemplatePath('dashboards/WidgetHeaderTitle.tpl', $MODULE_NAME)}
				<div class="c-demo-widget__subtitle text-truncate">
					Przeciągnij kartę do innej kolumny, aby zmienić status
				</div>
			</div>
			{include file=\App\Layout::getTemplatePath('dashboards/WidgetHeaderButtons.tpl', $MODULE_NAME)}
		</div>
	</div>
	<div class="dashboardWidgetContent">
		{include file=\App\Layout::getTemplatePath('dashboards/QuoteEnquiriesKanbanContents.tpl', $MODULE_NAME)}
	</div>
{/strip}
