<?php
/**
 * Custom: podgląd zapytania ofertowego – dodatkowa zakładka „Proces” (pierwsza na liście zakładek).
 * Treść zakładki: SQuoteEnquiries_Detail_View::showProcess(), model: SQuoteEnquiries_Process_Model.
 */
class SQuoteEnquiries_DetailView_Model extends Vtiger_DetailView_Model
{
	/** @var string Etykieta zakładki (tłumaczenie w custom/languages/xx/SQuoteEnquiries.json). */
	public const PROCESS_TAB = 'LBL_PROCESS';

	/** {@inheritdoc} */
	public function getDetailViewRelatedLinks()
	{
		$links = parent::getDetailViewRelatedLinks();
		array_unshift($links, [
			'linktype' => 'DETAILVIEWTAB',
			'linklabel' => self::PROCESS_TAB,
			'linkKey' => self::PROCESS_TAB,
			'linkurl' => $this->getRecord()->getDetailViewUrl() . '&mode=showProcess',
			'linkicon' => '',
			'related' => 'Process',
		]);
		return $links;
	}
}
