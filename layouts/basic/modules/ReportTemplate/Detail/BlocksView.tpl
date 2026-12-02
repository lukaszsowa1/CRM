{*
<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-ReportTemplate-Detail-BlocksView -->
	{foreach key=BLOCK_LABEL_KEY item=FIELD_MODEL_LIST from=$RECORD_STRUCTURE}
		{assign var=BLOCK value=$BLOCK_LIST[$BLOCK_LABEL_KEY]}
		{if $BLOCK eq null or $FIELD_MODEL_LIST|@count lte 0}
			{continue}
		{/if}
		{assign var=IS_HIDDEN value=$BLOCK->isHidden()}
		{assign var=IS_DYNAMIC value=$BLOCK->isDynamic()}
		{assign var=BLOCK_ICON value=$BLOCK->get('icon')}
		{include file=\App\Layout::getTemplatePath('Detail/BlockView.tpl', $MODULE_NAME)}
	{/foreach}
	<div class="js-toggle-panel c-panel c-panel--edit row mx-1 mb-3" data-js="click" data-label="LBL_REPORT_PREVIEW">
		<div class="blockHeader c-panel__header align-items-center pb-1 pt-1">
			<span class="u-cursor-pointer js-block-toggle fas fa-angle-right m-2 d-none" data-js="click" data-mode="hide"></span>
			<span class="u-cursor-pointer js-block-toggle fas fa-angle-down m-2" data-js="click" data-mode="show"></span>
			<h5>
				<span class="fas fa-table fa-sm mr-2"></span>
				{\App\Language::translate('LBL_REPORT_PREVIEW', $MODULE_NAME)}
			</h5>
		</div>
		<div class="c-panel__body c-panel__body--edit blockContent js-block-content"
			data-js="display">
			<div class="row">
				<div class="col-md-12 p-2 js-report-preview">
					{include file=\App\Layout::getTemplatePath('Preview.tpl', $MODULE_NAME) PREVIEW_DATA=$PREVIEW_DATA PREVIEW_HEADERS=$PREVIEW_HEADERS}
				</div>
			</div>
		</div>
	</div>
	<!-- /tpl-ReportTemplate-Detail-BlocksView -->
{/strip}
