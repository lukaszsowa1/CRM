{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Base-BreadCrumbs -->
	{if \App\Config::layout('breadcrumbs')}
		{if isset($BREADCRUMB_TITLE)}
			{assign var="BREADCRUMBS" value=Vtiger_Menu_Model::getBreadcrumbs($BREADCRUMB_TITLE)}
			{assign var="BREADCRUMBS_POPOVER" value=Vtiger_Menu_Model::getBreadcrumbs()}
		{else}
			{assign var="BREADCRUMBS" value=Vtiger_Menu_Model::getBreadcrumbs()}
			{assign var="BREADCRUMBS_POPOVER" value=$BREADCRUMBS}
		{/if}
		{assign var=HOME_ICON value='ti ti-home-2'}
		{if $BREADCRUMBS}
			{assign var="BREADCRUMBS_TEXT" value="{\App\Language::translate('LBL_HOME')}"}
			{foreach key=key item=item from=$BREADCRUMBS_POPOVER}
				{assign var="BREADCRUMBS_ITEM" value=$item['name']}
				{assign var="BREADCRUMBS_TEXT" value="`$BREADCRUMBS_TEXT` / `$BREADCRUMBS_ITEM`"}
			{/foreach}
			<ol class="o-breadcrumb breadcrumb breadcrumbsContainer my-0 py-auto pl-2 pr-0 js-popover-tooltip--ellipsis-icon"
				data-content="{$BREADCRUMBS_TEXT}" data-toggle="popover" data-html="false" data-js="popover | mouseenter">
				<li class="breadcrumb-item">
					{if \App\Config::layout('breadcrumbsHref')}
						<a href="{App\Config::main('site_URL')}">
							<i class="{$HOME_ICON}" aria-hidden="true"></i>
							<span class="sr-only">{\App\Language::translate('LBL_HOME')}</span>
						</a>
					{else}
						<i class="{$HOME_ICON}" aria-hidden="true"></i>
						<span class="sr-only">{\App\Language::translate('LBL_HOME')}</span>
					{/if}
				</li>
				{foreach key=key item=item from=$BREADCRUMBS name=breadcrumbs}
					{if isset($item['url'])}
						<li class="breadcrumb-item u-text-ellipsis">
							{if \App\Config::layout('breadcrumbsHref')}
								<a href="{$item['url']}">
									{$item['name']}
								</a>
							{else}
								{$item['name']}
							{/if}
						</li>
					{elseif $item@last}
						<li class="breadcrumb-item active js-text-content u-text-ellipsis d-flex" aria-current="page">{$item['name']}</li>
						<li class="js-popover-icon d-none mr-1" data-js="class: d-none"><i class="ti ti-info-circle"></i></li>
					{else}
						<li class="breadcrumb-item u-text-ellipsis">
							{$item['name']}
						</li>
					{/if}
					{assign var="ITEM_PREV" value=$item['name']}
				{/foreach}
			</ol>
			{if isset($SELECTED_PAGE) && $SELECTED_PAGE->get('description')}
				{assign var="TRANSLATED_DESCRIPTION" value=\App\Language::translate($SELECTED_PAGE->get('description'),$QUALIFIED_MODULE)}
				{if !empty(trim($TRANSLATED_DESCRIPTION)) && $SELECTED_PAGE->get('description') !== $TRANSLATED_DESCRIPTION}
					<div class="js-popover-tooltip o-breadcrumb__popover  u-cursor-pointer" data-js="popover" data-content="{$TRANSLATED_DESCRIPTION}">
						<i class="ti ti-info-circle-filled"></i>
					</div>
				{/if}
			{/if}
		{/if}
	{/if}
	<!-- /tpl-Base-BreadCrumbs -->
{/strip}
