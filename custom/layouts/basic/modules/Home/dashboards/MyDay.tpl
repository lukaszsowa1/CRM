{* Custom: widget „Mój dzień” (Home_MyDay_Dashboard) – przycisk ✓ oznacza zadanie/spotkanie jako wykonane *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Widget_Js('YetiForce_MyDay_Widget_Js', {}, {
			postLoadWidget: function () {
				this._super();
				this.getContainer().on('click', '.js-myday-done', (e) => {
					const button = $(e.currentTarget).prop('disabled', true);
					AppConnector.request({ module: 'Calendar', action: 'SaveAjax', record: button.data('id'), field: 'activitystatus', value: 'PLL_COMPLETED' })
						.done((response) => {
							if (response && response.success) {
								app.showNotify({ type: 'success', text: 'Oznaczono jako wykonane' });
								this.refreshWidget();
							} else {
								button.prop('disabled', false);
							}
						})
						.fail(() => button.prop('disabled', false));
				});
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/AnalyticsHeader.tpl', $MODULE_NAME)}
{/strip}
