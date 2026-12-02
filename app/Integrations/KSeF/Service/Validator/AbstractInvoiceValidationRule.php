<?php

/**
 * KSeF invoice validation rule abstract class file.
 *
 * @package   KSeF
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Validator;

abstract class AbstractInvoiceValidationRule implements InvoiceValidationRuleInterface
{
	/**
	 * Last validation error message.
	 *
	 * @var string|null
	 */
	protected ?string $errorMessage = null;

	/**
	 * Get the last error message.
	 *
	 * @return string|null
	 */
	public function getErrorMessage(): ?string
	{
		return $this->errorMessage;
	}

	/**
	 * Set the error message.
	 *
	 * @param string $message
	 *
	 * @return void
	 */
	protected function setErrorMessage(string $message): void
	{
		$this->errorMessage = $message;
	}
}
