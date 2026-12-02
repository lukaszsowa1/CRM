<?php

/**
 * Base mail scanner action file.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mariusz Krzaczkowski <m.krzaczkowski@yetiforce.com>
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Mail\ScannerAction;

use App\Json;
use App\Mail;
use App\Mail\Account;
use App\Mail\Message\Base as MessageBase;
use App\Mail\Message\Imap;
use App\Mail\RecordFinder;
use App\Record;
use App\Utils;

/**
 * Base mail scanner action class.
 */
abstract class Base
{
	/** @var int Action priority. */
	public static $priority = 9;

	/** @var string[] Scope of availability. */
	public static $available = ['Users', 'MailAccount'];

	/** @var Account Account. */
	public $account;

	/** @var string Action label */
	protected $label;

	/** @var Imap Message instance. */
	protected $message;

	/** @var array List of email fields */
	protected $emailsFieldsCache = [];

	/** @var array List of number fields */
	protected $numberFieldsCache = [];

	/**
	 * Get action name.
	 * Action name | File name.
	 *
	 * @return string
	 */
	public function getName(): string
	{
		return substr(strrchr(static::class, '\\'), 1);
	}

	/**
	 * Main function to execute action.
	 *
	 * @return void
	 */
	abstract public function process(): void;

	/**
	 * Set mail account.
	 *
	 * @param Account $account
	 *
	 * @return $this
	 */
	public function setAccount(Account $account)
	{
		$this->account = $account;
		return $this;
	}

	/**
	 * Set message.
	 *
	 * @param MessageBase $message
	 *
	 * @return $this
	 */
	public function setMessage(MessageBase $message)
	{
		$this->message = $message;
		return $this;
	}

	public function findRelatedRecords(bool $onlyId = false): array
	{
		$ids = $this->findRelatedRecordsByEmail();
		if ($idsBySubject = $this->findRelatedRecordsBySubject()) {
			$ids[] = array_unique(array_merge($ids, $idsBySubject));
		}
		if (!$onlyId) {
			foreach ($ids as &$id) {
				$id = [
					'id' => $id,
					'module' => Record::getType($id),
					'label' => Record::getLabel($id),
				];
			}
		}
		return $ids;
	}

	public function findRelatedRecordsByEmail(): array
	{
		if (!isset($this->message->processData['findByEmail'])) {
			$emails = array_unique(array_merge($this->message->getEmail('from'), $this->message->getEmail('to'), $this->message->getEmail('cc'), $this->message->getEmail('bcc')));
			$this->message->setProcessData('findByEmail', Utils::flatten(RecordFinder::getInstance()->setFields($this->getEmailsFields())->findByEmail($emails)));
		}

		return $this->message->processData['findByEmail'];
	}

	public function findRelatedRecordsBySubject(): array
	{
		if (!isset($this->message->processData['findBySubject'])) {
			$this->message->processData['findBySubject'] = Utils::flatten(RecordFinder::getInstance()->setFields($this->getNumberFields())->findBySubject($this->message->getSubject(), $this->getNumberFields()));
		}

		return $this->message->processData['findBySubject'];
	}

	public function getEmailsFields(?string $searchModuleName = null): array
	{
		$cacheKey = $searchModuleName ?? '-';
		if (isset($this->emailsFieldsCache[$cacheKey])) {
			return $this->emailsFieldsCache[$cacheKey];
		}

		$fields = [];
		if ($mailScannerFields = $this->account->getSource()->get('scanner_fields')) {
			foreach (explode(',', trim($mailScannerFields, ',')) as $field) {
				$field = explode('|', $field);
				if (($searchModuleName && $searchModuleName !== $field[1]) || !\in_array($field[3], [13, 319, 314])) {
					continue;
				}
				$fields[$field[1]][] = $field[2];
			}
		}
		$this->emailsFieldsCache[$cacheKey] = $fields;

		return $fields;
	}

	public function getNumberFields(?string $searchModuleName = null): array
	{
		$cacheKey = $searchModuleName ?? '-';
		if (isset($this->numberFieldsCache[$cacheKey])) {
			return $this->numberFieldsCache[$cacheKey];
		}

		$fields = [];
		if ($mailScannerFields = $this->account->getSource()->get('scanner_fields')) {
			foreach (explode(',', trim($mailScannerFields, ',')) as $field) {
				$field = explode('|', $field);
				if (($searchModuleName && $searchModuleName !== $field[1]) || 4 !== (int) $field[3]) {
					continue;
				}
				$fields[$field[1]][] = $field[2];
			}
		}
		$this->numberFieldsCache[$cacheKey] = $fields;

		return $fields;
	}

	public function checkExceptions(): bool
	{
		$to = $this->message->getEmail('to');
		$from = $this->message->getEmail('from');

		// if there is no recipient of the email, the email is skipped
		if (empty($to)) {
			return true;
		}

		$domainExceptions = array_filter(explode(',', $this->account?->getSource()->get('domain_exceptions') ?: ''));
		$emailExceptions = array_column(Json::decode($this->account?->getSource()->get('email_exceptions') ?: '[]'), 'e');
		if ($domainGlobalExceptions = Mail::getConfig('scanner', 'domain_exceptions')) {
			$domainExceptions = array_merge($domainExceptions, array_filter(explode(',', $domainGlobalExceptions)));
		}
		if ($emailGlobalExceptions = Mail::getConfig('scanner', 'email_exceptions')) {
			$emailExceptions = array_merge(array_column(Json::decode($emailGlobalExceptions), 'e'));
		}

		$mails = (0 === $this->message->getMailType($this->account)) ? $to : $from;

		return $mails && ($domainExceptions || $emailExceptions) && (
			array_intersect($mails, $emailExceptions)
			|| array_intersect(
				array_map(
					static fn ($email) => ($pos = strrchr($email, '@')) !== false ? substr($pos, 1) : '',
					$mails
				),
				$domainExceptions
			)
		);
	}
}
