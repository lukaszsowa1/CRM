<?php

namespace App\Exceptions;

use App\Language;
use App\Session;

/**
 * Unauthorized action exception class.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mariusz Krzaczkowski <m.krzaczkowski@yetiforce.com>
 */
class Unauthorized extends Security
{
	/** {@inheritdoc} */
	public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
	{
		header('yf-action: logout');
		Session::set('UserLoginMessage', Language::translate('ERR_AUTO_LOGOUT', 'Other:Exceptions'));
		Session::set('UserLoginMessageType', 'error');
		parent::__construct($message, $code, $previous);
	}
}
