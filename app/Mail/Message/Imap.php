<?php

/**
 * Mail outlook message file.
 *
 * @package App
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

namespace App\Mail\Message;

use App\Cache;
use App\Config;
use App\Db\Query;
use App\Fields\DateTime;
use App\Fields\File;
use App\Log;
use App\Mail\Account;
use App\Mail\RecordFinder;
use App\Purifier;
use App\QueryGenerator;
use App\TextUtils;
use App\User;
use App\Utils;
use Config\Modules\OSSMailScanner;
use Webklex\PHPIMAP\Message;

/**
 * Mail outlook message class.
 */
class Imap extends Base
{
	/** @var string[] Files skipped */
	public const ATTACHMENT_EXCEPTION = ['svg'];
	/**
	 * Scanner engine name.
	 *
	 * @var string
	 */
	public $name = 'Imap';
	public $processData = [];
	protected $actions = [];
	protected $body;
	protected $mailCrmId;
	protected $documents = [];
	protected $attachments = [];
	/** @var File[] Attachments in system format */
	protected $files = [];
	/**
	 * @var int Mail type
	 *
	 * @see self::MAIL_TYPES
	 */
	protected $mailType;

	/** @var Message third-party message object */
	protected $message;

	/**
	 * Get instance by crm mail ID.
	 *
	 * @param int $crmId
	 *
	 * @return self
	 */
	public static function getInstanceById(int $crmId)
	{
		$recordModel = \Vtiger_Record_Model::getInstanceById($crmId);
		$instance = new static();
		$instance->set('uid', $recordModel->get('uid'))
			->set('subject', $recordModel->get('subject'))
			->set('message_id', $recordModel->get('msgid'))
			->set('date', $recordModel->get('date'))
			->set('from', explode(',', $recordModel->get('from_email')))
			->set('to', explode(',', $recordModel->get('to_email')))
			->set('cc', array_filter(explode(',', $recordModel->get('cc_email'))))
			->set('bcc', array_filter(explode(',', $recordModel->get('bcc_email'))))
			->set('reply_to', array_filter(explode(',', $recordModel->get('reply_to_email'))))
			->set('cid', $recordModel->get('cid'));
		$instance->mailType = $recordModel->get('type');
		$instance->mailCrmId = $crmId;
		$instance->body = $recordModel->get('content');

		return $instance;
	}

	/**
	 * Set third-party message object.
	 *
	 * @param Message $message
	 *
	 * @return $this
	 */
	public function setMessage($message)
	{
		$this->message = $message;
		return $this;
	}

	/**
	 * Get third-party message object.
	 *
	 * @return Message
	 */
	public function getMessage()
	{
		return $this->message;
	}

	/** {@inheritdoc} */
	public function getMailCrmId(int $mailAccountId)
	{
		if (!$this->mailCrmId) {
			if (empty($this->getMsgId()) || OSSMailScanner::$ONE_MAIL_FOR_MULTIPLE_RECIPIENTS) {
				$query = (new Query())->select(['ossmailviewid'])->from('vtiger_ossmailview')->where(['cid' => $this->getUniqueId()])->limit(1);
			} else {
				$queryGenerator = new QueryGenerator('OSSMailView');
				$queryGenerator->permissions = false;
				$query = $queryGenerator->setFields(['id'])->addNativeCondition(['vtiger_ossmailview.cid' => $this->getUniqueId()])
					->addCondition('rc_user', $mailAccountId, 'e')->setLimit(1)->createQuery();
			}
			$this->mailCrmId = $query->scalar() ?: null;
		}

		return $this->mailCrmId;
	}

	/**
	 * Find crm ID by cid.
	 *
	 * @return int|null
	 */
	public function getMailCrmIdByCid()
	{
		return (new Query())->select(['ossmailviewid'])->from('vtiger_ossmailview')->where(['cid' => $this->getUniqueId()])->limit(1)->scalar() ?: null;
	}

