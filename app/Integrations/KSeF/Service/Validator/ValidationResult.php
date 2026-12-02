<?php
/**
 * KSeF Invoice Validator Result.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Validator;

class ValidationResult
{
	private bool $isValid;
	/** @var string[] */
	private array $errors;

	public function __construct(bool $isValid, array $errors = [])
	{
		$this->isValid = $isValid;
		$this->errors = $errors;
	}

	public function isValid(): bool
	{
		return $this->isValid;
	}
	public function getErrors(): array
	{
		return $this->errors;
	}
}
