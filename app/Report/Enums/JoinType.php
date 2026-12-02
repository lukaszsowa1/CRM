<?php
/**
 * Available Join Types
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author Leszek Koziatek <l.koziatek@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Report\Enums;

enum JoinType: string
{
	case INNER = 'INNER';
	case LEFT = 'LEFT';
}
