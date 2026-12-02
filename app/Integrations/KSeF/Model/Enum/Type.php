<?php
/**
 * KSeF Type enum file.
 *
 * @copyright YetiForce S.A.
 * @license   YetiForce Public License 7.0 (licenses/LicenseEN.txt or yetiforce.com)
 * @author    Michał Stancelewski <m.stancelewski@yetiforce.com>
 */
declare(strict_types=1);

namespace App\Integrations\KSeF\Model\Enum;

/**
 * KSeF Type enum.
 */
enum Type
{
	case STRING;
	case FLOAT;
	case INTEGER;
	case BOOL;
	case DATE;
	case STRING_NULLABLE;
	case FLOAT_NULLABLE;
	case INTEGER_NULLABLE;
	case BOOL_NULLABLE;
	case DATE_NULLABLE;

	/**
	 * Cast value to the enum type.
	 *
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	public function cast(mixed $value): mixed
	{
		return match ($this) {
			self::STRING => (string) $value,
			self::FLOAT => (float) $value,
			self::INTEGER => (int) $value,
			self::BOOL => (bool) $value,
			self::DATE => (\is_string($value) && '' !== $value) ? new \DateTime($value) : null,

			self::STRING_NULLABLE => null === $value ? null : (string) $value,
			self::FLOAT_NULLABLE => null === $value ? null : (float) $value,
			self::INTEGER_NULLABLE => null === $value ? null : (int) $value,
			self::BOOL_NULLABLE => null === $value ? null : (bool) $value,
			self::DATE_NULLABLE => null === $value ? null : ((\is_string($value) && '' !== $value) ? new \DateTime($value) : null),
		};
	}
}
