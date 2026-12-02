<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel\Validation;

use Attribute;
use Override;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;

/**
 * null と空文字列を不正とする。
 *
 * @template TValue
 * @extends ValidateBase<TValue>
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Required extends ValidateBase
{
	#region function

	#[Override]
	public function validate(mixed $value, string $targetName): RequestValidationItem|null
	{
		if ($value !== null && $value !== '') {
			return null;
		}

		return new RequestValidationItem(I18n::message('request.model.validation.required', [
			'TARGET_NAME' => $targetName,
		]));
	}

	#endregion
}
