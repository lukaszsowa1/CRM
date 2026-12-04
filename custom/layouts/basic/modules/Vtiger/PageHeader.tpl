{* Custom: kopia layouts/basic/modules/Vtiger/PageHeader.tpl + ciemny motyw granatowy (public_html/custom/layouts/basic/styles/NavyTheme.css). *}
{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!DOCTYPE html>
	<html lang="{$HTMLLANG}" class="o-view-{$VIEW|lower}">

	<head>
		<title>{$PAGETITLE}</title>
		<link REL="SHORTCUT ICON" HREF="{\App\Layout::getImagePath('favicon.ico')}">
		{if !empty($IS_IE)}
			<meta http-equiv="x-ua-compatible" content="IE=11,edge">
		{/if}
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<meta name="robots" content="noindex,nofollow" />
		{foreach key=index item=cssModel from=$STYLES}
			<link rel="{$cssModel->getRel()}" href="{$cssModel->getHref()}" />
		{/foreach}
		{* Custom: ciemny motyw granatowy – arkusz + ustawienie motywu przed wyrenderowaniem strony (bez mignięcia) i przycisk w nagłówku. *}
		<link rel="stylesheet" href="{\App\Layout::getPublicUrl('custom/layouts/basic/styles/NavyTheme.css')}?v={filemtime(ROOT_DIRECTORY|cat:'/public_html/custom/layouts/basic/styles/NavyTheme.css')}" />
		<script type="text/javascript" {if $NONCE}nonce="{$NONCE}" {/if}>
			{literal}
			(function () {
				var KEY = 'yf-theme', root = document.documentElement;
				function stored() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
				function apply(dark) { root.classList.toggle('t-navy', dark); }
				apply('navy' === stored());
				function update(button) {
					var dark = root.classList.contains('t-navy');
					var text = dark ? 'Motyw jasny' : 'Motyw ciemny';
					button.setAttribute('title', text);
					button.setAttribute('aria-label', text);
					button.setAttribute('aria-pressed', dark ? 'true' : 'false');
					var label = button.querySelector('.c-header__label--sm-down');
					if (label) { label.textContent = text; }
				}
				function toggle(button) {
					var dark = !root.classList.contains('t-navy');
					root.classList.add('t-navy-animating');
					apply(dark);
					try { localStorage.setItem(KEY, dark ? 'navy' : 'light'); } catch (e) {}
					update(button);
					setTimeout(function () { root.classList.remove('t-navy-animating'); }, 350);
				}
				document.addEventListener('DOMContentLoaded', function () {
					var profile = document.getElementById('showUserQuickMenuBtn');
					var item = profile && profile.closest('.o-action-menu__item');
					if (!item || document.querySelector('.js-theme-toggle')) { return; }
					var wrapper = document.createElement('div');
					wrapper.className = 'o-action-menu__item';
					wrapper.innerHTML = '<a class="btn c-header__btn c-theme-toggle js-theme-toggle" href="#" role="button" data-js="click">' +
						'<span class="fas fa-moon"></span><span class="fas fa-sun"></span>' +
						'<span class="c-header__label--sm-down ml-2"></span></a>';
					item.parentNode.insertBefore(wrapper, item);
					var button = wrapper.firstChild;
					update(button);
					button.addEventListener('click', function (e) { e.preventDefault(); toggle(button); });
					/* Zmiana w innej karcie przeglądarki. */
					window.addEventListener('storage', function (e) {
						if (KEY === e.key) { apply('navy' === e.newValue); update(button); }
					});
				});
			})();
			{/literal}
		</script>
		{foreach key=index item=jsModel from=$HEADER_SCRIPTS}
			<script type="{$jsModel->getType()}" src="{$jsModel->getSrc()}"></script>
		{/foreach}
		{assign var="HEAD_LOCKS" value=$USER_MODEL->getHeadLocks()}
		{if $HEAD_LOCKS}
			<script type="text/javascript" {if $NONCE}nonce="{$NONCE}" {/if}>
				{$HEAD_LOCKS}
			</script>
		{/if}
		<script type="text/javascript" {if $NONCE}nonce="{$NONCE}" {/if}>
			var CONFIG = {\App\Config::getJsEnv()};
			var LANG = {\App\Json::encode($LANGUAGE_STRINGS)};
		</script>
		{if \App\Debuger::isDebugBar()}
			{\App\Debuger::getDebugBar()->loadScripts()}
		{/if}
	</head>

	<body class="{if !empty($SHOW_FOOTER_BAR)} {if App\Config::module('Users', 'IS_VISIBLE_USER_INFO_FOOTER')}user-info--active {/if} {else} footer-non--active {/if} {if \App\YetiForce\Shop::check('YetiForceDisableBranding')}limited-footer--active{/if}" data-language="{$LANGUAGE}" data-module="{$MODULE_NAME}" data-view="{$VIEW}" data-skinpath="{$SKIN_PATH}" data-layoutpath="{$LAYOUT_PATH}" {$USER_MODEL->getBodyLocks()}>
		<div id="configuration">
			<input type="hidden" id="currencyGroupingPattern" value="{$USER_MODEL->get('currency_grouping_pattern')}" />
			<input type="hidden" id="truncateTrailingZeros" value="{$USER_MODEL->get('truncate_trailing_zeros')}" />
			<input type="hidden" id="gsAutocomplete" value="{App\Config::search('GLOBAL_SEARCH_AUTOCOMPLETE')}" />
			<input type="hidden" id="gsMinLength" value="{App\Config::search('GLOBAL_SEARCH_AUTOCOMPLETE_MIN_LENGTH')}" />
			<input type="hidden" id="gsAmountResponse" value="{App\Config::search('GLOBAL_SEARCH_AUTOCOMPLETE_LIMIT')}" />
			<input type="hidden" id="module" value="{$MODULE_NAME}" />
			<input type="hidden" id="parent" value="{$PARENT_MODULE}" />
			<input type="hidden" id="view" value="{$VIEW}" />
			<input type="hidden" id="sounds" value="{\App\Purifier::encodeHtml(\App\Json::encode(App\Config::sounds()))}" />
			<input type="hidden" id="intervalForNotificationNumberCheck" value="{App\Config::performance('INTERVAL_FOR_NOTIFICATION_NUMBER_CHECK')}" />
		</div>
		<div id="page">
			{if $SHOW_BODY_HEADER}
				{include file=\App\Layout::getTemplatePath('Body.tpl', $MODULE_NAME)}
			{/if}
{/strip}
