{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}

<div class="autologinContainer">
	<div class="o-breadcrumb widget_header row">
		<div class="col-12">
			{include file=\App\Layout::getTemplatePath('BreadCrumbs.tpl', $MODULE_NAME)}
		</div>
	</div>
	{assign var=ALL_ACTIVEUSER_LIST value=\App\Fields\Owner::getInstance()->getAccessibleUsers()}
	<div>
		<table class="table themeTableColor userTable">
			<thead>
				<tr class="blockHeader">
					<th class="mediumWidthType">
						<span>{\App\Language::translate('LBL_RC_USER', $QUALIFIED_MODULE)}</span>
					</th>
					<th class="mediumWidthType">
						<span>{\App\Language::translate('LBL_CRM_USER', $QUALIFIED_MODULE)}</span>
					</th>
				</tr>
			</thead>
			<tbody>
				{assign var=CURRENT_USER_ID value=$USER_MODEL->getId()}
				{foreach from=$MAIL_ACCOUNTS key=KEY item=MAIL_ACCOUNT}
					{assign var=USERS value=$MAIL_ACCOUNT->getAutologinUsers()}
					<tr data-id="{$MAIL_ACCOUNT->getId()}">
						<td><label>{$MAIL_ACCOUNT->getLogin()|escape}</label></td>
						<td>
							<select class="select2 users form-control" multiple name="users">
								{foreach key=OWNER_ID item=OWNER_NAME from=$ALL_ACTIVEUSER_LIST}
									<option value="{$OWNER_ID}" {if in_array($OWNER_ID, $USERS)} selected {/if} data-userId="{$CURRENT_USER_ID}">{$OWNER_NAME}</option>
								{/foreach}
							</select>
						</td>
					</tr>
				{/foreach}
			</tbody>
		</table>
	</div>
</div>
</div>
