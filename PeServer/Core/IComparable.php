<?php

declare(strict_types=1);

namespace PeServer\Core;

/**
 */
interface IComparable
{
	/**
	 * 比較対象より小さい場合は負数、等しい場合は 0、大きい場合は正数を返す。
	 * 比較できない対象には例外を投げる。
	 */
	public function compareTo(IComparable $other): int;
}
