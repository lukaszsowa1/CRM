{strip}
	{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
	<!-- tpl-Base-BodyLeft -->

	<div class="container-fluid c-menu__header">
		<div class="c-modernCompany">
			<a class="c-modernCompany__logo" href="index.php">
				<h1 class="sr-only">{$CURRENT_USER->get('roleName')}</h1>
				<div class="c-modernCompany__sygnet">
					{if $CURRENT_USER->get('multiCompanyLogoUrl')}
						<img class="img-fluid" src="{$CURRENT_USER->get('multiCompanyLogoUrl')}"
							title="{$CURRENT_USER->get('roleName')}"
							alt="{$CURRENT_USER->get('roleName')}" />
					{else}
						<img class="img-fluid" src="{App\Layout::getPublicUrl('layouts/resources/Logo/logo_login_page.png')}" title="{$CURRENT_USER->get('roleName')}"
							alt="{$CURRENT_USER->get('roleName')}" />
					{/if}
				</div>
			</a>
			<div class="c-modernCompany__details" data-user="{$CURRENT_USER->getId()}">
				<div class="c-modernCompany__name">
					{assign var=USER_NAME_ARRAY value=$USER_MODEL->getDisplayName()|split:' '}
					{foreach from=$USER_NAME_ARRAY item=NAME name=userNameIterator}
						{if $smarty.foreach.userNameIterator.iteration <= 2 && !empty($NAME)}
							<span>{$NAME}</span>
						{/if}
					{/foreach}
				</div>
				<p class="c-modernCompany__companyName"
					title="{\App\Language::translate('LBL_ROLE', $QUALIFIED_MODULE)}">
					{\App\Language::translate($CURRENT_USER->get('roleName'))}
				</p>
			</div>
		</div>
	</div>
	<div class="js-menu--scroll c-menu__body" data-js="perfectscrollbar">
		{include file=\App\Layout::getTemplatePath('Menu.tpl', $MODULE)}
	</div>
	<!-- /tpl-Base-BodyLeft -->
{/strip}
