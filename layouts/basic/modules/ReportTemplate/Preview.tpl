{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<div class="row">
		<div class="col-md-12">
			{if isset($PREVIEW_DATA) AND !empty($PREVIEW_DATA)}
				<div class="table-responsive">
					<table class="table tableBorderHeadBody listViewEntriesTable medium listViewActive js-fixed-thead">
						<thead>
							<tr>
								<th class="listViewHeaders">
									{\App\Language::translate('LBL_ITEM_NUMBER')}
								</th>
								{foreach from=$PREVIEW_HEADERS key=FIELD_NAME item=FIELD_LABEL}
									<th class="listViewHeaders">
										{$FIELD_LABEL|escape}
									</th>
								{/foreach}
							</tr>
						</thead>
						<tbody>
							{$counter=1}
							{foreach from=$PREVIEW_DATA key=KEY item=ITEM}
								<tr class="listViewEntries">
									<td>
										{$counter++}
									</td>
									{foreach from=$ITEM key=ITEM_KEY item=ITEM_ITEM}
										<td class="listViewEntryValue noWrap medium">
											{$ITEM_ITEM|escape}
										</td>
									{/foreach}
								</tr>
							{/foreach}
						</tbody>
					</table>
				</div>
			{else}
				<p class="text-center">{\App\Language::translate('LBL_NONE_DATA', $MODULE_NAME)} </p>
			{/if}
		</div>
	</div>
{/strip}
