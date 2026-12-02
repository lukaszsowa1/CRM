{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<p class="{if $FORMULA_COLUMN_ID} d-none {/if} c-modernBlockListElement js-selected-columns"
		data-field-formula-id="{$FORMULA_ID}"
		data-column-formula-id="{$FORMULA_COLUMN_ID}"
		data-field-order-by="{$ORDER_BY}"
		data-field-expression="{$FIELD_EXPRESSION}"
		data-field-function="{$FIELD_FUNCTION}">
		{if $ICON}
			<i class="c-modernBlockListElement__icon {$ICON}"></i>
		{/if}
		<span class="c-modernBlockListElement__title">{$SELECTED_FIELD}</span>
		{if !$FORMULA_ID}
			<span class="js-sort-container-element">
				<button type="button" class="btn btn-outline-primary btn--square js-sort-order-button" data-js="click">
					<i class="js-popover-tooltip ti ti-sort-ascending {if $ORDER_BY eq 'ASC'}  js-sort-icon-active {else} d-none {/if} js-sort-icon"
						data-val="{\App\Db::ASC}"
						data-content="{\App\Language::translate('LBL_SORT_ASCENDING', $MODULE_NAME)}"
						title="{\App\Language::translate('LBL_SORT_ASCENDING', $MODULE_NAME)}"></i>
					<i class="js-popover-tooltip ti ti-sort-descending {if $ORDER_BY eq 'DESC'}  js-sort-icon-active {else} d-none {/if} js-sort-icon"
						data-val="{\App\Db::DESC}"
						data-content="{\App\Language::translate('LBL_SORT_DESCENDING', $MODULE_NAME)}"
						title="{\App\Language::translate('LBL_SORT_DESCENDING', $MODULE_NAME)}"></i>
					<i class="js-popover-tooltip ti ti-arrows-sort js-sort-icon {if !$ORDER_BY}  js-sort-icon-active {else} d-none {/if}"
						data-val=""
						data-content="{\App\Language::translate('LBL_SELECT_SORT_ORDER', $MODULE_NAME)}"
						title="{\App\Language::translate('LBL_SELECT_SORT_ORDER', $MODULE_NAME)}"></i>
				</button>
			</span>
		{/if}
		{if $FORMULA_ID}
			<span class="js-popover-tooltip js-edit-formula u-cursor-pointer mr-1"
				data-content="{\App\Language::translate('LBL_EDIT_FORMULA', $MODULE_NAME)}"
				title="{\App\Language::translate('LBL_EDIT_FORMULA', $MODULE_NAME)}">
				<button type="button" class="btn btn--square btn-outline-primary ">
					<span class="ti ti-pencil"></span>
				</button>
			</span>
		{/if}
		{if !$FORMULA_COLUMN_ID}
			<button type="button" class="btn btn--square btn-primary js-remove-selected-column u-cursor-pointer js-popover-tooltip"
				data-content="{\App\Language::translate('LBL_REMOVE_COLUMN', $MODULE_NAME)}"
				title="{\App\Language::translate('LBL_REMOVE_COLUMN', $MODULE_NAME)}">
				<i class="ti ti-trash"></i>
			</button>
		{/if}
	</p>
{/strip}
