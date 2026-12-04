/* Custom: okno „Konfiguracja pulpitów” – przycisk „Synchronizuj” zapisuje układy z custom/config/dashboards.php. */
'use strict';

window.Home_DashboardSyncModal_JS = class {
	/**
	 * Rejestracja zdarzeń okna.
	 * @param {jQuery} modalContainer
	 */
	registerEvents(modalContainer) {
		const body = modalContainer.find('.js-dashboard-sync-modal');
		const saveButton = modalContainer.find('.js-modal__save');
		const escape = (text) => $('<div>').text(text).html();
		if (body.data('error') || !body.data('changes')) {
			saveButton.prop('disabled', true).attr('title', body.data('error') ? 'Błąd w konfiguracji' : 'Brak zmian do zapisania');
		}
		saveButton.on('click', (e) => {
			e.preventDefault();
			saveButton.prop('disabled', true);
			const progress = $.progressIndicator({ blockInfo: { enabled: true } });
			AppConnector.request({ module: 'Home', action: 'DashboardSync', mode: 'apply' })
				.done((response) => {
					progress.progressIndicator({ mode: 'hide' });
					if (!response.success) {
						saveButton.prop('disabled', false);
						app.showNotify({ type: 'error', title: 'Synchronizacja pulpitów', text: escape(response.error ? response.error.message : '') });
						return;
					}
					app.showNotify({ type: 'success', title: 'Synchronizacja pulpitów', text: escape(response.result.summary) });
					app.hideModalWindow();
					window.location.reload();
				})
				.fail((textStatus) => {
					progress.progressIndicator({ mode: 'hide' });
					saveButton.prop('disabled', false);
					app.showNotify({ type: 'error', title: 'Synchronizacja pulpitów', text: escape(textStatus || 'Błąd połączenia') });
				});
		});
	}
};
