<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel\Validation;

use Attribute;
use Override;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;

/**
 * メールアドレス形式か検証する。null は検証をスキップする。
 *
 * @extends ValidateBase<string|null>
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Email extends ValidateBase
{
	private function isValidEmail(string $value): bool
	{
		return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
	}

	#[Override]
	public function validate(mixed $value, string $targetName): RequestValidationItem|null
	{
		if ($value === null || $this->isValidEmail($value)) {
			return null;
		}

		return new RequestValidationItem(I18n::message('request.model.validation.email', [
			'TARGET_NAME' => $targetName,
		]));
	}
}
