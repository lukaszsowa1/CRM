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
	<!-- tpl-Settings-ListViewHeader -->
	<div class="">
		<div class="o-breadcrumb widget_header row">
			<div class="col-12 d-flex">
				{include file=\App\Layout::getTemplatePath('BreadCrumbs.tpl', $QUALIFIED_MODULE)}
				{if \App\Layout::checkTemplatePath('ListView/BreadCrumbs.tpl', $QUALIFIED_MODULE)}
					{include file=\App\Layout::getTemplatePath('ListView/BreadCrumbs.tpl', $QUALIFIED_MODULE)}
				{/if}
			</div>
		</div>
		<div class="listViewActionsDiv row mt-2 mb-2">
			<div class="{if !empty($SUPPORTED_MODULE_MODELS)}col-md-5{else}col-md-8{/if} btn-toolbar">
				{if !empty($LISTVIEW_LINKS['LISTVIEWBASIC'])}
					{assign var="LISTVIEWBASIC_LINKS" value=$LISTVIEW_LINKS['LISTVIEWBASIC']}
				{else}
					{assign var="LISTVIEWBASIC_LINKS" value=[]}
				{/if}
				{foreach item=LINK from=$LISTVIEWBASIC_LINKS}
					{include file=\App\Layout::getTemplatePath('ButtonLink.tpl', $MODULE) BUTTON_VIEW='listViewBasic'}
				{/foreach}
			</div>
			{if !empty($SUPPORTED_MODULE_MODELS)}
				<div class="col-md-3 btn-toolbar marginLeftZero">
					<select class="select2 form-control" id="moduleFilter"
						data-placeholder="{\App\Language::translate('LBL_ALL', $QUALIFIED_MODULE)}"
						data-select="allowClear">
						<optgroup class="p-0">
							<option value="">{\App\Language::translate('LBL_ALL', $QUALIFIED_MODULE)}</option>
						</optgroup>
						{foreach item=MODULE_MODEL key=TAB_ID from=$SUPPORTED_MODULE_MODELS}
							<option {if !empty($SOURCE_MODULE) && $SOURCE_MODULE eq $MODULE_MODEL->getName()} selected="" {/if}
								value="{$TAB_ID}">
								{App\Language::translate($MODULE_MODEL->getName(),$MODULE_MODEL->getName())}
							</option>
						{/foreach}
					</select>
				</div>
			{/if}
			<div class="col-12 col-sm-4 d-flex flex-row-reverse">
				{include file=\App\Layout::getTemplatePath('ListViewActions.tpl', $QUALIFIED_MODULE)}
			</div>
		</div>
		<div class="clearfix"></div>
		<div class="listViewContentDiv listViewPageDiv" id="listViewContents">
			<!-- /tpl-Settings-ListViewHeader -->
{/strip}
