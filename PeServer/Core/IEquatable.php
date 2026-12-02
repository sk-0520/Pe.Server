<?php

declare(strict_types=1);

namespace PeServer\Core;

/**
 * @template TValue
 */
interface IEquatable
{
	/**
	 * 対象と等しいかを判定する。
	 *
	 * @param TValue $other
	 */
	public function equals(mixed $other): bool;
}
