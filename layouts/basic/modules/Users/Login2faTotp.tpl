{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Users-Login2faTotp -->
	{assign var="MODULE" value='Users'}
	<div class="container">
		<div id="login-area" class="login-area">
			<div class="logo mb-3">
				<img class="logo__img" title="Logo" class="logo" alt="Logo" src="{\App\Layout::getPublicUrl('layouts/resources/Logo/logo')}">
			</div>
			<div id="loginDiv">
				{if !$IS_BLOCKED_IP}
					<form class="login-form" action="index.php?module=Users&action=Login&mode=mfa" method="POST" autocomplete="off">
						{if !empty($MESSAGE)}
							<div class='alert alert-warning'>
								{$MESSAGE}
							</div>
						{/if}
						<div class='alert alert-info'>
							<h5 class="alert-heading">{\App\Language::translate('LBL_2FA_TITLE',$MODULE)}</h5>
							<p>{\App\Language::translate('LBL_2FA_DESCRIPTION',$MODULE)}</p>
						</div>
						<div class="c-modernInput--withIcon">
							<i class="ti ti-key"></i>
							<label for="user_code" class="sr-only">{\App\Language::translate('LBL_USER',$MODULE)}</label>
							<input name="user_code" type="number" id="user-code"
								class="form-control"
								placeholder="{\App\Language::translate('PLL_AUTHY_TOTP',$MODULE)}"
								required="" autocomplete="off"
								data-validation-engine="validate[custom[integer]]">
						</div>
						<button class="btn btn-sm btn-primary btn-block c-loginForm__submit" type="submit" title="{\App\Language::translate('LBL_SIGN_IN', $MODULE_NAME)}">
							{\App\Language::translate('LBL_SIGN_IN', $MODULE_NAME)}
						</button>
						<input name="fingerprint" type="hidden" id="fingerPrint" value="">
					</form>
				{/if}
			</div>
		</div>
	</div>
	<!-- /tpl-Users-Login2faTotp -->
{/strip}
