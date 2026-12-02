<?php

/**
 * KSeF Builder FaSettlementInvoiceRule rule class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Builder\Rules;

use App\Integrations\KSeF\Model\Enum\Type;
use App\Integrations\KSeF\Service\Calculator\InvoiceCalculatorFactory;
use App\Integrations\KSeF\Service\Mapper\MapperService;
use App\Integrations\KSeF\Service\Mapper\Resolver\RecordValueResolver;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\FakturaZaliczkowa;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\NrKSeFFaZaliczkowejGroup;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\NrKSeFZNGroup;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\NrFaZaliczkowej;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\NrKSeFFaZaliczkowej;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\RodzajFaktury;

/**
 * KSeF Builder FaSettlementInvoiceRule rule class.
 */
class FaSettlementInvoiceRule implements RuleInterface
{
	private ?MapperService $mapperService = null;

	/** {@inheritDoc} */
	public function apply(array &$target, MapperService $mapperService): void
	{
		$this->mapperService = $mapperService;

		$advancesInvoicesListNode = [];
		if (RodzajFaktury::Roz === $target['//Fa/RodzajFaktury']) {
			$invoices = $this->getRelatedInvoice($mapperService->getRecord());
			foreach ($invoices as [$ksefNumber, $customNumber]) {
				if (empty($ksefNumber)) {
					$details = new NrKSeFZNGroup(
						nrFaZaliczkowej: new NrFaZaliczkowej($customNumber),
					);
				} else {
					$details = new NrKSeFFaZaliczkowejGroup(new NrKSeFFaZaliczkowej($ksefNumber));
				}
				$advancesInvoicesListNode[] = new FakturaZaliczkowa($details);
			}
		}

		$target['fa_fakturaZaliczkowa'] = $advancesInvoicesListNode;
	}

	/**
	 * @param \Vtiger_Record_Model $recordModel
	 *
	 * @return string[]
	 */
	private function getRelatedInvoice(\Vtiger_Record_Model $recordModel): array
	{
		$calculationModel = InvoiceCalculatorFactory::create($recordModel);
		$prepaymentIds = $calculationModel->getPrepayments();
		$data = [];

		foreach ($prepaymentIds as $prepaymentId) {
			$invoiceRecord = \Vtiger_Record_Model::getInstanceById($prepaymentId);
			$mapperServiceOrg = (new MapperService())->buildMapper($invoiceRecord);
			$ksefNumber = $mapperServiceOrg->mapField('yf_ksef_number', Type::STRING, null, RecordValueResolver::class);
			$customNumber = $mapperServiceOrg->mapField('//Fa/P_2', Type::STRING, null, RecordValueResolver::class);
			$data[$prepaymentId] = [$ksefNumber, $customNumber];
		}

		return $data;
	}
}
