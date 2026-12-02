{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Settings-KSeF-ListView-CustomHeader -->
	{if !\App\YetiForce\Register::isRegistered()}
		<div class="alert alert-danger">
			<span class="yfi yfi-yeti-register-alert color-red-600 u-fs-3x mr-4 float-left"></span>
			<h5 class="alert-heading">{\App\Language::translate('LBL_YETIFORCE_NOT_REGISTRATION_TITLE',$QUALIFIED_MODULE)}</h5>
			{\App\Language::translate('LBL_YETIFORCE_NOT_REGISTRATION_DESC',$QUALIFIED_MODULE)}
		</div>
	{/if}
	{if !$KSEF->isActive()}
		<div class="alert alert-danger">
			<span class="mdi mdi-alert-outline mr-2 u-fs-3x float-left"></span>
			{\App\Language::translateArgs('LBL_FUNCTIONALITY_HAS_NOT_YET_BEEN_ACTIVATED', $QUALIFIED_MODULE, 'KSeF')}
		</div>
	{/if}
	<!-- /tpl-Settings-KSeF-ListView-CustomHeader -->
{/strip}
