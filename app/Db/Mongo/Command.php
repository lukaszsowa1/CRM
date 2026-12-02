<?php
/**
 * MongoDB Command yii file override
 *
 * @package \App\Db\Mongo
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Mateusz Slominski <m.slominski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Db\Mongo;

/**
 * {@inheritDoc}
 */
class Command extends \yii\mongodb\Command
{

	/**
	 * {@inheritDoc}
	 */
	public function executeBatch($collectionName, $options = [], $execOptions = [])
	{
		return parent::executeBatch($this->db->resolveDocumentPrefix($collectionName), $options, $execOptions);
	}
}
