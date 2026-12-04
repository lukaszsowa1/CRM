{* Custom: widget „Wiszące zapytania” (Home_StaleEnquiries_Dashboard) – „Przypomnij” wysyła powiadomienie opiekunowi *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Widget_Js('YetiForce_StaleEnquiries_Widget_Js', {}, {
			postLoadWidget: function () {
				this._super();
				this.getContainer().on('click', '.js-stale-remind', (e) => {
					const button = $(e.currentTarget).prop('disabled', true);
					AppConnector.request({ module: 'Home', action: 'StaleEnquiryRemind', record: button.data('id') })
						.done((response) => {
							if (response && response.success) {
								app.showNotify({ type: 'success', textTrusted: false, text: 'Wysłano przypomnienie: ' + (response.result.owner || '') });
								button.html('<span class="ti ti-check mr-1" aria-hidden="true"></span>Wysłano');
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
