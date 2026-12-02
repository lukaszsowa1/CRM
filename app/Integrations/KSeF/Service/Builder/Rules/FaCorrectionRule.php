<?php

/**
 * KSeF Builder FaCorrectionRule rule class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Builder\Rules;

use App\Integrations\KSeF\Model\Enum\Type;
use App\Integrations\KSeF\Service\Builder\Subject2Builder;
use App\Integrations\KSeF\Service\Builder\Subject3KBuilder;
use App\Integrations\KSeF\Service\Mapper\MapperService;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\Adres;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\DaneFaKorygowanej;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\KorektaGroup;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\NrKSeFGroup;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\NrKSeFNGroup;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\P_15ZKGroup;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\Podmiot2K;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\Podmiot2KDaneIdentyfikacyjne;
use N1ebieski\KSEFClient\Support\Optional;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\AdresL1;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\DataWystFaKorygowanej;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\IDNabywcy;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\KodKraju;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\Nazwa;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\NrFaKorygowanej;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\NrKSeFFaKorygowanej;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\P_15ZK;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\PrzyczynaKorekty;
use N1ebieski\KSEFClient\ValueObjects\Requests\Sessions\TypKorekty;

/**
 * KSeF Builder FaCorrectionRule rule class.
 */
class FaCorrectionRule implements RuleInterface // todo UPDATE
{
	private ?MapperService $mapperService = null;

	/** {@inheritDoc} */
	public function apply(array &$target, MapperService $mapperService): void
	{
		$this->mapperService = $mapperService;

		$recordModel = $mapperService->getRecord();
		$moduleName = $recordModel->getModuleName();
		$correctionNode = [];

		if ('FCorectingInvoice' === $moduleName) {
			$reason = $this->mapperService->mapField('//Fa/PrzyczynaKorekty', Type::STRING);
			$type = match ($this->mapperService->mapField('//Fa/TypKorekty', Type::STRING)) {
				'PLL_ORIGINAL' => TypKorekty::Pierwotna,
				'PLL_CORRECTIVE' => TypKorekty::Korygujaca,
				'PLL_OTHER' => TypKorekty::Inna,
				default => null,
			};

			$originalInvoiceRecord = \Vtiger_Record_Model::getInstanceById($mapperService->mapField('yf_finvoiceid', Type::STRING));
			$mapperServiceOrg = (new MapperService())->buildMapper($originalInvoiceRecord);
			$rule = (new Subject2Builder($mapperServiceOrg))
				->addRule(new Subject2Rule())
				->fillFromRecord();

			$name = $rule->getValue('//Podmiot2/DaneIdentyfikacyjne/Nazwa');
			$address = $rule->getValue('//Podmiot2/Adres/AdresL1');
			$countryCode = $rule->getValue('//Podmiot2/Adres/KodKraju');

			$newRule = (new Subject2Builder($mapperService))
				->addRule(new Subject2Rule())
				->fillFromRecord();
			$newName = $newRule->getValue('//Podmiot2/DaneIdentyfikacyjne/Nazwa');
			$newAddress = $newRule->getValue('//Podmiot2/Adres/AdresL1');
			$newCountryCode = $newRule->getValue('//Podmiot2/Adres/KodKraju');

			$subject2 = null;
			if ($newName !== $name || $newAddress !== $address || $newCountryCode !== $countryCode) {
				$subject2 = new Podmiot2K(
					daneIdentyfikacyjne: new Podmiot2KDaneIdentyfikacyjne(
						$rule->buildValue('', '//Podmiot2/DaneIdentyfikacyjne/NIP'),
						$rule->buildValue(Nazwa::class, '//Podmiot2/DaneIdentyfikacyjne/Nazwa', new Optional()),
					),
					adres: new Adres(
						$rule->buildValue(AdresL1::class, '//Podmiot2/Adres/AdresL1'),
						$rule->buildValue(KodKraju::class, '//Podmiot2/Adres/KodKraju'),
					),
					idNabywcy: new IDNabywcy('1')
				);
			}

			$subject3 = (new Subject3KBuilder($this->mapperService))
				->fillFromRecord()
				->build();

			$podmiot2K = array_filter([$subject2, ...$subject3]);

			$ksefNumber = $mapperServiceOrg->mapField('yf_ksef_number', Type::STRING);
			$number = $mapperServiceOrg->mapField('//Fa/P_2', Type::STRING);
			$date = $mapperServiceOrg->mapField('//Fa/P_1', Type::STRING);

			$details = new DaneFaKorygowanej(
				new DataWystFaKorygowanej($date),
				new NrFaKorygowanej($number),
				(!empty($ksefNumber))
					? new NrKSeFGroup(new NrKSeFFaKorygowanej($ksefNumber))
					: new NrKSeFNGroup(),
			);

			$p15ZK = null;
			$invoiceType = $this->mapperService->mapField('//Fa/RodzajFaktury', Type::STRING);
			if (\in_array($invoiceType, ['PLL_ZAL', 'PLL_ROZ'])) {
				$p15ZK = $this->mapperService->mapField('//Fa/P_15ZK', Type::FLOAT_NULLABLE);
			}
			$correctionNode = new KorektaGroup(
				daneFaKorygowanej: [$details],
				przyczynaKorekty: !empty($reason) ? new PrzyczynaKorekty($reason) : new Optional(),
				typKorekty: !empty($type) ? $type : new Optional(),
				okresFaKorygowanej: new Optional(), /* Not implemented yet */
				nrFaKorygowany: new Optional(), /* Not implemented yet */
				podmiot1K: new Optional(), /* Not implemented yet */
				podmiot2K: $podmiot2K ?: new Optional(),
				p15ZKGroup: null === $p15ZK ? new Optional() : new P_15ZKGroup(
					new P_15ZK($p15ZK),
				)
			);
		}

		$target['fa_korektaGroup'] = $correctionNode;
	}
}
