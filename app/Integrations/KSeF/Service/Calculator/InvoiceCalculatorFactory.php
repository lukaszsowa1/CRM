<?php

/**
 * KSeF Invoice Calculator class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Calculator;

class InvoiceCalculatorFactory
{
	public static function create(\Vtiger_Record_Model $recordModel): BaseInvoiceCalculator
	{
		$module = $recordModel->getModuleName();

		return match ($module) {
			'FCorectingInvoice' => new CorrectingInvoiceCalculator($recordModel),
			default => new BaseInvoiceCalculator($recordModel),
		};
	}
}
