<?php

/**
 * KSeF Invoice Abstract Builder class file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Service\Builder;

use App\EventHandler;
use App\Integrations\KSeF\Exception\KSeFInvoiceBuilderException;
use App\Integrations\KSeF\Service\Builder\Rules\RuleInterface;
use App\Integrations\KSeF\Service\Mapper\MapperService;
use N1ebieski\KSEFClient\Exceptions\RuleValidationException;
use N1ebieski\KSEFClient\Support\AbstractDTO;

/**
 * KSeF Invoice Abstract Builder class.
 */
abstract class AbstractBuilder
{
	public const EVENT_BEFORE_BUILD = 'KSeFBuilderBefore';
	public const EVENT_AFTER_BUILD = 'KSeFBuilderAfter';
	/** @var MapperService Mapper service for field mapping operations */
	protected MapperService $mapperService;

	/** @var RuleInterface[] Array of rules to apply during building */
	protected array $rules = [];

	/** @var array Data array to hold mapped values */
	protected array $data = [];

	/**
	 * Constructor.
	 *
	 * @param MapperService $mapperService
	 */
	public function __construct(MapperService $mapperService)
	{
		$this->mapperService = $mapperService;
	}

	/**
	 * Add a rule to the builder.
	 *
	 * @param RuleInterface $rule The rule to add.
	 *
	 * @return self
	 */
	public function addRule(RuleInterface $rule): self
	{
		$this->rules[] = $rule;
		return $this;
	}

	/**
	 * Fill data from the record using the defined rules.
	 *
	 * @return self
	 */
	public function fillFromRecord(): self
	{
		foreach ($this->rules as $rule) {
			$rule->apply($this->data, $this->mapperService);
		}

		return $this;
	}

	public function setValue(string $key, mixed $value): self
	{
		$this->data[$key] = $value;
		return $this;
	}

	public function getValue(string $key): mixed
	{
		return $this->data[$key] ?? null;
	}

	/**
	 * Build and return the N1ebieski\KSEFClient\Support\AbstractDTO.
	 *
	 * @return AbstractDTO|array
	 */
	abstract public function build(): AbstractDTO|array;

	public function buildValue(string $className, string $key, mixed $optional = null)
	{
		try {
			if (null !== $optional && ($this->data[$key] ?? '') === '') {
				return $optional;
			}

			$value = $this->data[$key] ?? null;
			return '' === $className ? $value : new $className($value);
		} catch (\InvalidArgumentException|RuleValidationException $e) {
			$fieldName = $this->mapperService->getMapper()->get($key)->getField();
			$recordId = $this->mapperService->getRecord()->getId();
			throw new KSeFInvoiceBuilderException(\sprintf('%s|"%s" => %s|record => %s', $e->getMessage(), $fieldName, $key, $recordId));
		}
	}

	protected function getEventHandler(): EventHandler
	{
		return (new EventHandler())
			->setRecordModel($this->mapperService->getRecord())
			->setModuleName($this->mapperService->getRecord()->getModuleName())
			->setParam('mapperService', $this->mapperService)
			->setParam('builder', $this);
	}

	/**
	 * Helper method to check if any of the specified keys have non-empty values in the data array.
	 *
	 * @param array $keys The keys to check.
	 *
	 * @return bool True if any key has a non-empty value, false otherwise.
	 */
	protected function hasAnyValue(array $keys): bool
	{
		foreach ($keys as $key) {
			if (!empty($this->data[$key])) {
				return true;
			}
		}
		return false;
	}
}
