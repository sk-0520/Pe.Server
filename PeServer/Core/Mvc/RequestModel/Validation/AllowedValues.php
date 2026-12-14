<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel\Validation;

use Attribute;
use Override;
use PeServer\Core\Collections\Arr;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;

/**
 * 候補のいずれかと一致するか検証する。null は検証をスキップする。
 *
 * @template TValue
 * @extends ValidateBase<mixed>
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class AllowedValues extends ValidateBase
{
	/**
	 * @param array<TValue> $values
	 * @param bool $ignoreCase 文字列同士の ASCII 大文字小文字を無視するか。
	 */
	public function __construct(public array $values, public bool $ignoreCase = false)
	{
		//NOP
	}

	#[Override]
	public function validate(mixed $value, string $targetName): RequestValidationItem|null
	{
		if ($value === null || Arr::in($this->values, $value)) {
			return null;
		}

		if ($this->ignoreCase && is_string($value)) {
			foreach ($this->values as $candidate) {
				if (is_string($candidate) && strcasecmp($candidate, $value) === 0) {
					return null;
				}
			}
		}

		return new RequestValidationItem(I18n::message('request.model.validation.allowed_values', [
			'TARGET_NAME' => $targetName,
		]));
	}
}
