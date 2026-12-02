/**
 * CUSTOM: "Add record (custom)" button in the Accounts list view.
 * Opens a create modal that contains only mandatory fields (view MandatoryCreateAjax).
 * Loaded by custom/modules/Accounts/views/List.php.
 */
'use strict';

window.Accounts_MandatoryCreate_Js = {
	moduleName: 'Accounts',
	/**
	 * Load the form and show the modal.
	 */
	showModal() {
		const url = `index.php?module=${this.moduleName}&view=MandatoryCreateAjax`;
		const progress = $.progressIndicator({ blockInfo: { enabled: true } });
		// noCache: the QuickCreate form cache is keyed by module name and would mix up both modals
		App.Components.QuickCreate.getForm(url, this.moduleName, { noCache: true })
			.done((html) => {
				progress.progressIndicator({ mode: 'hide' });
				App.Components.QuickCreate.showModal(html, { module: this.moduleName });
				app.registerEventForClockPicker();
			})
			.fail(() => {
				progress.progressIndicator({ mode: 'hide' });
			});
	},
	/**
	 * Register the button click.
	 */
	register() {
		$(document)
			.off('click.mandatoryCreate')
			.on('click.mandatoryCreate', '.js-mandatory-create', (e) => {
				e.preventDefault();
				this.showModal();
			});
	}
};

$(() => {
	Accounts_MandatoryCreate_Js.register();
});
