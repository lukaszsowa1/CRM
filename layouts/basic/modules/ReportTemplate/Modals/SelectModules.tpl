{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-ReportTemplate-Modals-SelectModules -->
	<div class="js-validation-engine-container">
		<form>
			<div class="modal-body">
				<label class="font-weight-bold">{\App\Language::translate('LBL_PRIMARY_DATA_SOURCE', $MODULE_NAME)}</label>
				<select class="js-base-module form-control select2" data-validation-engine="validate[required]">
					<option value="" disabled selected hidden>{\App\Language::translate('LBL_SELECT_PRIMARY_DATA_SOURCE', $MODULE_NAME)}</option>
					{foreach from=$ALL_MODULES item=MODULE_MODEL }
						<option value="{$MODULE_MODEL->getName()}">
							{\App\Language::translate($MODULE_MODEL->getName(), $MODULE_MODEL->getName())}
						</option>
					{/foreach}
				</select>
				<div class="row js-related-modules-container mt-3 ml-0 mr-0">
				</div>
				<div class="modal-footer p-0 mt-2">
					<button class="btn btn-primary js-save-data-source-modules m-0">
						<span class="fa-solid fa-plus mr-1"></span>
						{\App\Language::translate('LBL_SET_REPORT_SOURCES', $MODULE_NAME)}
					</button>
					<a href="{$MODULE_MODEL->getListViewUrl()}" class="btn btn-outline-primary js-cancel-data-source-modules">
						<span class="fas fa-times mr-1"></span> {\App\Language::translate('LBL_CANCEL', $MODULE_NAME)}
					</a>
				</div>
			</div>
		</form>
	</div>
	<!-- /tpl-ReportTemplate-Modals-SelectModules -->
{/strip}
