{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Base-UserQuickMenu -->
	<div class="dropdown-menu historyList c-modernProfileDetails" aria-labelledby="showHistoryBtn" role="list" data-js="perfectscrollbar">
		<div class="user-info c-modernProfileDetails__user">
			<div class="user-photo">
				{assign var="IMAGE" value=$CURRENT_USER->getImage()}
				{if $IMAGE}
					<img src="{$IMAGE['url']}" alt="{$CURRENT_USER->getName()}" title="{$CURRENT_USER->getName()}" >
				{else}
					<i class="js-detail__icon ti ti-user-circle"></i>
				{/if}
			</div>
			<div class="user-detail c-modernProfileDetails__userDetails">
				<h6 class="c-modernProfileDetails__name">{$CURRENT_USER->getDetail('first_name')} {$CURRENT_USER->getDetail('last_name')}</h6>
				<span class="c-modernProfileDetails__role">{\App\Language::translate($CURRENT_USER->get('roleName'))}</span>
			</div>
		</div>

		<div class="user-links c-modernProfileDetails__menu">
			{foreach item="MENU_ELEMENT" from=$USER_QUICK_MENU_LINKS}
				{assign var="HREF" value='#'}
				{assign var="LINK" value=$MENU_ELEMENT->convertToNativeLink()}
				{assign var="ICON" value=$MENU_ELEMENT->getIcon()}
				{assign var="TITLE" value=$MENU_ELEMENT->getLabel()}
				{assign var="LINK_TYPE" value=$MENU_ELEMENT->getType()}
				{if !empty($LINK)}
					{assign var="HREF" value=$LINK}
				{/if}
				{if $LINK_TYPE === 'SEPARATOR'}
					<div class="c-modernProfileDetails__separator {$MENU_ELEMENT->getClassName()}"></div>
				{else}
					<a class="c-modernProfileDetails__menuItem {$MENU_ELEMENT->getClassName()}" href="{$HREF}"
						{if isset($MENU_ELEMENT->linkdata) && $MENU_ELEMENT->linkdata && is_array($MENU_ELEMENT->linkdata)}
							{foreach item=DATA_VALUE key=DATA_NAME from=$MENU_ELEMENT->linkdata}
								data-{$DATA_NAME}="{$DATA_VALUE}"
							{/foreach}
						{/if}>
						{if $ICON}
							<i class="{$ICON}" title="{\App\Language::translate($TITLE, 'Users')}"></i>
							<span>{\App\Language::translate($TITLE, 'Users')}</span>
						{else}
							<span>{\App\Language::translate($TITLE, 'Users')}</span>
						{/if}
					</a>
				{/if}
			{/foreach}
		</div>
	</div>
	<!-- /tpl-Base-UserQuickMenu -->
{/strip}
