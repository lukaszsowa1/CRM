<?php

/**
 * BRIA Softphone PBX integrations file.
 *
 * @package Integration
 *
 * @see https://docs.counterpath.com/guides/desk/desk_api/clients/deskAPI/deskApiRequestResponses.htm
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mariusz Krzaczkowski <m.krzaczkowski@yetiforce.com>
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

namespace App\Integrations\Pbx;

use App\Config;
use App\ConfigFile;
use App\Db\Query;
use App\Fields\Phone;
use App\Language;
use App\Record;
use App\Request;
use App\YetiForce\Shop;
use Config\Security;
use libphonenumber\PhoneNumberFormat;

/**
 * BRIA Softphone PBX integrations class.
 */
class BriaSoftphone extends Base
{
	/** @var string[] Status map */
	const STATUS_MAP = [
		'missed' => 'Missed',
		'received' => 'Incoming',
		'dialed' => 'Outgoing received',
		'dialedMissed' => 'Outgoing missed',
	];

	/** {@inheritdoc} */
	const NAME = 'BRIA Softphone';

	/** {@inheritdoc} */
	public function performCall(string $targetPhone, int $record): array
	{
		// No GUI mode
		return [];
	}

	/** {@inheritdoc} */
	public function saveCalls(Request $request): array
	{
		$accountName = $request->getByType('accountName', 'Text');
		$loadMore = true;
		foreach ($request->getMultiDimensionArray('calls', [
			'type' => 'Alnum',
			'number' => 'Text',
			'displayName' => 'Text',
			'duration' => 'Integer',
			'timeInitiated' => 'Integer',
			'id' => 'Alnum',
			'accountId' => 'Integer',
			'crmId' => 'Integer',
		]) as $call) {
			if (empty($call['accountId']) || (new Query())->from('vtiger_callhistory')->where(['subscriberId' => $call['accountId'], 'phonecallid' => $call['id']])->exists()) {
				$loadMore = false;
				break;
			}
			$this->addCall($call, $accountName);
		}
		return [
			'loadMore' => $loadMore
		];
	}

	/** {@inheritdoc} */
	public function saveSettings(array $data): void
	{
		if (!\in_array('wss://cpclientapi.softphone.com:9002', Security::$allowedConnectDomains)) {
			$security = new ConfigFile('security');
			$security->set('allowedConnectDomains', array_values(array_merge(Security::$allowedConnectDomains, [
				'wss://cpclientapi.softphone.com:9002'
			])));
			$security->create();
		}
	}

	/** {@inheritdoc} */
	public function isAvailable(): bool
	{
		return Shop::check('YetiForcePbxBriaSoftphone');
	}

	/**
	 * Add call history.
	 *
	 * @param array  $call        [type, number, displayName, duration, timeInitiated, id, accountId, crmId]
	 * @param string $accountName
	 *
	 * @return void
	 */
	private function addCall(array $call, string $accountName): void
	{
		$recordModel = \Vtiger_Record_Model::getCleanInstance('CallHistory');
		if ('dialed' === $call['type'] && 0 == $call['duration']) {
			$call['type'] = 'dialedMissed';
		}
		$recordModel->set('callhistorytype', self::STATUS_MAP[$call['type']]);
		[$phoneNumber, $country] = static::parsePhoneNumber($call['displayName'], $call['number']);

		if (\in_array($call['type'], ['missed', 'received'])) { // Incoming
			$fromNumber = $phoneNumber;
			$toNumber = $accountName;
		} else { // Outgoing
			$fromNumber = $accountName;
			$toNumber = $phoneNumber;
		}

		if (!empty($call['crmId'])) {
			$recordModel->set('source', $call['crmId']);
			if (\array_key_exists(Record::getType($call['crmId']), Config::component('Pbx', 'phoneSearchField', []))) {
				$recordModel->set('destination', $call['crmId']);
			}
		}
		if ($recordModel->isEmpty('destination')) {
			$recordModel->set('destination', $this->pbx->findNumber($phoneNumber));
		}
		foreach (Phone::parsePhone('to_number', ['to_number' => $toNumber]) as $key => $value) {
			$recordModel->set($key, $value);
		}
		foreach (Phone::parsePhone('from_number', ['from_number' => $fromNumber]) as $key => $value) {
			$recordModel->set($key, $value);
		}
		$recordModel->set('location', 'BriaSoftphone');
		$recordModel->set('duration', $call['duration']);
		$recordModel->set('subscriberId', $call['accountId']);
		$recordModel->set('phonecallid', $call['id']);
		$recordModel->set('country', $country);
		$recordModel->set('start_time', date('Y-m-d H:i:s', $call['timeInitiated']));
		if ($call['duration']) {
			$recordModel->set('end_time', date('Y-m-d H:i:s', $call['timeInitiated'] + $call['duration']));
		}
		$recordModel->save();
	}

	/**
	 * The function `parsePhoneNumber` takes a display name and a phone number, parses the phone number,
	 * and returns an array containing the parsed phone number and the country.
	 *
	 * @param string $displayName
	 * @param string $number
	 *
	 * @return array `[$phoneNumber, $country]`
	 */
	private function parsePhoneNumber(string $displayName, string $number): array
	{
		if ($displayName) {
			$phoneNumber = $displayName;
		} else {
			if (false !== strpos($number, '@')) {
				$number = explode('@', $number)[0];
			}
			$phoneNumber = $number;
		}
		$country = Language::getLanguageRegion();
		try {
			$phoneDetails = Phone::verifyNumber($phoneNumber, null, PhoneNumberFormat::E164);
			$phoneNumber = $phoneDetails['number'] ?? $phoneNumber;
			$country = $phoneDetails['country'] ?? $country;
		} catch (\Throwable $th) {
			try {
				$phoneDetails = Phone::getDetails($phoneNumber, $country, PhoneNumberFormat::E164);
				$phoneNumber = $phoneDetails['number'] ?? $phoneNumber;
				$country = $phoneDetails['country'] ?? $country;
			} catch (\Throwable $th) {
			}
		}
		return [$phoneNumber, $country];
	}
}
