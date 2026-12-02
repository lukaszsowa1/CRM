{*<!--
/*********************************************************************************
** The contents of this file are subject to the vtiger CRM Public License Version 1.0
* ("License"); You may not use this file except in compliance with the License
* The Original Code is:  vtiger CRM Open Source
* The Initial Developer of the Original Code is vtiger.
* Portions created by vtiger are Copyright (C) vtiger.
* All Rights Reserved.
* Contributor(s): YetiForce S.A.
********************************************************************************/
-->*}
{strip}
	<!-- tpl-Users-Login.Default -->
	<div class="container">
		<div id="login-area" class="login-area">
			<div class="logo mb-3">
				<img class="logo__img" title="Logo" class="logo" alt="Logo" src="{\App\Layout::getPublicUrl('layouts/resources/Logo/logo')}">
			</div>
			{if !empty(\Config\Main::$loginPageAlertMessage)}
				<div class="alert {if empty(\Config\Main::$loginPageAlertType)}alert-danger{else}{\Config\Main::$loginPageAlertType}{/if} mb-3 px-3 py-1 text-center" role="alert">
					<i class="{if empty(\Config\Main::$loginPageAlertIcon)}fas fa-exclamation-triangle{else}{\Config\Main::$loginPageAlertIcon}{/if}"></i>
					<span class="font-weight-bold mx-2">{\Config\Main::$loginPageAlertMessage}</span>
					<i class="{if empty(\Config\Main::$loginPageAlertIcon)}fas fa-exclamation-triangle{else}{\Config\Main::$loginPageAlertIcon}{/if}"></i>
				</div>
			{/if}
			<div id="loginDiv" class="c-loginForm">
				{if !$IS_BLOCKED_IP}
					<form action="index.php?module=Users&action=Login" method="POST"
						{if !App\Config::security('LOGIN_PAGE_REMEMBER_CREDENTIALS')}autocomplete="off" {/if}>
						<div class="login-form">
							<div class="c-modernInput--withIcon">
								<i class="ti ti-user-circle z-4"></i>
								<label for="username" class="sr-only">{\App\Language::translate('LBL_USER',$MODULE_NAME)}</label>
								<input name="username" type="text" id="username" class="form-control form-control-sm" placeholder="{\App\Language::translate('LBL_USER',$MODULE_NAME)}"
									{if \App\Config::main('systemMode') === 'demo'}value="demo" {/if}
									required="" {if !App\Config::security('LOGIN_PAGE_REMEMBER_CREDENTIALS')}autocomplete="off" {/if}>
							</div>
							<div class="c-modernInput--withIcon">
								<i class="ti ti-lock z-4"></i>
								<label for="password" class="sr-only">{\App\Language::translate('Password',$MODULE_NAME)}</label>
								<div class="input-group">
									<input name="password" type="password" class="form-control form-control-sm" title="{\App\Language::translate('Password',$MODULE_NAME)}" id="password"
										{if \App\Config::main('systemMode') === 'demo'}value="demo" {/if} {if !App\Config::security('LOGIN_PAGE_REMEMBER_CREDENTIALS')}autocomplete="off" {/if}
										placeholder="{\App\Language::translate('Password', $MODULE_NAME)}">
									<span class="input-group-append">
										<button class="btn btn-outline-primary js-previewPassword" type="button" data-id="password"><span class="fas fa-eye"></span></button>
									</span>
								</div>
							</div>
							{assign var=COUNTERFIELDS value=2}
							{if $LANGUAGE_SELECTION}
								{assign var=COUNTERFIELDS value=$COUNTERFIELDS+1}
								{assign var=DEFAULT_LANGUAGE value=App\Config::main('default_language')}
								<div class="select select--withIcon">
									<i class="ti ti-language"></i>
									<select name="loginLanguage" class="form-control form-control-sm" title="{\App\Language::translate('LBL_CHOOSE_LANGUAGE',$MODULE_NAME)}">
										{foreach item=VALUE key=KEY from=\App\Language::getAll()}
											<option {if $KEY eq $DEFAULT_LANGUAGE} selected {/if} value="{\App\Purifier::encodeHtml($KEY)}">{$VALUE}</option>
										{/foreach}
									</select>
								</div>
							{/if}
							{if $LAYOUT_SELECTION}
								{assign var=COUNTERFIELDS value=$COUNTERFIELDS+1}
								<div class="select select--withIcon">
									<i class="ti ti-palette"></i>
									<select name="layout" class="form-control form-control-sm" title="{\App\Language::translate('LBL_SELECT_LAYOUT',$MODULE_NAME)}">
										{foreach item=VALUE key=KEY from=\App\Layout::getAllLayouts()}
											<option value="{\App\Purifier::encodeHtml($KEY)}">{$VALUE}</option>
										{/foreach}
									</select>
								</div>
							{/if}

							<button type="submit" class="btn btn-sm btn-primary btn-block c-loginForm__submit" title="{\App\Language::translate('LBL_SIGN_IN', $MODULE_NAME)}">
								{\App\Language::translate('LBL_SIGN_IN',$MODULE_NAME)}
							</button>


							<input name="fingerprint" type="hidden" id="fingerPrint" value="">
						</div>

						{if App\Config::security('RESET_LOGIN_PASSWORD') && App\Mail::getDefaultSmtp()}
							<div class="form-group">
								<div class="">
									<a href="#" id="forgotpass">{\App\Language::translate('ForgotPassword',$MODULE_NAME)}?</a>
								</div>
							</div>
						{/if}
						{if $SSO_PROVIDERS}
							<div class="lined">
								<span>{\App\Language::translate('LBL_LOGIN_WITH_SEPARATOR', $MODULE_NAME)}</span>
							</div>
							<input name="provider" type="hidden" id="provider">
							<input name="mode" type="hidden" id="mode">
							<div class="m-1">
								{foreach from=$SSO_PROVIDERS key=PROVIDER_NAME item=PROVIDER}
									<button class="btn btn-lg {if $PROVIDER->btnClass}{$PROVIDER->btnClass}{else}btn-primary{/if} btn-block py-2 u-fs-19px mb-4 js-sso_provider" data-provider="{\App\Purifier::encodeHtml($PROVIDER_NAME)}" type="submit" id="login{\App\Layout::getUniqueId(\App\Purifier::encodeHtml($PROVIDER_NAME))}">
										<i class="{$PROVIDER->getIcon()} mr-2"></i> {\App\Language::translate($PROVIDER->getLabel(), $MODULE_NAME)}
									</button>
								{/foreach}
							</div>
						{/if}
					</form>
				{/if}
				<div class="form-group col-12 p-0">
					{if !empty($MESSAGE)}
						<div class="alert {if $MESSAGE_TYPE === 'success'}alert-success{elseif $MESSAGE_TYPE === 'error'}alert-danger{else}alert-warning{/if}">
							<p>{$MESSAGE}</p>
						</div>
					{/if}
					{if $IS_BLOCKED_IP}
						<div class="alert alert-danger form-row">
							<div class="col-md-12 d-flex justify-content-center"><span class="fas fa-minus-circle fontSizeIcon"></span></div>
							<div class="col-md-12">
								<p>{\App\Language::translate('LBL_IP_IS_BLOCKED', $MODULE_NAME)}</p>
							</div>
						</div>
					{/if}
				</div>
			</div>
			{if App\Config::security('RESET_LOGIN_PASSWORD') && App\Mail::getDefaultSmtp()}
				<div class="d-none" id="forgotPasswordDiv">
					<form class="forgot-form row js-forgot-password" data-js="container">
						<div class="fieldContainer mx-0 form-row col-md-12">
							<div class="login-form mx-0 form-row col-sm-12">
								<label for="emailId" class="sr-only">{\App\Language::translate('LBL_EMAIL',$MODULE_NAME)}</label>
								<div class="input-group form-group mb-1 js-email-content" data-js="container">
									<div class="input-group-prepend">
										<div class="input-group-text"><i class="fas fa-envelope"></i></div>
									</div>
									<input type="text" class="form-control form-control-sm" id="emailId" name="email" placeholder="{\App\Language::translate('LBL_EMAIL',$MODULE_NAME)}" required="">
								</div>
								<button type="submit" id="retrievePassword" class="btn btn-primary btn-block py-2 u-fs-19px" title="Retrieve Password">
									<i class="fas fa-exchange-alt mr-2"></i>{\App\Language::translate('BTN_RESET_PASSWORD',$MODULE_NAME)}
								</button>
							</div>
						</div>
					</form>
					<div class="alert d-none js-alert-password mt-2" role="alert">
						<span class="js-alert-text" data-js="container"></span>
					</div>
					<div class="login-text form-group">
						<a href="#" id="backButton">{\App\Language::translate('LBL_TO_CRM',$MODULE_NAME)}</a>
					</div>
				</div>
			{/if}
		</div>
	</div>
	</body>

	</html>
	<!-- /tpl-Users-Login.Default -->
{/strip}
