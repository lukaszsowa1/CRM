<?php

/**
 * KSeF Invoice Action Verificator Interface.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Invoice\ActionVerificator;

use Vtiger_Record_Model;

/**
 * KSeF Invoice Action Verificator Interface.
 */
interface ActionVerificatorInterface
{
	public function __construct(Vtiger_Record_Model $recordModel);

	public function isAllowedToSend(): bool;

	public function isAllowedToReSend(): bool;
}
