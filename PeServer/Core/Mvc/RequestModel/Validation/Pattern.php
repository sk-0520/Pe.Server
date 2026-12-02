<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel\Validation;

use Attribute;
use Override;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;
use PeServer\Core\Regex;

/**
 * 正規表現に一致するか検証する。null は検証をスキップする。
 *
 * @extends ValidateBase<string|null>
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Pattern extends ValidateBase
{
	public function __construct(
		/** @var literal-string */
		public string $pattern,
		public bool $negate = false
	) {
		//NOP
	}

	#[Override]
	public function validate(mixed $value, string $targetName): RequestValidationItem|null
	{
		if ($value === null) {
			return null;
		}

		$isMatch = (new Regex())->isMatch($value, $this->pattern);
		if ($isMatch !== $this->negate) {
			return null;
		}

		return new RequestValidationItem(I18n::message('request.model.validation.pattern', [
			'TARGET_NAME' => $targetName,
		]));
	}
}
