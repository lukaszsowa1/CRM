<?php

/**
 * Tools for phone class.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mariusz Krzaczkowski <m.krzaczkowski@yetiforce.com>
 */

namespace App\Fields;

use App\Config;
use App\Exceptions\FieldException;
use App\Language;
use App\Log;
use libphonenumber\geocoding\PhoneNumberOfflineGeocoder;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberToCarrierMapper;
use libphonenumber\PhoneNumberUtil;

/**
 * Phone class.
 */
class Phone
{
	/**
	 * Get phone details.
	 *
	 * @param string            $phoneNumber
	 * @param string|null       $phoneCountry
	 * @param PhoneNumberFormat $numberFormat the PhoneNumberFormat the phone number should be formatted into
	 *
	 * @return array|bool
	 */
	public static function getDetails(
		string $phoneNumber,
		?string $phoneCountry = null,
		PhoneNumberFormat $numberFormat = PhoneNumberFormat::INTERNATIONAL
	) {
		$phoneUtil = PhoneNumberUtil::getInstance();
		try {
			$swissNumberProto = $phoneUtil->parse($phoneNumber, $phoneCountry);
			if ($phoneUtil->isValidNumber($swissNumberProto)) {
				return [
					'number' => $phoneUtil->format($swissNumberProto, $numberFormat),
					'geocoding' => PhoneNumberOfflineGeocoder::getInstance()
						->getDescriptionForNumber($swissNumberProto, Language::getLanguage()),
					'carrier' => PhoneNumberToCarrierMapper::getInstance()
						->getNameForValidNumber($swissNumberProto, Language::getShortLanguageName()),
					'country' => $phoneUtil->getRegionCodeForNumber($swissNumberProto),
				];
			}
			return [
				'country' => $phoneUtil->getRegionCodeForNumber($swissNumberProto),
			];
		} catch (NumberParseException $e) {
			Log::info($e->getMessage(), __CLASS__);
		}
		return false;
	}

	/**
	 * Verify phone number.
	 *
	 * @param string            $phoneNumber
	 * @param string|null       $phoneCountry
	 * @param PhoneNumberFormat $numberFormat
	 *
	 * @throws FieldException
	 *
	 * @return array
	 */
	public static function verifyNumber(
		string $phoneNumber,
		?string $phoneCountry = null,
		PhoneNumberFormat $numberFormat = PhoneNumberFormat::INTERNATIONAL
	): array {
		$phoneUtil = PhoneNumberUtil::getInstance();
		if ($phoneCountry && !\in_array($phoneCountry, $phoneUtil->getSupportedRegions())) {
			throw new FieldException('LBL_INVALID_COUNTRY_CODE');
		}
		try {
			$swissNumberProto = $phoneUtil->parse($phoneNumber, $phoneCountry);
			if ($phoneUtil->isValidNumber($swissNumberProto)) {
				$phoneNumber = $phoneUtil->format($swissNumberProto, $numberFormat);

				return [
					'isValidNumber' => true,
					'number' => $phoneNumber,
					'geocoding' => PhoneNumberOfflineGeocoder::getInstance()->getDescriptionForNumber($swissNumberProto, Language::getLanguage()),
					'carrier' => PhoneNumberToCarrierMapper::getInstance()->getNameForValidNumber($swissNumberProto, Language::getShortLanguageName()),
					'country' => $phoneUtil->getRegionCodeForNumber($swissNumberProto),
				];
			}
		} catch (NumberParseException $e) {
			Log::info($e->getMessage(), __CLASS__);
		}
		throw new FieldException('LBL_INVALID_PHONE_NUMBER');
	}

	/**
	 * Parse phone number.
	 *
	 * @param string            $fieldName
	 * @param array             $parsedData
	 * @param string|null       $phoneCountry
	 * @param PhoneNumberFormat $numberFormat
	 *
	 * @return array
	 */
	public static function parsePhone(
		string $fieldName,
		array $parsedData,
		?string $phoneCountry = null,
		PhoneNumberFormat $numberFormat = PhoneNumberFormat::E164
	): array {
		if (Config::component('Phone', 'advancedVerification', false)) {
			$phoneUtil = PhoneNumberUtil::getInstance();
			$phone = trim($parsedData[$fieldName]);
			try {
				$swissNumberProto = $phoneUtil->parse($phone, $phoneCountry);
				$international = $phoneUtil->format($swissNumberProto, $numberFormat);
			} catch (NumberParseException $e) {
				$international = false;
				foreach ($phoneUtil->findNumbers($phone, $phoneCountry) as $phoneNumberMatch) {
					$international = $phoneUtil->format($phoneNumberMatch->number(), $numberFormat);
					$parsedData[$fieldName . '_extra'] = trim(str_replace($phoneNumberMatch->rawString(), '', $phone));
					break;
				}
			}
			if ($international) {
				$parsedData[$fieldName] = $international;
			} else {
				$parsedData[$fieldName . '_extra'] = $phone;
				unset($parsedData[$fieldName]);
			}
		}
		return $parsedData;
	}
}