	/**
	 * Set mail record ID.
	 *
	 * @param int $mailCrmId
	 *
	 * @return $this
	 */
	public function setMailCrmId(int $mailCrmId)
	{
		$this->mailCrmId = $mailCrmId;
		return $this;
	}

	/**
	 * Set process data.
	 *
	 * @param string $action
	 * @param mixed  $value
	 *
	 * @return $this
	 */
	public function setProcessData(string $action, $value)
	{
		$this->processData[$action] = $value;
		return $this;
	}

	/**
	 * Get process data.
	 *
	 * @param string $action
	 *
	 * @return mixed
	 */
	public function getProcessData(string $action = '')
	{
		return $action ? $this->processData[$action] ?? [] : [];
	}

	/**
	 * Generation crm unique id.
	 *
	 * @return string
	 */
	public function getUniqueId()
	{
		if (!$this->has('cid')) {
			$uid = hash('sha256', implode(',', $this->getEmail('from')) . '|' . $this->getSubject() . '|' . $this->getMsgId());
			$this->set('cid', $uid);
		}

		return $this->get('cid');
	}

	/**
	 * Get message_id from header.
	 *
	 * @return string
	 */
	public function getMsgId(): string
	{
		if (!$this->has('message_id')) {
			$attr = $this->message->header->get('message_id');
			$this->set('message_id', $attr ? $attr->first() : '');
		}

		return $this->get('message_id');
	}

	/**
	 * Get uid.
	 *
	 * @return int
	 */
	public function getMsgUid(): int
	{
		if (!$this->has('uid')) {
			$this->set('uid', $this->message->getUid());
		}

		return $this->get('uid');
	}

	/**
	 * Get subject.
	 *
	 * @return string
	 */
	public function getSubject(): string
	{
		if (!$this->has('subject')) {
			$subject = $this->getHeader('subject');
			/*
			 * There are a lot of broken mail user agents that don't follow the specification and don't produce correct MIME headers,
			 * so when the default encoding fails, we will use iconv_mime_decode, which will simply remove the bad characters in most cases.
			 *
			 * @see https://github.com/YetiForceCompany/YetiForce/issues/25#issuecomment-2630645291
			 */
			if ($subject && $this->isNotProperlyDecoded($subject)) {
				$subject = \ZBateson\MailMimeParser\Message::from($this->getHeaderRaw(), false)->getSubject();
			}

			$this->set('subject', Purifier::decodeHtml(Purifier::purify($subject)));
		}

		return $this->get('subject');
	}

	/**
	 * Check if a given string has not been decoded correctly.
	 *
	 * @param string $str
	 * @param bool   $purifier
	 *
	 * @return bool
	 */
	public static function isNotProperlyDecoded(string $str, bool $purifier = false): bool
	{
		return preg_match_all('/=\?[^\?]+\?[BQ]\?/i', $str)
			|| (\function_exists('mb_check_encoding') && !mb_check_encoding($str, 'UTF-8'))
			|| ($str && str_contains($str, '�'))
			|| ($purifier && $str !== Purifier::decodeHtml(Purifier::purify($str)));
	}

	/**
	 * Get header data.
	 *
	 * @param string $key
	 *
	 * @return string
	 */
	public function getHeader(string $key): string
	{
		$attr = $this->message->header->get($key);
		return $attr ? $attr->__toString() : '';
	}

	/**
	 * Get emials by key.
	 *
	 * @param string $key
	 *
	 * @return array
	 */
	public function getEmail(string $key): array
	{
		if (!$this->has($key)) {
			$attr = $this->message->header->get($key);
			$this->set($key, $attr ? array_filter(array_map(static fn ($data) => $data->mail, $attr->all())) : []);
		}

		return $this->get($key);
	}

	/**
	 * Get array header data by key.
	 *
	 * @param string $key
	 *
	 * @return array
	 */
	public function getHeaderAsArray(string $key): array
	{
		$attr = $this->message->header->get($key);
		return $attr ? $attr->toArray() : [];
	}

