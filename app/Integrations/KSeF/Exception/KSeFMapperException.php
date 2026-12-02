<?php

/**
 * KSeF mapper exception class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Exception;

use App\Exceptions\IntegrationException;

/**
 * KSeF mapper exception.
 */
class KSeFMapperException extends IntegrationException implements KSeFExceptionInterface {}
