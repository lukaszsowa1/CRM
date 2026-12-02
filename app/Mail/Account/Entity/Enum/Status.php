<?php
/**
 * Mail account statsu enum file.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Mail\Account\Entity\Enum;

enum Status: string
{
	/** @var string Mailbox Status: Active */
	case STATUS_ACTIVE = 'PLL_ACTIVE';
	/** @var string Mailbox Status: Inactive */
	case STATUS_INACTIVE = 'PLL_INACTIVE';
	/** @var string Mailbox Status: Locked */
	case STATUS_LOCKED = 'PLL_LOCKED';
}
