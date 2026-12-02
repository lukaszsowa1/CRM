<?php
/**
 * KSeF Cost Invoice Field Mapper class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Model\Mapper;

/**
 * KSeF Cost Invoice Field Mapper class.
 */
final class CostInvoiceMapper extends AbstractMapper
{
	/** {@inheritDoc} */
	public const TABLENAME = 'i_#__ksef_field_map_costinvoice';

	/** {@inheritDoc} */
	public const MODULE = 'FInvoiceCost';
}
