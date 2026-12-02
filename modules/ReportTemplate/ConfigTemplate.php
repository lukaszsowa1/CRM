<?php
/**
 * ReportTemplate module config.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Adrian Kon <a.kon@yetiforce.com>
 */
return [
	'PREVIEW_ROW_LIMIT' => [
		'default' => 9,
		'description' => 'Rows limit in report preview',
		'validation' => '\App\Validator::integer',
		'sanitization' => '\App\Purifier::integer',
	],
];
