<?php
/**
 * Available field types for reports
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author Łukasz Krawczyk <l.krawczyk@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Report\Enums;

/** FieldType enum class */
enum FieldType: string
{
	case default = 'default';

	case percentage = 'percentage';
}
