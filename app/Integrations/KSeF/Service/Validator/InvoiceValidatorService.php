<?php

/**
 * KSeF Invoice Validator Service.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Validator;

/**
 * Orchestrates validation of KSeF invoice XML against a set of rules.
 *
 * Usage — custom rules:
 *   $result = (new InvoiceValidatorService([new NipFormatRule()]))->validate($xmlString);
 *
 * Usage — full standard ruleset:
 *   $result = InvoiceValidatorService::createDefault()->validate($xmlString);
 */
class InvoiceValidatorService
{
	/** @var InvoiceValidationRuleInterface[] */
	private array $rules;

	/**
	 * @param InvoiceValidationRuleInterface[] $rules
	 */
	public function __construct(array $rules = [])
	{
		$this->rules = $rules;
	}

	/**
	 * Create a validator preloaded with the standard KSeF FA(3) ruleset.
	 *
	 * Centralizes rule registration so neither InvoiceService nor any client
	 * class needs to know which rules exist — they just call createDefault().
	 */
	public static function createDefault(): self
	{
		return new self([
			new FaSumsConsistencyRule(),
		]);
	}

	/**
	 * Add a validation rule (fluent).
	 *
	 * @param InvoiceValidationRuleInterface $rule
	 * @return InvoiceValidatorService
	 */
	public function addRule(InvoiceValidationRuleInterface $rule): self
	{
		$this->rules[] = $rule;
		return $this;
	}

	/**
	 * Validate raw KSeF XML string.
	 *
	 * Parses the XML (stripping KSeF namespaces for convenient SimpleXML access)
	 * and runs all rules against the resulting element.
	 *
	 * @param string $xmlContent
	 * @return ValidationResult
	 */
	public function validate(string $xmlContent): ValidationResult
	{
		$xml = $this->parseXml($xmlContent);
		if (null === $xml) {
			return new ValidationResult(false, ['Nie udało się sparsować pliku XML.']);
		}
		return $this->validateParsed($xml);
	}

	/**
	 * Validate an already-parsed SimpleXMLElement (namespace-stripped root <Faktura>).
	 *
	 * @param \SimpleXMLElement $xml
	 * @return ValidationResult
	 */
	public function validateParsed(\SimpleXMLElement $xml): ValidationResult
	{
		$errors = [];
		foreach ($this->rules as $rule) {
			if (!$rule->validateXml($xml)) {
				$errors[\get_class($rule)] = $rule->getErrorMessage() ?? ('Rule: ' . \get_class($rule) . ' is not valid.');
			}
		}
		return new ValidationResult(empty($errors), $errors);
	}

	/**
	 * Strip all KSeF-related XML namespaces and parse into SimpleXMLElement.
	 *
	 * KSeF XMLs declare the default namespace (and optionally xsi/xsd/etd),
	 * which forces SimpleXML to use namespace-aware calls everywhere.
	 * Stripping them once here keeps every rule clean and readable.
	 *
	 * @param string $xmlContent
	 * @return \SimpleXMLElement|null
	 */
	private function parseXml(string $xmlContent): ?\SimpleXMLElement
	{
		// One pass: strip xmlns="…", xmlns:xsi="…", xmlns:xsd="…", xmlns:etd="…"
		$stripped = preg_replace('/\s+xmlns(?::\w+)?="[^"]*"/', '', $xmlContent);
		try {
			return new \SimpleXMLElement((string) $stripped);
		} catch (\Exception) {
			return null;
		}
	}
}
