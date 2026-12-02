<?php

/**
 * KSeF Invoice Action Verificator for FInvoice module. Verificates if action can be performed.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Invoice\ActionVerificator;

use App\Integrations\KSeF\Model\Enum\Status;
use App\Integrations\KSeF\Repository\CertificateRepository;
use App\Integrations\KSeF\Repository\QueueRepository;

/**
 * KSeF Invoice Action Verificator for FInvoice module. Verificates if action can be performed.
 */
class FInvoiceActionVerificator implements ActionVerificatorInterface
{
	/** @var \Vtiger_Record_Model FInvoice record model instance */
	private \Vtiger_Record_Model $recordModel;

	public function __construct(\Vtiger_Record_Model $recordModel)
	{
		$this->recordModel = $recordModel;
	}

	public function isAllowedToSend(): bool
	{
		return 'PLL_ACCEPTED' === $this->recordModel->get('finvoice_status')
			&& 1 !== $this->recordModel->get('ksef_disable')
			&& !$this->recordModel->get('ksef_number')
			&& $this->recordModel->get('multicompanyid')
			&& (new CertificateRepository())->findByCompanyId($this->recordModel->get('multicompanyid'))
			&& !(new QueueRepository())->exists($this->recordModel->getId());
	}

	public function isAllowedToReSend(): bool
	{
		return 'PLL_ACCEPTED' === $this->recordModel->get('finvoice_status')
			&& 1 !== $this->recordModel->get('ksef_disable')
			&& !$this->recordModel->get('ksef_number')
			&& $this->recordModel->get('multicompanyid')
			&& (new CertificateRepository())->findByCompanyId($this->recordModel->get('multicompanyid'))
			&& Status::ERROR->value === (new QueueRepository())->getLastStatus($this->recordModel->getId());
	}
}
