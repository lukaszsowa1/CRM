<?php
/**
 * Mail account type enum file.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Mail\Account\Entity\Enum;

enum MailBoxType: int
{
	/** @var int Mailbox visibility: private */
	case PRIVATE = 1;
	/** @var int Mailbox visibility: may be publicly available */
	case PUBLIC = 0;
}