	/**
	 * Get header war data.
	 *
	 * @param bool $encode
	 *
	 * @return string
	 */
	public function getHeaderRaw(bool $encode = false): string
	{
		return $encode
			? $this->message->getDecoder()->convertEncoding($this->message->header->raw)
			: $this->message->header->raw;
	}

	/**
	 * Get date.
	 *
	 * @return string
	 */
	public function getDate()
	{
		if (!$this->has('date')) {
			$attr = $this->message->header->get('date');
			$this->set('date', $attr ? $attr->toDate()->setTimezone(DateTime::getTimeZone())->toDateTimeString() : '');
		}

		return $this->get('date');
	}

	/**
	 * Set a given flag.
	 *
	 * @param string $flag
	 *
	 * @return $this
	 */
	public function setFlag(string $flag)
	{
		$this->message->setFlag($flag);
		return $this;
	}

	/**
	 * Move messages to a mailbox.
	 *
	 * @param string $folderName Full path
	 * @param bool   $expunge
	 *
	 * @return bool Success or not
	 */
	public function moveToFolder(string $folderName, bool $expunge = false): bool
	{
		return null !== $this->message->move($folderName, $expunge);
	}

	/** {@inheritdoc} */
	public function getMailType(?Account $account = null): int
	{
		if (null === $this->mailType) {
			$to = false;
			$fromEmails = $this->getEmail('from');
			$fromUser = (bool) RecordFinder::findUserEmail($fromEmails);
			foreach (['to', 'cc', 'bcc'] as $header) {
				if ($emails = $this->getEmail($header)) {
					$to = (bool) RecordFinder::findUserEmail($emails);
					break;
				}
			}
			$identities = $this->getRoundCubeUsersEmails();
			if ($account && '' !== $account->getLogin()) {
				$identities[] = $account->getLogin();
			}
			$key = self::MAIL_TYPE_RECEIVED;
			if ($fromUser && $to) {
				$key = self::MAIL_TYPE_INTERNAL;
			} elseif ($fromUser || array_intersect($identities, $fromEmails)) {
				$key = self::MAIL_TYPE_SENT;
			}
			$this->mailType = $key;
		}

		return $this->mailType;
	}

	/**
	 * Get first letter form email.
	 *
	 * @return string
	 */
	public function getFirstLetter()
	{
		return strtoupper(TextUtils::textTruncate(trim(implode(',', $this->getEmail('from'))), 1, false));
	}

	/**
	 * Check if the Message has a html body.
	 *
	 * @return bool
	 */
	public function hasHTMLBody(): bool
	{
		return $this->message->hasHTMLBody();
	}

	/**
	 * Get the Message  body.
	 *
	 * @param bool $purify
	 *
	 * @return string
	 */
	public function getBody(bool $purify = true)
	{
		if (null === $this->body) {
			if ($this->hasHTMLBody()) {
				$this->body = $this->message->getHTMLBody();
				$this->parseBody();
			} else {
				$this->body = $this->message->getTextBody() ?? '';
				$this->body = nl2br($this->body);
			}
		}

		return $purify ? Purifier::decodeHtml(Purifier::purifyHtml($this->body)) : $this->body;
	}

	/**
	 * Get body raw.
	 *
	 * @return string
	 */
	public function getBodyRaw()
	{
		return $this->hasHTMLBody() ? $this->message->getHTMLBody() : $this->message->getTextBody();
	}

	/**
	 * Set body.
	 *
	 * @param string $body
	 *
	 * @return $this
	 */
	public function setBody(string $body)
	{
		$this->body = $body;
		return $this;
	}

	/**
	 * Get forlder name (utf8).
	 *
	 * @return string
	 */
	public function getFolderName(): string
	{
		$folderName = $this->message->getFolderPath();

		return Utils::convertCharacterEncoding($folderName, 'UTF7-IMAP', 'UTF-8');
	}

