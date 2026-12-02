<?php
/**
 * Service for aggregating types
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author Łukasz Krawczyk <l.krawczyk@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Report\Attribute;

use Attribute;

/** ServiceAggregator class */
#[Attribute(Attribute::TARGET_PARAMETER)]
final class ServiceAggregator
{
	public function __construct(
		public readonly string $type,
	) {
	}
}
