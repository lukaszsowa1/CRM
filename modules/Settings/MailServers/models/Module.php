<?php

/**
 * Mail servers module model class.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */

use App\Base;
use App\Integrations\OAuth;
use App\Integrations\Services;
use App\Language;
use App\Purifier;

class Settings_MailServers_Module_Model extends Settings_Vtiger_Module_Model
{
	/** {@inheritdoc} */
	public $name = 'MailServers';
	/** {@inheritdoc} */
	public $baseTable = 's_#__mail_servers';
	/** {@inheritdoc} */
	public $baseIndex = 'id';

	/** {@inheritdoc} */
	public $listFields = ['name' => 'FL_SUBJECT', 'status' => 'FL_ACTIVE',  'imap_host' => 'FL_IMAP_HOST'];

	/** @var string[] Fields name for edit view */
	public $editFields = [
		'name', 'auth_method', 'oauth_provider', 'client_id', 'client_secret', 'redirect_uri_id', 'status', 'visible', 'validate_cert', 'imap_encrypt', 'imap_host', 'imap_port', 'smtp_encrypt', 'smtp_host', 'smtp_port', 'spellcheck', 'ip_check', 'identities_level'
	];

	/**
	 * Function to get the url for Create view of the module.
	 *
	 * @return string - url
	 */
	public function getCreateRecordUrl()
	{
		return 'index.php?module=' . $this->getName() . '&parent=Settings&view=Edit';
	}

	/**
	 * Function to get the url for edit view of the module.
	 *
	 * @return string - url
	 */
	public function getEditViewUrl()
	{
		return 'index.php?module=' . $this->getName() . '&parent=Settings&view=Edit';
	}

	/**
	 * Function to get the url for default view of the module.
	 *
	 * @return string URL
	 */
	public function getDefaultUrl()
	{
		return 'index.php?module=' . $this->getName() . '&parent=Settings&view=List';
	}

	/**
	 * Function verifies if it is possible to sort by given field in list view.
	 *
	 * @param string $fieldName
	 *
	 * @return bool
	 */
	public function isSortByName($fieldName)
	{
		return \in_array($fieldName, ['name', 'status', 'imap_host']);
	}

	/** {@inheritdoc} */
	public function getListFields(): array
	{
		if (!isset($this->listFieldModels)) {
			$fields = $this->listFields;
			$fieldObjects = [];
			foreach ($fields as $fieldName => $fieldLabel) {
				$fieldObject = new Base(['name' => $fieldName, 'label' => $fieldLabel]);
				if (!$this->isSortByName($fieldName)) {
					$fieldObject->set('sort', true);
				}
				$fieldObjects[$fieldName] = $fieldObject;
			}
			$this->listFieldModels = $fieldObjects;
		}
		return $this->listFieldModels;
	}

	/**
	 * Editable fields.
	 *
	 * @return array
	 */
	public function getEditableFields(): array
	{
		return $this->editFields;
	}

	/**
	 * Get structure fields.
	 *
	 * @param Settings_AutomaticAssignment_Record_Model|null $recordModel
	 *
	 * @return array
	 */
	public function getEditViewStructure($recordModel = null): array
	{
		$structure = [];
		foreach ($this->editFields as $fieldName) {
			$fieldModel = $this->getFieldInstanceByName($fieldName);
			if ($recordModel && $recordModel->has($fieldName)) {
				$fieldModel->set('fieldvalue', $recordModel->get($fieldName));
			} else {
				$defaultValue = $fieldModel->get('defaultvalue');
				$fieldModel->set('fieldvalue', $defaultValue ?? '');
			}
			$block = $fieldModel->get('blockLabel') ?: '';
			$structure[$block][$fieldName] = $fieldModel;
		}

		return $structure;
	}

	/**
	 * Get block icon.
	 *
	 * @param string $name
	 *
	 * @return string
	 */
	public function getBlockIcon($name): string
	{
		return '';
	}