	/**
	 * Check if mail has attachments.
	 *
	 * @return bool
	 */
	public function hasAttachments(): bool
	{
		$this->getBody(false);
		return !empty($this->files) || $this->message->hasAttachments();
	}

	/**
	 * Get attachments.
	 *
	 * @return array
	 */
	public function getAttachments(): array
	{
		foreach ($this->message->getAttachments() as $attachment) {
			$file = File::loadFromContent($attachment->getContent(), $attachment->getName(), ['validateAllCodeInjection' => true]);
			if ($file && !\in_array($file->getExtension(), static::ATTACHMENT_EXCEPTION)) {
				$this->files[$attachment->id] = $file;
			}
			$this->message->getAttachments()->forget($attachment->id);
		}

		return $this->files;
	}

	/**
	 * Get documents.
	 *
	 * @return array
	 */
	public function getDocuments(): array
	{
		return $this->documents;
	}

	/**
	 * Add attachemtns to CRM.
	 *
	 * @param array $docData
	 *
	 * @return void
	 */
	public function saveAttachments(array $docData)
	{
		$this->getBody(false);
		$useTime = $this->getDate();
		$userId = User::getCurrentUserRealId();

		$params = array_merge([
			'created_user_id' => $userId,
			'assigned_user_id' => $userId,
			'modifiedby' => $userId,
			'createdtime' => $useTime,
			'modifiedtime' => $useTime,
			'folderid' => 'T2',
		], $docData);

		$maxSize = Config::getMaxUploadSize();
		foreach ($this->getAttachments() as $key => $file) {
			if ($maxSize < ($size = $file->getSize())) {
				Log::error("Error - downloaded the file is too big '{$file->getName()}', size: {$size}, in mail: {$this->getDate()} | Folder: {$this->getFolderName()} | ID: {$this->getMsgUid()}", __CLASS__);
				continue;
			}
			if ($file->validateAndSecure() && ($id = File::saveFromContent($file, $params))) {
				$this->documents[$key] = $id;
				$this->setBody(str_replace(["crm-id=\"{$key}\"", "attachment-id=\"{$key}\""], ["crm-id=\"{$id['crmid']}\"", "attachment-id=\"{$id['attachmentsId']}\""], $this->getBody(false)));
			} else {
				Log::error("Error downloading the file '{$file->getName()}' in mail: {$this->getDate()} | Folder: {$this->getFolderName()} | ID: {$this->getMsgUid()}", __CLASS__);
			}
		}
	}

	private function getRoundCubeUsersEmails(): array
	{
		$cacheNameSpace = 'Imap-getRoundCubeUsersEmails';
		$cacheName = 'All';
		if (Cache::has($cacheNameSpace, $cacheName)) {
			return Cache::get($cacheNameSpace, $cacheName);
		}
		$identities = (new Query())
			->select(['roundcube_users.username'])
			->from('roundcube_users')
			->distinct()
			->column();

		$identitiesEmails = (new Query())
			->select(['roundcube_identities.email'])
			->from('roundcube_identities')
			->distinct()
			->createCommand()
			->query();
		while ($email = $identitiesEmails->readColumn(0)) {
			$identities[] = $email;
		}
		Cache::save($cacheNameSpace, $cacheName, $identities, Cache::MEDIUM);

		return $identities;
	}

