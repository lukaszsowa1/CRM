{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{* Custom: kopia layouts/basic/modules/Vtiger/Detail/HeaderButtons.tpl (YetiForce 7.1.2) – dodany przycisk
   „Stan rekordu na dzień” (Vtiger_RecordStateAt_Model::getDetailLink) przed grupą DETAIL_VIEW_ADDITIONAL. *}
{strip}
	<div class="tpl-Base-Detail-HeaderButtons d-flex flex-nowrap align-items-end mb-1 justify-content-end o-header-toggle__detail js-btn-toolbar"
		data-js="container">
		<a class="btn btn-primary d-md-none my-auto o-header-toggle__actions-btn js-header-toggle__actions-btn"
			href="#" data-js="click" role="button"
			aria-expanded="false" aria-controls="o-view-actions__container">
			<span class="fas fa-ellipsis-h fa-fw"
				title="{\App\Language::translate('LBL_ACTION_MENU')}"></span>
		</a>
		<div class="my-auto o-header-toggle__actions js-header-toggle__actions d-md-flex float-right flex-md-row flex-wrap justify-content-end"
			id="o-view-actions__container">
			{if isset($DETAILVIEW_LINKS['DETAIL_VIEW_CUSTOM_GROUP_BUTTONS'])}
				{foreach item=LINKS from=$DETAILVIEW_LINKS['DETAIL_VIEW_CUSTOM_GROUP_BUTTONS']}
					<div class="btn-group btn-toolbar mr-md-2 flex-md-nowrap d-block d-md-flex">
						{foreach item=LINK key=KEY from=$LINKS}
							{include file=\App\Layout::getTemplatePath('ButtonLink.tpl', $MODULE_NAME) BUTTON_VIEW=$LINK->getType() BREAKPOINT='md' CLASS='c-btn-link--responsive'}
						{/foreach}
					</div>
				{/foreach}
			{/if}
			{if isset($RECORD)}
				{assign var=RECORD_STATE_AT_LINK value=Vtiger_RecordStateAt_Model::getDetailLink($RECORD)}
				{if $RECORD_STATE_AT_LINK}
					<div class="btn-group btn-toolbar mr-md-2 flex-md-nowrap d-block d-md-flex">
						{include file=\App\Layout::getTemplatePath('ButtonLink.tpl', $MODULE_NAME) LINK=$RECORD_STATE_AT_LINK BUTTON_VIEW='detailViewAdditional' BREAKPOINT='md' CLASS='c-btn-link--responsive'}
					</div>
				{/if}
			{/if}
			{if isset($DETAILVIEW_LINKS['DETAIL_VIEW_ADDITIONAL'])}
				<div class="btn-group btn-toolbar mr-md-2 flex-md-nowrap d-block d-md-flex">
					{foreach item=LINK from=$DETAILVIEW_LINKS['DETAIL_VIEW_ADDITIONAL']}
						{include file=\App\Layout::getTemplatePath('ButtonLink.tpl', $MODULE_NAME) BUTTON_VIEW='detailViewAdditional' BREAKPOINT='md' CLASS='c-btn-link--responsive'}
					{/foreach}
				</div>
			{/if}
			{if isset($DETAILVIEW_LINKS['DETAIL_VIEW_BASIC'])}
				<div class="btn-group btn-toolbar mr-md-2 flex-md-nowrap d-block d-md-flex">
					{foreach item=LINK from=$DETAILVIEW_LINKS['DETAIL_VIEW_BASIC']}
						{include file=\App\Layout::getTemplatePath('ButtonLink.tpl', $MODULE_NAME) BUTTON_VIEW='detailViewBasic' BREAKPOINT='md' CLASS='c-btn-link--responsive'}
					{/foreach}
				</div>
			{/if}
			{if isset($DETAILVIEW_LINKS['DETAIL_VIEW_EXTENDED'])}
				<div class="btn-group btn-toolbar mr-md-2 flex-md-nowrap d-block d-md-flex">
					{foreach item=LINK from=$DETAILVIEW_LINKS['DETAIL_VIEW_EXTENDED']}
						{include file=\App\Layout::getTemplatePath('ButtonLink.tpl', $MODULE_NAME) BUTTON_VIEW='detailViewExtended' BREAKPOINT='md' CLASS='c-btn-link--responsive'}
					{/foreach}
				</div>
			{/if}
		</div>
	</div>
{/strip}
