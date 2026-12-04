<?php
/**
 * Custom: PDF z podsumowaniem procesu zapytania ofertowego (wszystkie etapy: czasy, listy kontrolne,
 * dokumenty, notatki, łańcuch sprzedaży). Przycisk na etapie „Zakończenie” w zakładce „Proces”.
 *
 * GET index.php?module=SQuoteEnquiries&action=ProcessPdf&record=ID
 * Wymaga prawa podglądu zapytania; treść: custom/layouts/basic/modules/SQuoteEnquiries/Detail/ProcessPdf.tpl.
 */
class SQuoteEnquiries_ProcessPdf_Action extends \App\Controller\Action
{
	/** @var Vtiger_Record_Model */
	private $record;

	/** {@inheritdoc} */
	public function checkPermission(App\Request $request)
	{
		$recordId = $request->getInteger('record');
		$moduleName = $request->getModule();
		if (!$recordId || $moduleName !== \App\Record::getType($recordId) || !\App\Privilege::isPermitted($moduleName, 'DetailView', $recordId)) {
			throw new \App\Exceptions\NoPermittedToRecord('ERR_NO_PERMISSIONS_FOR_THE_RECORD', 406);
		}
		$this->record = Vtiger_Record_Model::getInstanceById($recordId, $moduleName);
	}

	/** {@inheritdoc} Pobranie pliku – tylko odczyt, bez tokenu zapisu. */
	public function validateRequest(App\Request $request)
	{
		$request->validateReadAccess();
	}

	/**
	 * HTML dokumentu PDF.
	 *
	 * @return string
	 */
	public function getHtml(): string
	{
		$process = new SQuoteEnquiries_Process_Model($this->record);
		$viewer = new \App\Viewer();
		$viewer->assign('MODULE_NAME', $this->record->getModuleName());
		$viewer->assign('S', $process->getSummary());
		return $viewer->view('Detail/ProcessPdf.tpl', $this->record->getModuleName(), true);
	}

	/** {@inheritdoc} */
	public function process(App\Request $request)
	{
		$number = (string) $this->record->get('squoteenquiries_no');
		$pdf = new \App\Pdf\Drivers\YetiForcePDF();
		$pdf->setPageSize('A4', 'P');
		$pdf->setMargins(['left' => 36, 'right' => 36, 'top' => 36, 'bottom' => 46, 'header' => 0, 'footer' => 18]);
		$pdf->setTitle('Podsumowanie procesu ' . ($number ?: $this->record->getName()));
		$pdf->setAuthor(\App\User::getCurrentUserModel()->getName());
		$pdf->setCreator('YetiForce CRM');
		$pdf->setFooter('<table style="width:100%;font-family:\'DejaVu Sans\';font-size:7px;color:#667085;"><tr>'
			. '<td style="width:70%;">Podsumowanie procesu zapytania ' . \App\Purifier::encodeHtml($number) . '</td>'
			. '<td style="width:30%;text-align:right;">Strona {p} z {a}</td></tr></table>');
		$pdf->setBody($this->getHtml());
		$pdf->setFileName('Proces_' . preg_replace('/[^\w\-]+/u', '_', $number ?: (string) $this->record->getId()));
		$pdf->output('', 'D');
	}
}
