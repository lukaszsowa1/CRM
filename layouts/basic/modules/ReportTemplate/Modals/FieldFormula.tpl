{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<!-- tpl-ReportTemplate-Modals-FieldFormula -->
	<div class="js-validation-engine-container">
		<form>
			<div class="modal-body">
				<div class="row">
					<div class="col-md-12">
						<div class="js-report-formula-container">
							<div class="row mt-2">
								<div class="col-md-3">
									<label class="font-weight-bold">{\App\Language::translate('LBL_SELECT_FUNCTION', $MODULE_NAME)}</label>
									<select class="form-control select2 js-select-formula-method" data-validation-engine="validate[required]">
										<option value="" disabled selected hidden>{\App\Language::translate('LBL_SELECT', $MODULE_NAME)}</option>
										{foreach from=$FUNCTION_TYPES key=VALUE item=FUNCTION}
											<option data-function-sign="{$FUNCTION['sign']}" value="{$VALUE}">{\App\Language::translate($FUNCTION['label'], $MODULE_NAME)}</option>
										{/foreach}
									</select>
									<button type="button" class="btn btn-primary js-add-function-field font-weight-bold mt-3 w-100 text-justify">
										<span class="fas fa-plus mr-1 "></span>
										{\App\Language::translate('LBL_ADD_FIELD', $MODULE_NAME)}
									</button>
								</div>
								<div class="col-md-9 js-field-function-container">
									<div class="js-report-function-field mb-1">
										<label class="font-weight-bold">{\App\Language::translate('LBL_FIELDS', $MODULE_NAME)}</label>
										<select class="form-control select2 js-formula-field-select" data-validation-engine="validate[required]">
											{include file=\App\Layout::getTemplatePath('FieldSelectOption.tpl', $MODULE_NAME) AGGREGATE_FIELDS=$AGGREGATE_FIELDS}
										</select>
										<span class="js-function-method font-weight-bold ml-1"></span>
									</div>
									<div class="js-report-function-field">
										<select class="form-control select2 js-formula-field-select" data-validation-engine="validate[required]">
											{include file=\App\Layout::getTemplatePath('FieldSelectOption.tpl', $MODULE_NAME) AGGREGATE_FIELDS=$AGGREGATE_FIELDS}
										</select>
									</div>
									<div class="d-none js-base-function-field mt-1">
										<div class="row">
											<div class="col-md-10 p-0 pl-3">
												<span class="js-function-method font-weight-bold ml-1"></span>
												<select class="form-control js-formula-field-select" data-validation-engine="validate[required]">
													{include file=\App\Layout::getTemplatePath('FieldSelectOption.tpl', $MODULE_NAME) AGGREGATE_FIELDS=$AGGREGATE_FIELDS}
												</select>
											</div>
											<div class="col-md-2 p-0 pl-3 mt-4">
												<button class="btn btn-outline-primary js-remove-field-formula float-right mr-3">
													<span class="fa-solid fa-trash"></span>
												</button>
											</div>
										</div>

									</div>
								</div>
								<div class="col-md-1 d-none">
									<button class="btn btn-outline-primary js-remove-field-formula">
										<span class="fa-solid fa-trash"></span>
									</button>
								</div>
								<div class="col-md-2 d-none">
									<button class="btn btn-outline-primary ">
										<span class="fa-solid fa-check"></span>
										VALID?
									</button>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer p-0 mt-4">
					<button class="btn btn-primary js-save-formulas m-0 font-weight-bold">
						<span class="fas fa-check mr-1"></span>
						{\App\Language::translate('LBL_SAVE_FORMULAS', $MODULE_NAME)}
					</button>
					<button class="btn btn-outline-primary" type="reset" data-dismiss="modal">
						<span class="fas fa-times mr-1"></span>
						{\App\Language::translate('LBL_CANCEL', $MODULE_NAME)}
					</button>
				</div>
			</div>
		</form>
	</div>
	<!-- /tpl-ReportTemplate-Modals-FieldFormula -->
{/strip}
