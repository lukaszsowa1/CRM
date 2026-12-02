{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-Users-Detail-FullContents -->
	<div>
		<ul id="tabs" class="nav nav-tabs my-2 mr-0" data-tabs="tabs">
			<li class="nav-item p-0">
				<a class="nav-link {if $DETAIL_TAB neq 'mailbox'}active{/if}" href="#preferences" data-toggle="tab" data-name="preferences">
					<span class="fas fa-cog fa-fw mr-2"></span>{\App\Language::translate('LBL_MY_PREFERENCES')}
					{assign var=LINK value=$VIEW_MODEL->getUserEditLink($VIEW)}
					{if $LINK}
						{include file=\App\Layout::getTemplatePath('ButtonLink.tpl', $MODULE_NAME) BUTTON_VIEW='editViewHeader'}
					{/if}
				</a>
			</li>
			{if !empty($MAILBOX_MODEL)}
				<li class="nav-item p-0">
					<a class="nav-link {if $DETAIL_TAB eq 'mailbox'}active{/if}" href="#mailbox" data-toggle="tab" data-name="mailbox">
						<span class="adminIcon-mail-tools mr-2"></span>{\App\Language::translate('LBL_USER_MAILBOX', $MODULE_NAME)}
					</a>
				</li>
			{/if}
		</ul>
	</div>
	<div id="my-tab-content" class="tab-content ml-1 mr-1">
		<div class="tab-pane {if $DETAIL_TAB neq 'mailbox'}active{else}fade{/if}" id="preferences" role="tabpanel" aria-labelledby="preferences-tab">

			<input type="hidden" name="timeFormatOptions" data-value="{\App\Purifier::encodeHtml($DAY_STARTS)}" />
			{include file=\App\Layout::getTemplatePath('DetailViewBlockLink.tpl', $MODULE_NAME) TYPE_VIEW='DetailTop'}
			{include file=\App\Layout::getTemplatePath('Detail/BlocksView.tpl', $MODULE_NAME) RECORD_STRUCTURE=$RECORD_STRUCTURE MODULE_NAME=$MODULE_NAME}
			{include file=\App\Layout::getTemplatePath('DetailViewBlockLink.tpl', $MODULE_NAME) TYPE_VIEW='DetailBottom'}

		</div>
		{if !empty($MAILBOX_MODEL)}
			<div class="tab-pane {if $DETAIL_TAB eq 'mailbox'}active{else}fade{/if}" id="mailbox" role="tabpanel" aria-labelledby="mailbox-tab">
				{include file=\App\Layout::getTemplatePath('EditMailbox.tpl', $MODULE_NAME) TYPE_VIEW='DetailBottom'}
			</div>
		{/if}
	</div>
	<!-- /tpl-Users-Detail-FullContents -->
{/strip}
