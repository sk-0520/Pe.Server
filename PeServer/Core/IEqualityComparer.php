<?php

declare(strict_types=1);

namespace PeServer\Core;

/**
 * @template TValue
 */
interface IEqualityComparer
{
	/**
	 * 2 つの値が等しいかを判定する。
	 *
	 * @param TValue $left
	 * @param TValue $right
	 */
	public function equals(mixed $left, mixed $right): bool;

	/**
	 * 等しい値には同じハッシュ値を返す。
	 *
	 * @param TValue $value
	 */
	public function getHashCode(mixed $value): int;
}
