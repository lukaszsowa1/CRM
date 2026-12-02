{strip}
	{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
	<!-- tpl-Base-BodyHeader -->
	{assign var='count' value=0}
	<header class="navbar navbar-expand-md navbar-dark fixed-top js-header c-header" data-js="height">
		<div class="c-modernPin js-menu--pin {if !$USER_MODEL->get('leftpanelhide')} c-modernPin--pinned{/if}" data-show="{$USER_MODEL->get('leftpanelhide')}" data-js="click">
			<i class="ti ti-chevron-left"></i>
		</div>
		<div class="o-navbar__left d-inline-flex">
			<div class="rightHeaderBtnMenu">
				<div class="quickAction">
					<a class="btn btn-light c-header__btn ml-0 js-sidebar-btn" role="button" href="#" data-js="click" aria-haspopup="true" aria-expanded="false">
						<i class="ti ti-menu-2" title="{\App\Language::translate('LBL_MENU')}"></i>
					</a>
				</div>
			</div>

			{if \App\Config::performance('GLOBAL_SEARCH')}
				{assign var='SEARCH_FIELD_MODEL' value=\App\RecordSearch::getSearchField()}
				{* desktop *}
				<div class="js-global-search__input input-group input-group-sm d-none d-xl-flex c-searchbarGlobal" data-js="container">
					<div class="input-group-prepend">
						{assign var="USER_DEFAULT_MODULE" value=$USER_MODEL->get('default_search_module')}
						{assign var="DEFAULT_OVERRIDE" value=$USER_MODEL->get('default_search_override')}
						{assign var="SELECTABLE_ACTUAL_MODULE" value="{array_key_exists($MODULE_NAME,$SEARCHABLE_MODULES)}"}
						{assign var="SELECTABLE_USER_MODULE" value="{array_key_exists($USER_DEFAULT_MODULE,$SEARCHABLE_MODULES)}"}
						<select class="select2 basicSearchModulesList form-control c-searchbarGlobal__categorySelect" title="{\App\Language::translate('LBL_SEARCH_MODULE')}" data-dropdown-auto-width="true">
							<option value="-">{\App\Language::translate('LBL_ALL_RECORDS')}</option>
							{foreach key=SEARCHABLE_MODULE item=fieldObject from=$SEARCHABLE_MODULES}
								{assign var="SELECTED" value=""}
								{if $SEARCHABLE_MODULE === $USER_DEFAULT_MODULE && ($DEFAULT_OVERRIDE || !$SELECTABLE_ACTUAL_MODULE) && $SELECTABLE_USER_MODULE}
									{assign var="SELECTED" value="selected"}
								{elseif !$USER_MODEL->get('default_override') && isset($SEARCHED_MODULE) && $SEARCHED_MODULE eq $SEARCHABLE_MODULE && $SEARCHED_MODULE !== 'All'}
									{assign var="SELECTED" value="selected"}
								{/if}
								<option value="{$SEARCHABLE_MODULE}" {$SELECTED}>{\App\Language::translate($SEARCHABLE_MODULE,$SEARCHABLE_MODULE)}</option>
							{/foreach}
						</select>
					</div>
					<input id="global-search-__value" type="text"
						class="form-control js-global-search__value c-searchbarGlobal__searchInput"
						title="{\App\Language::translate('LBL_GLOBAL_SEARCH')}" maxlength="{$SEARCH_FIELD_MODEL->getMaxValue()}"
						placeholder="{\App\Language::translate('LBL_GLOBAL_SEARCH')}" results="10"
						data-js="keypress | value | autocomplete" />
					<div class="input-group-append btn-group u-remove-dropdown-icon">
						<button class="btn btn-sm btn-light js-search-icon c-searchbarGlobal__btn" type="button">
							<i class="ti ti-search" title="{\App\Language::translate('LBL_SEARCH')}"></i>
						</button>
						{if $USER_MODEL->getRoleDetail()->get('globalsearchadv')}
							<button class="btn btn-sm btn-light js-global-search c-searchbarGlobal__btn"
									title="{\App\Language::translate('LBL_ADVANCE_SEARCH')}" type="button">
								<span class="ti ti-layout-grid"></span>
							</button>
						{/if}
						{if App\Config::search('GLOBAL_SEARCH_OPERATOR_SELECT')}
								<a class="btn btn-sm btn-light dropdown-toggle c-searchbarGlobal__btn"
									id="globalSearchOperator" href="#" role="button" data-toggle="dropdown"
									aria-haspopup="true" aria-expanded="false">
									<span class="ti ti-crosshair" title="{\App\Language::translate('LBL_SPECIAL_OPTIONS')}"></span>
								</a>
								<ul class="dropdown-menu js-global-search-operator"
									aria-labelledby="globalSearchOperator" data-js="click">
									{foreach key=LABEL item=VALUE from=\App\RecordSearch::OPERATORS}
										<li class="{if $USER_MODEL->get('default_search_operator') eq $LABEL}active{/if} dropdown-item u-cursor-pointer"
											href="#" data-operator="{$VALUE}">
											{\App\Language::translate($LABEL, 'Users')}
										</li>
									{/foreach}
								</ul>
						{/if}
					</div>
				</div>
				{* mobile *}
				<div class="searchMenu d-xl-none c-searchbarMobile">
					<div class="js-searchMenuBtn c-searchbarMobile__searchBtn">
						<div class="quickAction">
							<a class="btn c-header__btn" href="#" role="button" aria-expanded="false" aria-controls="o-search-menu__container">
								<span class="ti ti-search" title="{\App\Language::translate('LBL_SEARCH')}"></span>
							</a>
						</div>
					</div>
					<div class="o-search-menu__container" id="o-search-menu__container">
						<div class="input-group input-group-sm">
							<div class="form-control select2WithButtonWidth">
								<select class="select2 basicSearchModulesList"
									title="{\App\Language::translate('LBL_SEARCH_MODULE')}">
									<option value="-"
										class="globalSearch_module_All">{\App\Language::translate('LBL_ALL_RECORDS')}</option>
									{foreach key=MODULE_NAME item=fieldObject from=$SEARCHABLE_MODULES}
										{if isset($SEARCHED_MODULE) && $SEARCHED_MODULE eq $MODULE_NAME && $SEARCHED_MODULE !== 'All'}
											<option value="{$MODULE_NAME}"
												selected>{\App\Language::translate($MODULE_NAME,$MODULE_NAME)}</option>
										{else}
											<option value="{$MODULE_NAME}">{\App\Language::translate($MODULE_NAME,$MODULE_NAME)}</option>
										{/if}
									{/foreach}
								</select>
							</div>
							{if $USER_MODEL->getRoleDetail()->get('globalsearchadv')}
								<div class="input-group-append">
									<button class="btn btn-light js-global-search"
										title="{\App\Language::translate('LBL_ADVANCE_SEARCH')}" type="button">
										<span class="ti ti-layout-grid"></span>
									</button>
								</div>
							{/if}
						</div>
						<div class="input-group input-group-sm js-global-search__input o-global-search__input" data-js="container">
							<input id="global-search-__value--mobile" maxlength="{$SEARCH_FIELD_MODEL->getMaxValue()}" type="text"
								class="form-control js-global-search__value o-global-search__value"
								title="{\App\Language::translate('LBL_GLOBAL_SEARCH')}"
								placeholder="{\App\Language::translate('LBL_GLOBAL_SEARCH')}" results="10"
								data-js="keypress | value | autocomplete" />
							<div class="input-group-append">
								<button class="btn btn-light js-search-icon" type="button">
									<span class="ti ti-search" title="{\App\Language::translate('LBL_SEARCH')}"></span>
								</button>
							</div>
						</div>
						<div class="js-searchMenuBtn c-searchbarMobile__closeBtn">
							<a class="btn btn-light c-header__btn m-0" href="#" role="button"
								aria-expanded="false" aria-controls="o-search-menu__container">
								<span>{\App\Language::translate('LBL_CLOSE')}</span>
							</a>
						</div>
					</div>
				</div>
			{/if}
			{if !\App\YetiForce\Register::isRegistered()}
				{if \App\Security\AdminAccess::isPermitted('Companies')}
					{assign var="INFO_REGISTRATION_ERROR" value="<a href='{\App\Company::EDIT_VIEW_URL}'>{\App\Language::translate('LBL_YETIFORCE_REGISTRATION_CHECK_STATUS', $MODULE_NAME)}</a>"}
				{else}
					{assign var="INFO_REGISTRATION_ERROR" value=\App\Language::translate('LBL_YETIFORCE_REGISTRATION_CHECK_STATUS', $MODULE_NAME)}
				{/if}
				<a class="d-flex align-items-center text-center ml-2 text-warning p-0 text-danger js-popover-tooltip c-header__btn" role="button"
					data-content="{\App\Language::translateArgs('LBL_YETIFORCE_REGISTRATION_ERROR', $MODULE_NAME, $INFO_REGISTRATION_ERROR)}"
					title="{\App\Purifier::encodeHtml('<span class="yfi yfi-yeti-register-alert mr-1"></span>')}{\App\Language::translate('LBL_YETIFORCE_REGISTRATION', $MODULE_NAME)}"
					{if \App\Security\AdminAccess::isPermitted('Companies')}
						href="{\App\Company::EDIT_VIEW_URL}"
					{else}
						href="#"
					{/if}>
					<span class="yfi yfi-yeti-register-alert">
					</span>
				</a>
			{/if}
		</div>
		{if !empty(\Config\Main::$headerAlertMessage)}
			<div class="alert {if empty(\Config\Main::$headerAlertType)}alert-danger{else}{\Config\Main::$headerAlertType}{/if} m-auto mb-0 px-3 py-1 text-center u-font-size-19px text-nowrap js-popover-tooltip" role="alert" data-content="{\Config\Main::$headerAlertMessage}">
				<i class="{if empty(\Config\Main::$headerAlertIcon)}fas fa-exclamation-triangle{else}{\Config\Main::$headerAlertIcon}{/if}"></i>
				<span class="font-weight-bold mx-3 d-lg-inline-block d-none">{\Config\Main::$headerAlertMessage}</span>
				<i class="{if empty(\Config\Main::$headerAlertIcon)}fas fa-exclamation-triangle{else}{\Config\Main::$headerAlertIcon}{/if} d-lg-inline-block d-none"></i>
			</div>
		{/if}
		<div class="o-navbar__right flex-sm-nowrap">
			{if $HEADER_ADDITIONAL_TPL}
				{foreach item=ADDITIONAL_TPL from=$HEADER_ADDITIONAL_TPL}
					{if $ADDITIONAL_TPL->get('module') && $ADDITIONAL_TPL->get('tpl')}
						{include file=\App\Layout::getTemplatePath({$ADDITIONAL_TPL->get('tpl')}, $ADDITIONAL_TPL->get('module'))}
					{/if}
				{/foreach}
			{/if}
			{if \App\Integrations\Pbx::isActive()}
				{assign var=DEFAULT_PBX value=\App\Integrations\Pbx::getInstance()}
				{if $DEFAULT_PBX->get('type') === 'BriaSoftphone'}
					<div class="btn-group-sm mr-2">
						<button type="button" class="btn btn-outline-primary btn-sm d-none js-phone-status-btn" data-js="container">
							<span class="fa-solid fa-phone-slash js-icon" data-js="container"></span>
							<span class="js-text" data-js="container"></span>
						</button>
					</div>
				{/if}
			{/if}

			{if \Config\Main::$isActiveSendingMails && 'InternalClient' === \App\Mail::getMailComposer() && !Settings_ModuleManager_Library_Model::checkLibrary('roundcube')}
				{if \App\Mail::getConfig('mailIcon', 'showMailIcon')}
					{assign var=AUTOLOGINUSERS value=OSSMail_Autologin_Model::getAutologinUsers()}
					{if count($AUTOLOGINUSERS) > 0}
						{assign var=MAIN_MAIL value=OSSMail_Module_Model::getDefaultMailAccount($AUTOLOGINUSERS)}
						<div class="c-header__btn__container js-header__btn--mail" {if \App\Mail::getConfig('mailIcon', 'showNumberUnreadEmails')}data-numberunreademails="true" data-interval="{\App\Mail::getConfig('mailIcon', 'timeCheckingMail')|escape}" {/if}>
							{if count($AUTOLOGINUSERS) eq 1}
								<a class="btn c-header__btn" title="{\App\Purifier::encodeHtml($MAIN_MAIL->getlogin())}" href="index.php?module=OSSMail&view=Index">
									<div class="d-none d-xxl-block">
										<span class="mail_user_name u-fs-sm">{\App\Purifier::encodeHtml($MAIN_MAIL->getName())}</span>
										<span data-id="{$MAIN_MAIL->getId()}" class="noMails"></span>
									</div>
									<div class="d-xxl-none">
										<span class="ti ti-inbox" title="{\App\Language::translate('LBL_EMAIL')}"></span>
										<span data-id="{$MAIN_MAIL->getId()}" class="noMails"></span>
									</div>
								</a>
							{else}
								<div class="d-none d-xxl-block u-min-w-150pxr">
									<select id="mail-select" class="form-control-sm" title="{\App\Language::translate('LBL_SEARCH_MODULE', $MODULE_NAME)}">
										{foreach key=KEY item=MAIL from=$AUTOLOGINUSERS}
											<option value="{$MAIL->getId()}" {if $MAIN_MAIL->getId() eq $MAIL->getId()}selected{/if} data-id="{$MAIL->getId()}" data-nomail="" class="noMails">
												{\App\Purifier::encodeHtml($MAIL->getName())}
											</option>
										{/foreach}
									</select>
								</div>
								<div class="o-action-menu__item d-xxl-none dropdown">
									<a class="btn c-header__btn dropdown-toggle" id="show-mail-list" data-toggle="dropdown" data-boundary="window" href="#" role="button" aria-haspopup="true" aria-expanded="false">
										<span class="ti ti-inbox" title="{\App\Language::translate('LBL_EMAIL')}"></span>
									</a>
									<ul class="dropdown-menu js-mail-list" aria-labelledby="show-mail-list" role="list" data-js="click">
										{foreach key=KEY item=MAIL from=$AUTOLOGINUSERS}
											<li value="{$MAIL->getId()}" data-nomail="" class="dropdown-item js-mail-link px-2" data-js="click">
												<div class="d-flex w-100">
													<span class="mr-2">{\App\Purifier::encodeHtml($MAIL->getName())}</span>
													<span data-id="{$MAIL->getId()}" class="noMails ml-auto"></span>
												</div>
											</li>
										{/foreach}
									</ul>
								</div>
							{/if}
						</div>
					{/if}
				{/if}
			{/if}
			{if \App\Privilege::isPermitted('Chat')}
				<div class="ml-2 quasar-reset">
					<div id="ChatModalVue"></div>
				</div>
			{/if}
			<nav class="actionMenu" aria-label="{\App\Language::translate("QUICK_ACCESS_MENU")}">
				<a class="btn  c-header__btn c-header__btn--mobile js-quick-action-btn" href="#"
					data-js="click" role="button" aria-expanded="false" aria-controls="o-action-menu__container">
					<i class="ti ti-dots" title="{\App\Language::translate('LBL_ACTION_MENU')}"></i>
				</a>
				<div class="o-action-menu__container d-flex flex-md-nowrap flex-column flex-md-row" id="o-action-menu__container">
					{if $PARENT_MODULE === 'Settings'}
						<div class="o-action-menu__item">
							<a class="btn  c-header__btn col-sm col-12" title="{\App\Language::translate('LBL_YETIFORCE_DOCUMENTATION', $QUALIFIED_MODULE)}" role="button" href="https://doc.yetiforce.com" target="_blank" rel="noreferrer noopener">
								<span class="ti ti-book"></span>
								<span class="c-header__label--sm-down">{\App\Language::translate('LBL_YETIFORCE_DOCUMENTATION', $QUALIFIED_MODULE)}</span>
							</a>
						</div>
						<div class="o-action-menu__item">
							<a class="btn c-header__btn js-show-modal" title="YetiForceCRM" role="button" data-url="index.php?module=AppComponents&view=YetiForceDetailModal" data-js="click">
								<span class="ti ti-info-circle"></span>
								<span class="c-header__label--sm-down">YetiForceCRM</span>
							</a>
						</div>
					{/if}
					{assign var=QUICKCREATE_MODULES_PARENT value=\App\Module::getQuickCreateModules(true, true)}
					{if \App\Config::main('isActiveRecordTemplate')}
						{assign var=LIST_TEMPLATES value=\App\RecordAddsTemplates::getTemplatesList()}
						{if count($LIST_TEMPLATES) > 1}
							<div class="o-action-menu__item">
								<div class="dropdown">
									<a class="c-header__btn  btn  btn js-popover-tooltip dropdownMenu" id="recordAddsTemplate" data-js="popover" data-toggle="dropdown" data-boundary="window"
										data-content="{\App\Language::translate('LBL_BATCH_ADDING_RECORDS')}" data-placement="left"
										href="#"
										role="button">
										<span class="mdi mdi-plus-box-multiple" title="{\App\Language::translate('LBL_BATCH_ADDING_RECORDS')}"></span>
									</a>
									<div class="dropdown-menu p-0 u-max-w-sm-100 u-min-w-300px" aria-labelledby="recordAddsTemplate" role="list">
										<div class="container-fluid d-block p-2 u-max-w-xsm-100 px-2">
											{foreach from=$LIST_TEMPLATES item=TEMPLATE_VALUE}
												<div class="row">
													<div class="col-12 u-bg-light-darken">
														<a class="showModal text-decoration-none u-fs-sm text-dark  d-block" data-url="index.php?module=Users&view=RecordAddsTemplates&recordAddsType={$TEMPLATE_VALUE->name}"
															data-js="popover" data-toggle="modal"
															data-placement="bottom" data-content="{\App\Language::translate($TEMPLATE_VALUE->label)}"
															href="#">
															<span class="{$TEMPLATE_VALUE->icon}"></span>
															<span class="ml-2">{\App\Language::translate($TEMPLATE_VALUE->label)}</span>
														</a>
													</div>
												</div>
											{/foreach}
										</div>
									</div>
								</div>
							</div>
						{elseif $LIST_TEMPLATES}
							<div class="o-action-menu__item">
								<a class="c-header__btn  showModal  btn js-popover-tooltip" role="button" data-url="index.php?module=Users&view=RecordAddsTemplates&recordAddsType={$LIST_TEMPLATES[0]->name}"
									data-js="popover" data-toggle="modal"
									data-placement="bottom" data-content="{\App\Language::translate($LIST_TEMPLATES[0]->label)}"
									href="#">
									<span class="{$LIST_TEMPLATES[0]->icon}"></span>
									<span class="c-header__label--sm-down ml-1">{{$LIST_TEMPLATES[0]->label}}</span>
								</a>
							</div>
						{/if}
					{/if}
					{if !empty($QUICKCREATE_MODULES_PARENT)}
						<div class="o-action-menu__item commonActionsContainer">
							<a class="c-header__btn   btn js-popover-tooltip dropdownMenu" role="button"
								data-js="popover" data-toggle="modal" data-target="#quickCreateModules"
								data-placement="bottom" data-content="{\App\Language::translate('LBL_QUICK_CREATE')}"
								href="#">
								<span class="ti ti-plus"
									title="{\App\Language::translate('LBL_QUICK_CREATE')}"></span>
								<span class="c-header__label--sm-down"> {\App\Language::translate('LBL_QUICK_CREATE')}</span>
							</a>
						</div>
					{/if}
					{if !$IS_IE && \App\Privilege::isPermitted('KnowledgeBase')}
						<div class="o-action-menu__item">
							<a class="c-header__btn   btn js-popover-tooltip js-knowledge-base-modal"
								role="button"
								data-js="popover|modal" data-content="{\App\Language::translate('BTN_KNOWLEDGE_BASE', 'KnowledgeBase')}"
								href="#">
								<span class="ti ti-books"
									title="{\App\Language::translate('BTN_KNOWLEDGE_BASE', 'KnowledgeBase')}"></span>
								<span class="c-header__label--sm-down"> {\App\Language::translate('BTN_KNOWLEDGE_BASE', 'KnowledgeBase')}</span>
							</a>
							<div id="KnowledgeBaseModal"></div>
						</div>
					{/if}
					{if \App\Privilege::isPermitted('Notification', 'DetailView')}
						<div class="o-action-menu__item">
							<a class="c-header__btn btn  btn isBadge text-nowrap notificationsNotice js-popover-tooltip {if App\Config::module('Notification', 'AUTO_REFRESH_REMINDERS')}autoRefreshing{/if}"
								role="button" data-js="popover"
								data-content="{\App\Language::translate('LBL_NOTIFICATIONS')}" href="#">
								<span class="ti ti-bell"
									title="{\App\Language::translate('LBL_NOTIFICATIONS')}"> </span>
								<span class="badge badge-primary d-none">0</span>
								<span class="c-header__label--sm-down"> {\App\Language::translate('LBL_NOTIFICATIONS')}</span>
							</a>
						</div>
					{/if}
					{if $REMINDER_ACTIVE}
						<div class="o-action-menu__item">
							<a class="c-header__btn btn  btn isBadge text-nowrap remindersNotice js-popover-tooltip {if App\Config::module('Calendar', 'AUTO_REFRESH_REMINDERS')}autoRefreshing{/if}"
								data-js="popover" role="button" data-content="{\App\Language::translate('LBL_REMINDER')}"
								href="#">
								<span class="ti ti-calendar"
									title="{\App\Language::translate('LBL_REMINDER')}"></span>
								<span class="badge badge-primary d-none">0</span>
								<span class="c-header__label--sm-down">{\App\Language::translate('LBL_REMINDER')}</span>
							</a>
						</div>
					{/if}
					{if App\Config::performance('BROWSING_HISTORY_WORKING')}
						<div class="o-action-menu__item">
							<div class="dropdown">
								<a class="c-header__btn btn  btn js-popover-tooltip dropdownMenu"
									id="showHistoryBtn" data-js="popover" data-toggle="dropdown" data-boundary="window"
									data-content="{\App\Language::translate('LBL_PAGES_HISTORY')}" href="#"
									role="button">
									<span class="ti ti-history"
										title="{\App\Language::translate('LBL_PAGES_HISTORY')}"></span>
									<span class="c-header__label--sm-down">{\App\Language::translate('LBL_PAGES_HISTORY')}</span>
								</a>
								{include file=\App\Layout::getTemplatePath('BrowsingHistory.tpl', $MODULE)}
							</div>
						</div>
					{/if}
					{foreach key=index item=obj from=$MENU_HEADER_LINKS}
						{if $obj->linktype == 'HEADERLINK'}
							{assign var="HREF" value='#'}
							{assign var="ICON_PATH" value=$obj->getIconPath()}
							{assign var="LINK" value=$obj->convertToNativeLink()}
							{assign var="ICON" value=$obj->getIcon()}
							{assign var="TITLE" value=$obj->getLabel()}
							{assign var="CHILD_LINKS" value=$obj->getChildLinks()}
							{if !empty($LINK)}
								{assign var="HREF" value=$LINK}
							{/if}

							<a class="c-header__btn btn btn-light js-popover-tooltip {if $obj->getClassName() && strrpos($obj->getClassName(),"btn-") !== false}{$obj->getClassName()}{else} {$obj->getClassName()}{/if} {if !empty($CHILD_LINKS)}dropdownMenu{/if}" href="{$HREF}" data-placement="bottom"
								role="button" data-js="popover" data-content="{\App\Language::translate($TITLE)}"
								{if isset($obj->linkdata) && $obj->linkdata && is_array($obj->linkdata)}
									{foreach item=DATA_VALUE key=DATA_NAME from=$obj->linkdata}
										data-{$DATA_NAME}="{$DATA_VALUE}"
									{/foreach}
								{/if}>
								{if $ICON_PATH}
									<img src="{$ICON_PATH|escape}" alt="{\App\Language::translate($TITLE)}" title="{\App\Language::translate($TITLE)}" />
								{elseif $ICON}
									<span class="{$ICON|escape}" title="{\App\Language::translate($TITLE, $obj->getModuleName())}"></span>
								{/if}
								{if !empty($obj->linkdata['auto-refresh'])}
									<span class="badge badge-primary d-none">0</span>
								{/if}
								<span class="c-header__label--sm-down">{\App\Language::translate($TITLE, $obj->getModuleName())}</span>
							</a>
							{if !empty($CHILD_LINKS)}
								<ul class="dropdown-menu">
									{foreach key=index item=obj from=$CHILD_LINKS}
										{if $obj->getLabel() eq NULL}
											<li class="dropdown-divider"></li>
										{else}
											{assign var="id" value=$obj->getId()}
											{assign var="href" value=$obj->getUrl()}
											{assign var="label" value=$obj->getLabel()}
											{assign var="onclick" value=""}
											{if stripos($obj->getUrl(), 'javascript:') === 0}
												{assign var="onclick" value="onclick="|cat:$href}
												{assign var="href" value="javascript:;"}
											{/if}
											<li>
												<a class="dropdown-item" href="{$href}" target="{$obj->target}" {$onclick}
													id="menubar_item_right_{Vtiger_Util_Helper::replaceSpaceWithUnderScores($label)}"
													{if $obj->linkdata && is_array($obj->linkdata)}
														{foreach item=DATA_VALUE key=DATA_NAME from=$obj->linkdata}data-{$DATA_NAME}="{$DATA_VALUE}" {/foreach}
													{/if}>
													{\App\Language::translate($label)}
												</a>
											</li>
										{/if}
									{/foreach}
								</ul>
							{/if}
						{/if}
					{/foreach}
					<div class="o-action-menu__item">
						<div class="dropdown">
							<a class="c-modernProfileToggle dropdown-toggle js-popover-tooltip dropdownMenu"
								id="showUserQuickMenuBtn" data-js="popover" data-toggle="dropdown" data-boundary="window"
								data-content="{\App\Language::translate('LBL_MY_PREFERENCES')}" href="#" role="button">
								{assign var="IMAGE" value=$CURRENT_USER->getImage()}
								{if $IMAGE}
									<div class="c-modernProfileToggle__name">
										<img src="{$IMAGE['url']}" alt="{$CURRENT_USER->getName()}" title="{$CURRENT_USER->getName()}" class="c-user-avatar-small">
										{$CURRENT_USER->getDetail('first_name')}
									</div>
								{else}
									<div class="c-modernProfileToggle__name">
										<i class="ti ti-user-circle" title="{\App\Language::translate('LBL_MY_PREFERENCES')}"></i>
										{$CURRENT_USER->getDetail('first_name')}
									</div>
								{/if}
							</a>
							{include file=\App\Layout::getTemplatePath('UserQuickMenu.tpl', $MODULE)}
						</div>
					</div>
				</div>
			</nav>
		</div>
	</header>
	{if !empty($QUICKCREATE_MODULES_PARENT)}
		{include file=\App\Layout::getTemplatePath('QuickCreateModal.tpl')}
	{/if}
	<!-- /tpl-Base-BodyHeader -->
{/strip}
