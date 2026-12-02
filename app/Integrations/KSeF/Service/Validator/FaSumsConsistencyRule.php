<?php
/**
 * KSeF Fa Sums Consistency Validation Rule.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Validator;

/**
 * Validates that P_15 (gross total) equals sum of all P_13_X (net by rate) + P_14_X (VAT by rate).
 *
 * KSeF FA(3) summary fields in <Fa>:
 *   P_13_1 / P_14_1  — stawka 23% (netto / VAT)
 *   P_13_2 / P_14_2  — stawka 8%
 *   P_13_3 / P_14_3  — stawka 5%
 *   P_13_4 / P_14_4  — stawka 7% (archiwalna)
 *   P_13_5 / P_14_5  — stawka 22% (archiwalna)
 *   P_13_6            — stawka 0% (netto; VAT = 0, brak P_14_6)
 *   P_13_6_1          — stawka 0% kraj (KR)
 *   P_13_6_2          — stawka 0% WDT
 *   P_13_6_3          — stawka 0% eksport (EX)
 *   P_13_7            — stawka ZW (netto; VAT = 0)
 *   P_13_8            — stawka NP (netto; VAT = 0)
 *   P_13_9            — stawka OO
 *   P_13_10           — stawka 4%
 *   P_14_10           — VAT 4%
 *   P_13_11           — stawka 3%
 *   P_14_11           — VAT 3%
 *   P_15              — kwota brutto ogółem
 *
 * Formula: P_15 = SUM(P_13_X) + SUM(P_14_X)
 *
 * For currency invoices, P_14_XW fields (VAT in PLN) are ignored in this check.
 *
 * Note: This rule is skipped for advance and settlement invoices
 * (RodzajFaktury=ZAL or ROZ), because:
 *   - ZAL: P_15 represents the received advance payment amount, while P_13_X/P_14_X
 *     contain only its proportional VAT breakdown — total order value is in
 *     Zamowienie/WartoscZamowienia.
 *   - ROZ: P_15 represents the remaining amount due after deducting advance
 *     payments listed in <FakturaZaliczkowa>.
 * In both cases the simple equality P_15 = SUM(P_13)+SUM(P_14) does not hold.
 */
class FaSumsConsistencyRule extends AbstractInvoiceValidationRule
{
	public function validateXml(\SimpleXMLElement $xml): bool
	{
		$this->errorMessage = null;
		$fa = $xml->Fa ?? null;
		if (null === $fa) {
			$this->setErrorMessage('Wrong XML structure: missing <Fa> section.');
			return false;
		}

		// Advance (ZAL) and settlement (ROZ) invoices use P_15 with a different meaning — skip strict consistency check.
		$type = isset($fa->RodzajFaktury) ? (string) $fa->RodzajFaktury : '';
		if ('VAT' !== $type) {
			return true;
		}

		$net = 0.0;
		$vat = 0.0;

		// Iterate over all direct children of Fa
		foreach ($fa->children() as $key => $value) {
			$key = (string) $key;
			// Match P_13_X and P_13_6_X (net amounts) — exclude P_13_XW (currency conversion)
			if (1 === preg_match('/^P_13_(\d+|6_\d+)$/', $key)) {
				$net += (float) (string) $value;
			}
			// Match P_14_X (VAT amounts) — exclude P_14_XW (currency conversion)
			if (1 === preg_match('/^P_14_\d+$/', $key)) {
				$vat += (float) (string) $value;
			}
		}

		if (!isset($fa->P_15)) {
			$this->setErrorMessage('No P_15 field found in <Fa>.');
			return false;
		}

		$gross = (float) (string) $fa->P_15;
		$expected = round($net + $vat, 2);

		if (abs($gross - $expected) > 0.02) {
			$this->setErrorMessage(
				"Wrong P_15={$gross} does not match the sum of net ({$net}) + VAT ({$vat}) = {$expected}."
			);
			return false;
		}

		return true;
	}
}
