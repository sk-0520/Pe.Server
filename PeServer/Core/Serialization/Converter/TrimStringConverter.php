<?php

declare(strict_types=1);

namespace PeServer\Core\Serialization\Converter;

use PeServer\Core\Text;
use PeServer\Core\Throws\InvalidOperationException;
use ReflectionNamedType;

/**
 * @extends TypeConverterBase<string>
 */
class TrimStringConverter extends TypeConverterBase
{
	public function read(string $name, ReflectionNamedType $type, mixed $raw): string
	{
		if (!is_string($raw)) {
			throw new InvalidOperationException("$name: expected string");
		}

		return Text::trim($raw);
	}
}
