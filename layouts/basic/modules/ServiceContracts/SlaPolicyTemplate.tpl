{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-ServiceContracts-SlaPolicyTemplate -->
	<div class="col-12">
		<table class="table js-sla-policy-template-table">
			<thead>
				<tr>
					<th></th>
					<th>{\App\Language::translate('LBL_POLICY_NAME', $MODULE_NAME)}</th>
					<th>{\App\Language::translate('LBL_OPERATIONAL_HOURS', $MODULE_NAME)}</th>
					<th>{\App\Language::translate('LBL_REACTION_TIME', $MODULE_NAME)}</th>
					<th>{\App\Language::translate('LBL_IDLE_TIME', $MODULE_NAME)}</th>
					<th>{\App\Language::translate('LBL_RESOLVE_TIME', $MODULE_NAME)}</th>
				</tr>
			</thead>
			<tbody>
				{foreach from=\App\Utils\ServiceContracts::getSlaPolicyByModule($TARGET_MODULE_ID) item=ROW key=key name=slaTemplates}
					{assign var="SLA_RECORD" value=Settings_SlaPolicy_Record_Model::getCleanInstance()->setData($ROW)}
					<tr>
						<td><input type="radio" name="policy_id" value="{$ROW['id']}" {if $SELECTED_TEMPLATE === $ROW['id'] || (!$SELECTED_TEMPLATE && $smarty.foreach.slaTemplates.first)} checked="checked" {/if}></td>
						<td>{$SLA_RECORD->getDisplayValue('name')}</td>
						<td>{$SLA_RECORD->getDisplayValue('operational_hours')}</td>
						<td>{$SLA_RECORD->getDisplayValue('reaction_time')}</td>
						<td>{$SLA_RECORD->getDisplayValue('idle_time')}</td>
						<td>{$SLA_RECORD->getDisplayValue('resolve_time')}</td>
					</tr>
				{/foreach}
			</tbody>
		</table>
	</div>
	<!-- /tpl-ServiceContracts-SlaPolicyTemplate -->
{/strip}
