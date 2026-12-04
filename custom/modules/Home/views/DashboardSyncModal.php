<?php
/**
 * Custom: okno „Konfiguracja pulpitów” – podgląd układów per rola (z custom/config/dashboards.php)
 * i przycisk „Synchronizuj”, który zapisuje je do bazy (Home_DashboardSync_Action, mode=apply).
 * Okno pokazuje tylko zakładkę główną (bez np. kanbana zapytań); synchronizacja zapisuje wszystkie zakładki.
 * Tylko administrator.
 */
class Home_DashboardSyncModal_View extends \App\Controller\Modal
{
	/** {@inheritdoc} */
	public $modalSize = 'modal-xl';

	/** {@inheritdoc} */
	public $modalIcon = 'ti ti-layout-dashboard';

	/** {@inheritdoc} */
	public $successBtn = 'Synchronizuj';

	/** {@inheritdoc} */
	public $successBtnIcon = 'ti ti-refresh';

	/** {@inheritdoc} */
	public $dangerBtn = 'LBL_CLOSE';

	/** {@inheritdoc} */
	protected $pageTitle = 'Konfiguracja pulpitów';

	/** {@inheritdoc} */
	public function checkPermission(App\Request $request)
	{
		if (!\App\User::getCurrentUserModel()->isAdmin()) {
			throw new \App\Exceptions\NoPermitted('LBL_PERMISSION_DENIED', 406);
		}
	}

	/** {@inheritdoc} */
	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		try {
			$viewer->assign('RESULT', Home_DashboardSync_Model::onlyMainTab((new Home_DashboardSync_Model())->run(true)));
			$viewer->assign('ERROR', '');
		} catch (\Throwable $e) {
			$viewer->assign('RESULT', ['roles' => [], 'lines' => [], 'changes' => 0, 'summary' => '']);
			$viewer->assign('ERROR', $e->getMessage());
		}
		$viewer->view('DashboardSyncModal.tpl', $request->getModule());
	}
}
