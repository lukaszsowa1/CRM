<?php
/**
 * KSeF Invoice Validation Rule Interface.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Validator;

/**
 * Interface for KSeF invoice XML validation rules.
 *
 * Each rule validates a single aspect of the KSeF FA(3) XML structure.
 * Rules receive the SimpleXMLElement with registered namespaces stripped.
 */
interface InvoiceValidationRuleInterface
{
	/**
	 * Get the last validation error message.
	 *
	 * @return string|null null when validation passed
	 */
	public function getErrorMessage(): ?string;

	/**
	 * Validate KSeF invoice XML.
	 *
	 * @param \SimpleXMLElement $xml root <Faktura> element
	 *
	 * @return bool true if valid
	 */
	public function validateXml(\SimpleXMLElement $xml): bool;
}
