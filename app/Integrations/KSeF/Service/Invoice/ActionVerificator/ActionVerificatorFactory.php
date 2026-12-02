<?php

/**
 * Verifacator factory for KSeF invoice actions. Verificates if action can be performed.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Invoice\ActionVerificator;

use App\Integrations\KSeF\KSeF;
use App\Integrations\KSeF\Model\Enum\Mode;
use App\Integrations\KSeF\Model\Enum\Status;
use App\Integrations\KSeF\Repository\CertificateRepository;
use App\Integrations\KSeF\Repository\QueueRepository;
use App\Integrations\KSeF\Service\Builder\InvoiceBuilder;
use App\Integrations\KSeF\Service\Mapper\MapperService;
use N1ebieski\KSEFClient\DTOs\Requests\Sessions\Faktura;
use Vtiger_Record_Model;

/**
 * KSeF Invoice Action Verificator Factory. Creates appropriate action verificator based on the module.
 */
abstract class ActionVerificatorFactory
{
	static public function make(Vtiger_Record_Model $recordModel): ?ActionVerificatorInterface
	{
		return match ($recordModel->getModuleName()) {
			'FInvoice' => new FInvoiceActionVerificator($recordModel),
			'FCorectingInvoice' => new FCorectingInvoiceActionVerificator($recordModel),
			default => null,
		};

	}
}