	/**
	 * Get fields instance by name.
	 *
	 * @param string $key
	 *
	 * @return Vtiger_Field_Model
	 */
	public function getFieldInstanceByName($key)
	{
		$params = [];
		switch ($key) {
			case 'name':
				$params = [
					'name' => $key,
					'label' => 'FL_SUBJECT',
					'uitype' => 1,
					'typeofdata' => 'V~M',
					'maximumlength' => '50',
					'purifyType' => Purifier::TEXT,
					'blockLabel' => 'BL_BASE',
					'table' => $this->getBaseTable()
				];
				break;
			case 'auth_method':
				$params = [
					'name' => $key,
					'label' => 'FL_AUTH_METHOD',
					'uitype' => 16,
					'typeofdata' => 'V~M',
					'maximumlength' => '50',
					'purifyType' => Purifier::ALNUM,
					'blockLabel' => 'BL_BASE',
					'table' => $this->getBaseTable(),
					'defaultvalue' => 'basic',
					'picklistValues' => [
						'basic' => Language::translate('LBL_BASIC_AUTH', $this->getName(true)),
						'oauth2' => Language::translate('LBL_OAUTH2', $this->getName(true))
					]
				];
				break;
			case 'status':
				$params = [
					'name' => $key,
					'label' => 'FL_ACTIVE',
					'uitype' => 56,
					'typeofdata' => 'C~O',
					'maximumlength' => '1',
					'purifyType' => Purifier::BOOL,
					'blockLabel' => 'BL_BASE',
					'table' => $this->getBaseTable()
				];
				break;
			case 'imap_host':
				$params = [
					'name' => $key,
					'label' => 'FL_IMAP_HOST',
					'uitype' => 17,
					'typeofdata' => 'C~O',
					'maximumlength' => '128',
					'tooltip' => 'LBL_IMAP_HOST_DESC',
					'purifyType' => Purifier::URL,
					'blockLabel' => 'BL_IMAP',
					'table' => $this->getBaseTable()
				];
				break;
			case 'smtp_host':
				$params = [
					'name' => $key,
					'label' => 'FL_SMTP_HOST',
					'uitype' => 17,
					'typeofdata' => 'V~O',
					'maximumlength' => '128',
					'tooltip' => 'LBL_SMTP_HOST_DESC',
					'purifyType' => Purifier::URL,
					'blockLabel' => 'BL_SMTP',
					'table' => $this->getBaseTable()
				];
				break;
			case 'imap_port':
				$params = [
					'name' => $key,
					'label' => 'FL_IMAP_PORT',
					'uitype' => 7,
					'typeofdata' => 'I~O',
					'maximumlength' => '0,65535',
					'purifyType' => Purifier::INTEGER,
					'blockLabel' => 'BL_IMAP',
					'table' => $this->getBaseTable()
				];
				break;
			case 'smtp_port':
				$params = [
					'name' => $key,
					'label' => 'FL_SMTP_PORT',
					'uitype' => 7,
					'typeofdata' => 'I~O',
					'maximumlength' => '0,65535',
					'purifyType' => Purifier::INTEGER,
					'blockLabel' => 'BL_SMTP',
					'table' => $this->getBaseTable()
				];
				break;
			case 'imap_encrypt':
				$params = [
					'name' => $key,
					'label' => 'FL_IMAP_ENCRYPT',
					'uitype' => 16,
					'typeofdata' => 'V~O',
					'maximumlength' => '5',
					'purifyType' => Purifier::TEXT,
					'blockLabel' => 'BL_IMAP',
					'defaultvalue' => '',
					'table' => $this->getBaseTable()
				];
				$params['picklistValues'] = [
					'ssl' => Language::translate('ssl', $this->getName(true)),
					'tls' => Language::translate('tls', $this->getName(true))
				];
				break;
			case 'smtp_encrypt':
				$params = [
					'name' => $key,
					'label' => 'FL_SMTP_ENCRYPT',
					'uitype' => 16,
					'typeofdata' => 'V~O',
					'maximumlength' => '5',
					'purifyType' => Purifier::TEXT,
					'blockLabel' => 'BL_SMTP',
					'defaultvalue' => '',
					'table' => $this->getBaseTable()
				];
				$params['picklistValues'] = [
					'ssl' => Language::translate('ssl', $this->getName(true)),
					'tls' => Language::translate('tls', $this->getName(true))
				];
				break;
			case 'session_lifetime':
				$params = [
					'name' => $key,
					'label' => 'FL_SESSION_LIFETIME',
					'uitype' => 7,
					'typeofdata' => 'I~M',
					'maximumlength' => '0,65535',
					'purifyType' => Purifier::BOOL,
					'blockLabel' => 'BL_OTHER',
					'table' => $this->getBaseTable()
				];
				break;
			case 'validate_cert':
				$params = [
					'name' => $key,
					'label' => 'FL_VALIDATE_CERT',
					'uitype' => 56,
					'typeofdata' => 'C~O',
					'maximumlength' => '1',
					'purifyType' => Purifier::BOOL,
					'blockLabel' => 'BL_BASE',
					'table' => $this->getBaseTable()
				];
				break;
			case 'spellcheck':
				$params = [
					'name' => $key,
					'label' => 'FL_SPELL_CHECK',
					'uitype' => 56,
					'typeofdata' => 'C~O',
					'maximumlength' => '1',
					'purifyType' => Purifier::BOOL,
					'blockLabel' => 'BL_OTHER',
					'table' => $this->getBaseTable()
				];
				break;
			case 'ip_check':
				$params = [
					'name' => $key,
					'label' => 'FL_IP_CHECK',
					'uitype' => 56,
					'typeofdata' => 'C~O',
					'maximumlength' => '1',
					'purifyType' => Purifier::BOOL,
					'blockLabel' => 'BL_OTHER',
					'table' => $this->getBaseTable()
				];
				break;
			case 'identities_level':
				$params = [
					'name' => $key,
					'label' => 'FL_IDENTITIES_LEVEL',
					'uitype' => 16,
					'typeofdata' => 'V~M',
					'maximumlength' => '1',
					'purifyType' => Purifier::INTEGER,
					'blockLabel' => 'BL_OTHER',
					'defaultvalue' => 0,
					'table' => $this->getBaseTable()
				];
				$params['picklistValues'] = [
					0 => Language::translate('identities_level_0', $this->getName(true)),
					1 => Language::translate('identities_level_1', $this->getName(true)),
					2 => Language::translate('identities_level_2', $this->getName(true)),
					3 => Language::translate('identities_level_3', $this->getName(true)),
					4 => Language::translate('identities_level_4', $this->getName(true))
				];
				break;
			case 'visible':
				$params = [
					'name' => $key,
					'label' => 'FL_VISIBLE',
					'uitype' => 56,
					'typeofdata' => 'C~O',
					'maximumlength' => '1',
					'purifyType' => Purifier::BOOL,
					'blockLabel' => 'BL_BASE',
					'table' => $this->getBaseTable()
				];
				break;
			case 'oauth_provider':
				$params = [
					'name' => $key,
					'label' => 'FL_OAUTH_PROVIDER',
					'uitype' => 16,
					'typeofdata' => 'V~M',
					'maximumlength' => '50',
					'purifyType' => Purifier::STANDARD,
					'blockLabel' => 'BL_BASE',
					'defaultvalue' => '',
					'table' => $this->getBaseTable(),
					'picklistValues' => array_map(fn ($provider) => Language::translate($provider->getLabel(), $this->getName(true)), OAuth::getProviders())
				];
				break;
			case 'redirect_uri_id':
				$params = [
					'name' => $key,
					'label' => 'FL_REDIRECT_URI_ID',
					'uitype' => 16,
					'typeofdata' => 'I~M',
					'maximumlength' => '2147483647',
					'purifyType' => Purifier::INTEGER,
					'blockLabel' => 'BL_BASE',
					'tooltip' => 'LBL_REDIRECT_URI_ID_DESC',
					'defaultvalue' => '',
					'table' => $this->getBaseTable(),
					'picklistValues' => array_map(static fn ($service) => $service['name'], Services::getByType(Services::OAUTH))
				];
				break;
			case 'client_id':
				$params = [
					'name' => $key,
					'label' => 'FL_CLIENT_ID',
					'uitype' => 1,
					'typeofdata' => 'V~M',
					'maximumlength' => '255',
					'purifyType' => Purifier::TEXT,
					'blockLabel' => 'BL_BASE',
					'table' => $this->getBaseTable()
				];
				break;
			case 'client_secret':
				$params = [
					'name' => $key,
					'label' => 'FL_CLIENT_SECRET',
					'uitype' => 99,
					'typeofdata' => 'V~M',
					'maximumlength' => '255',
					'purifyType' => 'raw',
					'blockLabel' => 'BL_BASE',
					'fromOutsideList' => true,
					'table' => $this->getBaseTable()
				];
				break;
			default:
				break;
		}

		return $params ? Vtiger_Field_Model::init($this->getName(true), $params, $key) : null;
	}

	public function dependency(string $field = ''): array
	{
		$dependency = [
			// hide if only one condition is valid
			'oauth_provider' => ['condition' => ['auth_method' => ['value' => 'oauth2', 'operator' => 'n']], 'default' => ''],
			'client_id' => ['condition' => ['auth_method' => ['value' => 'oauth2', 'operator' => 'n']], 'default' => ''],
			'client_secret' => ['condition' => ['auth_method' => ['value' => 'oauth2', 'operator' => 'n']], 'default' => ''],
			'redirect_uri_id' => ['condition' => ['auth_method' => ['value' => 'oauth2', 'operator' => 'n']], 'default' => ''],
		];

		return $field ? ($dependency[$field] ?? []) : $dependency;
	}
}
