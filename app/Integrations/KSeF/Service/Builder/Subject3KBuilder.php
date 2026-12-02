<?php
/**
 * KSeF Invoice Subject3 Builder class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Radosław Skrzypczak <r.skrzypczak@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Builder;

/**
 * KSeF Invoice Subject3 Builder class.
 */
final class Subject3KBuilder extends AbstractBuilder
{
	/** {@inheritDoc} */
	public function build(): array
	{
		$event = $this->getEventHandler();
		$event->trigger(self::EVENT_BEFORE_BUILD);

		$result = []; /* Not implemented yet */

		$event->setParam('build', $result)->trigger(self::EVENT_AFTER_BUILD);

		return $event->getParam('build');
	}
}
