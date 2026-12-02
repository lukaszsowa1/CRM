{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-ReportTemplate-Modals-RelatedModules -->
	<div class="col-md-12 p-0 js-relation-container mb-3">
		{if empty($MODULE_RELATIONS) && empty($ALL_MODULES)}
			<p class="text-danger font-weight-bold">{\App\Language::translate('LBL_NONE_RELATIONS', $MODULE_NAME)}</p>
		{else}
			<p class="font-weight-bold">
				<span class="fa-solid fa-up-long mr-2"></span>
				{\App\Language::translate('LBL_SELECT_REFERENCES_AND_RELATIONS', $MODULE_NAME)}
			</p>
			<select class="js-related-module form-control select2" multiple>
				{if $REFERENCE_MODULES}
					{foreach from=$REFERENCE_MODULES item=REFERENCE_MODULE_LIST key=REFERENCE_BASE_MODULE}
						<optgroup label="{\App\Language::translate('LBL_REFERENCE_MODULES_WITH', $MODULE_NAME)} {\App\Language::translate($REFERENCE_BASE_MODULE, $REFERENCE_BASE_MODULE)}">
							{foreach from=$REFERENCE_MODULE_LIST item=REFERENCE_MODULE}
								<option value="{$REFERENCE_MODULE}" data-reference-base-module="{$REFERENCE_BASE_MODULE}">
									{\App\Language::translate($REFERENCE_MODULE, $REFERENCE_MODULE)}
								</option>
							{/foreach}
						</optgroup>
					{/foreach}
				{/if}
				{if $MODULE_RELATIONS}
					{foreach from=$MODULE_RELATIONS key=RELATED_WITH item=RELATION_LIST}
						<optgroup label="{\App\Language::translate('LBL_RELATED_MODULES_WITH', $MODULE_NAME)} {\App\Language::translate($RELATED_WITH, $RELATED_WITH)}">
							{foreach from=$RELATION_LIST item=RELATION}
								<option value="{$RELATION->getId()}">
									{\App\Language::translate($RELATION->get('label'), $RELATION->get('relatedModuleName'))}
								</option>
							{{/foreach}}
						{/foreach}
					</optgroup>
				{/if}
				{if $ADVANCED_MODULES}
					{foreach from=$ADVANCED_MODULES key=BASE_ADV_MODULE item=ADV_MODULES}
						<optgroup label="{\App\Language::translate('LBL_ADVANCED_MODULES_RELATED_WITH', $MODULE_NAME)} {\App\Language::translate($BASE_ADV_MODULE, $BASE_ADV_MODULE)}">
							{foreach from=$ADV_MODULES item=MODULE_NAME}
								<option data-related-adv-module="1" value="{$MODULE_NAME}">
									{\App\Language::translate($MODULE_NAME, $MODULE_NAME)}
								</option>
							{/foreach}
						</optgroup>
					{/foreach}
				{/if}
				{if $ALL_MODULES_WHEN_USER}
					<optgroup label="{\App\Language::translate('LBL_USER_MODULES', $MODULE_NAME)}">
						{foreach from=$ALL_MODULES_WHEN_USER item=MODULE_MODEL }
							{assign var=RELATED_MODULE_NAME value=$MODULE_MODEL->getName()}
							<option value="{$RELATED_MODULE_NAME}" data-reference-base-module="Users">
								{\App\Language::translate($RELATED_MODULE_NAME, $RELATED_MODULE_NAME)}
							</option>
						{/foreach}
					</optgroup>
				{/if}
			</select>
		{/if}
	</div>
	<!-- /tpl-ReportTemplate-Modals-RelatedModules -->
{/strip}
