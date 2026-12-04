<?php
/**
 * Custom: podgląd zapytania ofertowego – tryb showProcess (zakładka „Proces”).
 *
 * GET index.php?module=SQuoteEnquiries&view=Detail&record=ID&mode=showProcess[&step=intake|analysis|verification|closing]
 * GET index.php?module=SQuoteEnquiries&view=Detail&record=ID&mode=showSimilar  – panel „Podobne zapytania z przeszłości” (doładowywany)
 */
class SQuoteEnquiries_Detail_View extends Vtiger_Detail_View
{
	/** {@inheritdoc} */
	public function __construct()
	{
		parent::__construct();
		$this->exposeMethod('showProcess');
		$this->exposeMethod('showProcessSummary');
		$this->exposeMethod('showSimilar');
	}

	/**
	 * Domyślna zakładka podglądu = „Proces” (gdy w adresie nie wskazano innej zakładki ani trybu).
	 * Vtiger_Detail_View::preProcess() zaznacza wtedy zakładkę i ustawia defaultMode = showProcess (z URL zakładki).
	 *
	 * {@inheritdoc}
	 */
	public function preProcess(App\Request $request, $display = true)
	{
		if ($request->isEmpty('mode') && $request->isEmpty('requestMode') && $request->isEmpty('tab_label')) {
			$request->set('tab_label', SQuoteEnquiries_DetailView_Model::PROCESS_TAB);
			// Bez requestMode rodzic nadpisałby tab_label domyślną zakładką użytkownika (Podsumowanie/Szczegóły).
			$request->set('requestMode', 'process');
		}
		parent::preProcess($request, $display);
	}

	/**
	 * Zakładka „Proces”.
	 *
	 * @param App\Request $request
	 *
	 * @return string
	 */
	public function showProcess(App\Request $request)
	{
		$moduleName = $request->getModule();
		$recordModel = $this->record->getRecord();
		$process = new SQuoteEnquiries_Process_Model($recordModel);
		$step = $request->isEmpty('step') ? null : $request->getByType('step', \App\Purifier::ALNUM);
		$viewer = $this->getViewer($request);
		$viewer->assign('RECORD', $recordModel);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('PROCESS', $process->getData($step ?: null));
		$viewer->assign('SHOW_SIMILAR', SQuoteEnquiries_Similar_Model::isApplicable($recordModel));
		return $viewer->view('Detail/Process.tpl', $moduleName, true);
	}

	/**
	 * Treść okna „Podsumowanie procesu” – ten sam szablon co PDF (SQuoteEnquiries_ProcessPdf_Action), w wersji ekranowej.
	 *
	 * GET index.php?module=SQuoteEnquiries&view=Detail&record=ID&mode=showProcessSummary
	 *
	 * @param App\Request $request
	 *
	 * @return string
	 */
	public function showProcessSummary(App\Request $request)
	{
		$recordModel = $this->record->getRecord();
		$viewer = $this->getViewer($request);
		$viewer->assign('MODULE_NAME', $request->getModule());
		$viewer->assign('MODAL', true);
		$viewer->assign('S', (new SQuoteEnquiries_Process_Model($recordModel))->getSummary());
		return $viewer->view('Detail/ProcessPdf.tpl', $request->getModule(), true);
	}

	/**
	 * Panel „Podobne zapytania z przeszłości” w zakładce „Proces” (doładowywany osobnym żądaniem – porównanie z całą historią).
	 *
	 * @param App\Request $request
	 *
	 * @return string
	 */
	public function showSimilar(App\Request $request)
	{
		$recordModel = $this->record->getRecord();
		$viewer = $this->getViewer($request);
		$viewer->assign('MODULE_NAME', $request->getModule());
		$viewer->assign('SIMILAR', SQuoteEnquiries_Similar_Model::isApplicable($recordModel) ? (new SQuoteEnquiries_Similar_Model($recordModel))->getSimilar() : []);
		$viewer->assign('SIMILAR_WEIGHTS', SQuoteEnquiries_Similar_Model::WEIGHTS);
		return $viewer->view('Detail/Similar.tpl', $request->getModule(), true);
	}
}
