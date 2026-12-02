<?php

declare(strict_types=1);

namespace PeServer\Core;

use DateTimeInterface;
use InvalidArgumentException;
use Stringable;

final class Comparison
{
	public static function compare(int|float|DateTimeInterface|IComparable $left, int|float|DateTimeInterface|IComparable $right): int
	{
		if ((is_int($left) || is_float($left)) && (is_int($right) || is_float($right))) {
			if (is_nan($left) || is_nan($right)) {
				throw new InvalidArgumentException('NaN cannot be compared.');
			}
			return $left <=> $right;
		}
		if ($left instanceof DateTimeInterface && $right instanceof DateTimeInterface) {
			return $left <=> $right;
		}
		if ($left instanceof IComparable && $right instanceof IComparable) {
			return $left->compareTo($right);
		}

		throw new InvalidArgumentException('Incompatible comparison types.');
	}

	public static function format(int|float|DateTimeInterface|IComparable $value): ?string
	{
		if ($value instanceof DateTimeInterface) {
			return $value->format('Y-m-d\TH:i:s.uP');
		}
		if ($value instanceof IComparable && !$value instanceof Stringable) {
			return null;
		}
		return (string)$value;
	}
}
