<?php

/**
 * KSeF Certificate Type enum file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Model\Certificate\Enum;

enum CertificateType: string
{
	case Authentication = 'Authentication';

	case Offline = 'Offline';
}
