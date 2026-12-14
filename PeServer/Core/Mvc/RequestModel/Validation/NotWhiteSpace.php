<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel\Validation;

use Attribute;
use Override;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;
use PeServer\Core\Text;

/**
 * null、空文字列、空白文字列でないか検証する。
 *
 * @extends ValidateBase<string|null>
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class NotWhiteSpace extends ValidateBase
{
	#[Override]
	public function validate(mixed $value, string $targetName): RequestValidationItem|null
	{
		if (!Text::isNullOrWhiteSpace($value)) {
			return null;
		}

		return new RequestValidationItem(I18n::message('request.model.validation.not_white_space', [
			'TARGET_NAME' => $targetName,
		]));
	}
}
