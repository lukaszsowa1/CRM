{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<div class="processesContainer">
		<div class="o-breadcrumb widget_header row">
			<div class="col-12">
				{include file=\App\Layout::getTemplatePath('BreadCrumbs.tpl', $MODULE_NAME)}
			</div>
		</div>
		<ul id="tabs" class="nav nav-tabs my-2 mr-0" data-tabs="tabs">
			<li class="nav-item"><a href="#timeControlWidget" class="nav-link active" data-toggle="tab">{\App\Language::translate('LBL_TIME_CONTROL_WIDGET', $QUALIFIED_MODULE)}</a></li>
		</ul>
		<div class="tab-pane editViewContainer" id="timeControlWidget" data-type="timeControlWidget">
			<div class="alert alert-info" role="alert">{\App\Language::translate('LBL_TCW_INFO', $QUALIFIED_MODULE)}</div>
			{assign var=TCW_FIELDS value=$MODULE_MODEL->get('timeControlWidget')}
			<div class="btn-group-toggle" data-toggle="buttons">
				<label class="btn c-btn-checkbox {if $TCW_FIELDS.holidays eq 'true'}btn-primary active{else}btn-light{/if} btn-block">
					<span class="far fa-square fa-lg mr-2 c-btn-checkbox--unchecked"></span>
					<span class="far fa-check-square fa-lg mr-2 c-btn-checkbox--checked"></span>
					<input autocomplete="off" type="checkbox" name="holidays" {if $TCW_FIELDS.holidays eq 'true'}checked{/if}> {\App\Language::translate('LBL_HOLIDAYS', $QUALIFIED_MODULE)}
				</label>
				<label class="btn c-btn-checkbox {if $TCW_FIELDS.workingDays eq 'true'}btn-primary active{else}btn-light{/if} btn-block">
					<span class="far fa-square fa-lg mr-2 c-btn-checkbox--unchecked"></span>
					<span class="far fa-check-square fa-lg mr-2 c-btn-checkbox--checked"></span>
					<input autocomplete="off" type="checkbox" name="workingDays" {if $TCW_FIELDS.workingDays eq 'true'}checked{/if}> {\App\Language::translate('LBL_WORKING_DAYS', $QUALIFIED_MODULE)}
				</label>
				<label class="btn c-btn-checkbox {if $TCW_FIELDS.workingTime eq 'true'}btn-primary active{else}btn-light{/if} btn-block">
					<span class="far fa-square fa-lg mr-2 c-btn-checkbox--unchecked"></span>
					<span class="far fa-check-square fa-lg mr-2 c-btn-checkbox--checked"></span>
					<input autocomplete="off" type="checkbox" name="workingTime" {if $TCW_FIELDS.workingTime eq 'true'}checked{/if}> {\App\Language::translate('LBL_WORKING_TIME', $QUALIFIED_MODULE)}
				</label>
			</div>
		</div>
	</div>
	{strip}
