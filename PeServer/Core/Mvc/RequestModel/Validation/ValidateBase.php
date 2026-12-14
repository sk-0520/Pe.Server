<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel\Validation;

use PeServer\Core\Mvc\RequestModel\RequestValidationItem;

/**
 * @template TValue
 */
abstract class ValidateBase
{
	#region function

	/**
	 * 検証処理。
	 *
	 * @param TValue $value 検証する値。 TValue であることは保証される。
	 * @param string $targetName 検証対象の名前。
	 * @return RequestValidationItem|null 検証結果。null の場合は検証成功。
	 */
	abstract public function validate(mixed $value, string $targetName): RequestValidationItem|null;

	#endregion
}
