{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{strip}
	<div class="" id="salesProcessesContainer">
		<div class="o-breadcrumb widget_header row">
			<div class="col-12">
				{include file=\App\Layout::getTemplatePath('BreadCrumbs.tpl', $MODULE_NAME)}
			</div>
		</div>
		<ul id="tabs" class="nav nav-tabs mt-1 layoutTabs massEditTabs" data-tabs="tabs">
			<li class="nav-item"><a class="nav-link active" href="#popup" data-toggle="tab">{\App\Language::translate('LBL_PRODUCTS_AND_SERVICES_POPUP', $QUALIFIED_MODULE)} </a></li>
		</ul>
		{assign var=CONFIG value=$MODULE_MODEL->getConfig()}
		<div class="tab-content layoutContent">
			<div class="tab-pane active" id="popup">
				{assign var=POPUP value=$CONFIG['popup']}
				<div class="btn-group-toggle" data-toggle="buttons">
					<label class="btn c-btn-checkbox {if $POPUP['limit_product_service'] eq 'true'}btn-primary active{else}btn-light{/if} btn-block">
						<span class="far fa-square fa-lg mr-2 c-btn-checkbox--unchecked"></span>
						<span class="far fa-check-square fa-lg mr-2 c-btn-checkbox--checked"></span>
						<input id="limit_product_service" autocomplete="off" class="configField" type="checkbox" name="limit_product_service" data-type="popup" {if $POPUP['limit_product_service'] eq 'true'}checked="" {/if}>
						<span>{\App\Language::translate('LBL_LIMIT_PRODUCT_AND_SERVICE', $QUALIFIED_MODULE)}</span>
					</label>
				</div>
			</div>
		</div>
	</div>
{/strip}
