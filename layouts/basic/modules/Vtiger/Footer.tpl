{*<!--
/*********************************************************************************
** The contents of this file are subject to the vtiger CRM Public License Version 1.0
* ("License"); You may not use this file except in compliance with the License
* The Original Code is:  vtiger CRM Open Source
* The Initial Developer of the Original Code is vtiger.
* Portions created by vtiger are Copyright (C) vtiger.
* All Rights Reserved.
* Contributor(s): YetiForce S.A.
**********************************************************************************/

/*****************************************************************************************************************
****   Modifying this file or functions that affect the footer appearance will violate the license terms!!!	  ****
******************************************************************************************************************/
-->*}
{strip}
	<!-- tpl-Base-Footer -->
	</div>
	</div>
	</div>
	</div>
	</div>
	</div>
	</div>
	<input class="d-none noprint" type="hidden" id="activityReminder" value="{$ACTIVITY_REMINDER}" />
	{assign var="IS_ADMIN" value=$USER_MODEL->isAdminUser()}
	{if !empty($SHOW_FOOTER_BAR)}
		{assign var="DISABLE_BRANDING" value=\App\YetiForce\Shop::check('YetiForceDisableBranding')}
		{if $DISABLE_BRANDING}
			{assign var="URL_LINKEDIN" value=\App\Config::component('Branding', 'urlLinkedIn')}
			{assign var="URL_TWITTER" value=\App\Config::component('Branding', 'urlTwitter')}
			{assign var="URL_FACEBOOK" value=\App\Config::component('Branding', 'urlFacebook')}
			{assign var="FOOTER_NAME" value=\App\Config::component('Branding', 'footerName')}
		{else}
			{assign var="URL_LINKEDIN" value=''}
			{assign var="URL_TWITTER" value=''}
			{assign var="URL_FACEBOOK" value=''}
			{assign var="FOOTER_NAME" value=''}
		{/if}
		<footer class="c-footer fixed-bottom js-footer{if App\Config::module('Users', 'IS_VISIBLE_USER_INFO_FOOTER')} c-footer--user-info-active{/if}" data-js="height">
			{if App\Config::module('Users', 'IS_VISIBLE_USER_INFO_FOOTER')}
				<div class="js-footer__user-info c-footer__user-info">
					<p>
						<span class="mr-1"> {$USER_MODEL->getName()}</span>(
						<span>{$USER_MODEL->get('email1')}</span>
						{if !empty($USER_MODEL->get('phone_crm_extension'))}
							,<span class="ml-1">{$USER_MODEL->get('phone_crm_extension')}</span>
						{/if})
					</p>
				</div>
			{/if}
			<div>
				<ul class="pagination border-0 m-0">
					{if !empty($URL_LINKEDIN)}
						<li class="page-item">
							<a class="page-link" href="{$URL_LINKEDIN}" target="_blank" rel="noreferrer noopener">
								<i class="ti ti-brand-linkedin" title="Linkedin"></i>
							</a>
						</li>
					{/if}
					{if !empty($URL_TWITTER)}
						<li class="page-item">
							<a class="page-link" href="{$URL_TWITTER}" target="_blank" rel="noreferrer noopener">
								<i class="ti ti-brand-twitter" title="Twitter"></i>
							</a>
						</li>
					{/if}
					{if !empty($URL_FACEBOOK)}
						<li class="page-item">
							<a class="page-link" href="{$URL_FACEBOOK}" target="_blank" rel="noreferrer noopener">
								<i class="ti ti-brand-facebook" title="Facebook"></i>
							</a>
						</li>
					{/if}
				</ul>
			</div>
			<div>
				{assign var=SCRIPT_TIME value=round(microtime(true) - \App\Process::$startTime, 3)}
				<p class="text-center m-0">
					{if !$DISABLE_BRANDING}
						{assign var=FOOTVR value= '['|cat:\App\Language::translate('WEBLOADTIME')|cat:': '|cat:$SCRIPT_TIME|cat:'s.]'}
						{assign var=FOOTOSP value='open source project'}
						{if $IS_ADMIN}
							{assign var=FOOTVR value= "[ver. {$YETIFORCE_VERSION}] {$FOOTVR}"}
						{/if}
						{if \App\Security\AdminAccess::isPermitted('Dependencies')}
							{assign var=FOOTOSP value= '<em><a class="u-text-underline" href="index.php?module=Dependencies&view=Credits&parent=Settings">open source project</a></em>'}
						{/if}
						<span class="d-none d-md-inline">
							Copyright &copy; YetiForce S.A. All rights reserved. {$FOOTVR}
						</span>
						<span class="d-inline d-md-none text-center">&copy; YetiForce S.A. All rights reserved.</span>
					{else}
						{$FOOTER_NAME} [{\App\Language::translate('WEBLOADTIME')}: {$SCRIPT_TIME}s.]
					{/if}
				</p>
			</div>
			<div>
				<ul class="pagination m-0">
					{if !$DISABLE_BRANDING}
						{if $IS_ADMIN}
							<li class="page-item">
								<a class="page-link mr-md-1" href="index.php?module=YetiForce&parent=Settings&view=Shop" target="_blank" rel="noreferrer noopener">
									<i class="ti ti-shopping-cart" title="{\App\Language::translate('LBL_YETIFORCE_SHOP')}"></i>
								</a>
							</li>
						{/if}
						<li class="page-item u-cursor-pointer">
							<a class="page-link js-show-modal" title="YetiForceCRM" role="button" data-url="index.php?module=AppComponents&view=YetiForceDetailModal" data-js="click">
								<i class="ti ti-info-circle-filled" title="YetiForceCRM"></i>
							</a>
						</li>
					{/if}
				</ul>
			</div>
		</footer>
	{else}
		<div class="js-footer" data-js="height">
		</div>
	{/if}
	<!-- /tpl-Base-Footer -->
{/strip}
