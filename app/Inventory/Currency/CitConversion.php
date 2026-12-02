<?php
/**
 * Conversion information for CIT file.
 *
 * @package \App\Inventory
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mateusz Slominski <m.slominski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Inventory\Currency;

/**
 * Conversion information for CIT class.
 */
class CitConversion extends VatConversion implements Conversion
{
	/** {@inheritDoc} */
	public static function getType(): string
	{
		return 'cit';
	}
}
