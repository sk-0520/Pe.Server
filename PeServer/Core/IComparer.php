<?php

declare(strict_types=1);

namespace PeServer\Core;

/**
 * @template TValue
 */
interface IComparer
{
	/**
	 * 左辺が小さい場合は負数、等しい場合は 0、大きい場合は正数を返す。
	 *
	 * @param TValue $left
	 * @param TValue $right
	 */
	public function compare(mixed $left, mixed $right): int;
}
