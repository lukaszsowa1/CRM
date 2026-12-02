<?php
/**
 * KSeF Sales Invoice Field Mapper class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Model\Mapper;

/**
 * KSeF Sales Invoice Field Mapper class.
 */
final class SalesInvoiceMapper extends AbstractMapper
{
	/** {@inheritDoc} */
	public const TABLENAME = 'i_#__ksef_field_map_salesinvoice';

	/** {@inheritDoc} */
	public const MODULE = 'FInvoice';
}

