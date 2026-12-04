<?php
/**
 * Custom: akcja przycisku „Synchronizuj pulpity” (tylko administrator).
 *
 * POST index.php?module=Home&action=DashboardSync&mode=preview|apply
 * preview – podgląd zmian (nic nie zapisuje), apply – zapis.
 * Zapytanie musi przyjść z aplikacji (POST + token CSRF – validateWriteAccess).
 */
class Home_DashboardSync_Action extends \App\Controller\Action
{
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
		$response = new Vtiger_Response();
		try {
			$result = (new Home_DashboardSync_Model())->run('apply' !== $request->getByType('mode', \App\Purifier::ALNUM));
			\App\Log::info('Dashboard sync by user ' . \App\User::getCurrentUserId() . ': ' . $result['summary'] . ' ' . implode(' | ', $result['lines']));
			$response->setResult($result);
		} catch (\Throwable $e) {
			\App\Log::error('Dashboard sync failed: ' . $e->getMessage());
			$response->setError(500, $e->getMessage());
		}
		$response->emit();
	}
}
