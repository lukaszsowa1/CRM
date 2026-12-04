{*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
{* Custom: dashboard zablokowany – usunięte przyciski „Predefiniowane widgety”,
   „Dodaj widget z filtru”, „Dodaj wykres z filtru” i „Wyczyść konfigurację”.
   Widgety definiuje plik custom/config/dashboards.php; administrator widzi przycisk
   „Synchronizuj pulpity”, który otwiera okno z podglądem układów per rola
   (Home_DashboardSyncModal_View) i przyciskiem „Synchronizuj”. Przycisk tylko na zakładce głównej
   (Pulpit, id 1) – przy zmianie zakładki przełącza go DashBoard.js (toggleDashboardSyncButton). *}
{strip}
	<!-- tpl-dashboards-DashBoardButtons -->
	<div class="dashboardHeading d-flex ml-auto mb-2 mt-sm-2 pr-sm-1 u-remove-dropdown-icon-down-lg u-w-xs-down-100">
		<input type="hidden" name="selectedModuleName" value="{$MODULE_NAME}">
		{if \App\User::getCurrentUserModel()->isAdmin()}
			<button type="button" class="btn btn-sm btn-light js-show-modal js-dashboard-sync-btn{if isset($CURRENT_DASHBOARD) && 1 != $CURRENT_DASHBOARD} d-none{/if}" data-js="click"
				data-url="index.php?module=Home&view=DashboardSyncModal"
				title="Podgląd układów pulpitów z pliku custom/config/dashboards.php i synchronizacja z bazą">
				<span class="ti ti-refresh mr-1" aria-hidden="true"></span>Synchronizuj pulpity
			</button>
		{/if}
	</div>
	<!-- /tpl-dashboards-DashBoardButtons -->
{/strip}