	/**
	 * Treatment mail content with all images and unnecessary trash.
	 */
	private function parseBody()
	{
		$html = $this->body;
		$html = preg_replace(
			[':<(head|style|script).+?</\1>:is', // remove <head>, <styleand <scriptsections
				':<!\[[^]<]+\]>:', // remove <![if !mso]and friends
				':<!DOCTYPE[^>]+>:', // remove <!DOCTYPE ... >
				':<\?[^>]+>:', // remove <?xml version="1.0" ... >
				'~</?html[^>]*>~', // remove html tags
				'~</?body[^>]*>~', // remove body tags
				'~</?o:[^>]*>~', // remove mso tags
				'~\sclass=[\'|\"][^\'\"]+[\'|\"]~i', // remove class attributes
			],
			['', '', '', '', '', '', '', ''],
			$html
		);
		$doc = new \DOMDocument('1.0', 'UTF-8');
		$previousValue = libxml_use_internal_errors(true);
		$doc->loadHTML('<?xml encoding="utf-8"?>' . $html);
		libxml_clear_errors();
		libxml_use_internal_errors($previousValue);

		$imgs = $doc->getElementsByTagName('img');
		$lenght = $imgs->length;
		while ($imgs->length && $lenght) {
			--$lenght;
			$this->getFileFromImage($imgs->item(0));
		}

		$previousValue = libxml_use_internal_errors(true);
		$html = $doc->saveHTML();
		libxml_clear_errors();
		libxml_use_internal_errors($previousValue);
		$html = str_replace('<?xml encoding="utf-8"?>', '', $html);

		$this->body = $html;
	}

	/**
	 * Get file from image.
	 *
	 * @param DOMElement $element
	 */
	private function getFileFromImage(\DOMElement $element)
	{
		$src = trim($element->getAttribute('src'), '\'');
		$element->removeAttribute('src');

		$file = [];
		if ('data:' === substr($src, 0, 5)) {
			$file = File::saveFromString($src, ['validateAllowedFormat' => 'image']);
		} elseif (filter_var($src, FILTER_VALIDATE_URL)) {
			if (OSSMailScanner::$attachMailBodyGraphicUrl ?? true) {
				$file = File::loadFromUrl($src, ['validateAllowedFormat' => 'image']);
				if (empty($file) || !$file->validateAndSecure()) {
					$file = [];
				}
			} else {
				$file = ['url' => $src];
			}
		} elseif ('cid:' === substr($src, 0, 4)) {
			$src = substr($src, 4);
			$attachmentKey = $this->message->getAttachments()->filter(static fn ($item) => $item->getId() === $src)->keys()->first();
			if ($this->message->getAttachments()->has($attachmentKey)) {
				$attachment = $this->message->getAttachments()->get($attachmentKey);
				$fileInstance = File::loadFromContent($attachment->getContent(), $attachment->getName(), ['validateAllowedFormat' => 'image']);
				if ($fileInstance && $fileInstance->validateAndSecure()) {
					$file = $fileInstance;
					$this->message->getAttachments()->forget($attachmentKey);
				}
			} else {
				Log::warning("There is no attachment with SRC: $src, in mail: {$this->getDate()} | Folder: {$this->getFolderName()} | ID: {$this->getMsgUid()}", __CLASS__);
			}
		} else {
			Log::info("Unsupported photo type, requires verification. SRC: $src, in mail: {$this->getDate()} | Folder: {$this->getFolderName()} | ID: {$this->getMsgUid()}", __CLASS__);
		}
		if ($file) {
			$yetiforceTag = $element->ownerDocument->createElement('yetiforce');
			if ($file instanceof File) {
				$key = sha1($file->getPath());
				$yetiforceTag->setAttribute('type', 'Documents');
				$yetiforceTag->setAttribute('crm-id', $key);
				$yetiforceTag->setAttribute('attachment-id', $key);
				if ($element->hasAttribute('width')) {
					$yetiforceTag->setAttribute('width', Purifier::encodeHtml($element->getAttribute('width')));
				}
				if ($element->hasAttribute('height')) {
					$yetiforceTag->setAttribute('height', Purifier::encodeHtml($element->getAttribute('height')));
				}
				if ($element->hasAttribute('style')) {
					$yetiforceTag->setAttribute('style', Purifier::encodeHtml($element->getAttribute('style')));
				}
				$this->files[$key] = $file;
			} else {
				$yetiforceTag->textContent = $file['url'];
			}
		} else {
			$yetiforceTag = $element->cloneNode(true);
		}

		$element->parentNode->replaceChild($yetiforceTag, $element);
	}
}
