<?php
/**
 * Validator class interface
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author Leszek Koziatek <l.koziatek@yetiforce.com>
 */
declare(strict_types=1);

namespace App\DocumentBuilder;

/** ValidatorInterface class */
interface ValidatorInterface
{
	/** Validate record */
	public function validate(array $data): void;
}
