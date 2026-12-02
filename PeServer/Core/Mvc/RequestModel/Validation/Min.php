<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel\Validation;

use Attribute;
use DateTimeInterface;
use InvalidArgumentException;
use Override;
use PeServer\Core\Comparison;
use PeServer\Core\IComparable;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;

/**
 * 下限を含めて検証する。null は検証をスキップする。
 *
 * @extends ValidateBase<int|float|DateTimeInterface|IComparable|null>
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Min extends ValidateBase
{
	public function __construct(public int|float|DateTimeInterface|IComparable $min)
	{
		if (is_float($min) && is_nan($min)) {
			throw new InvalidArgumentException('min must not be NaN.');
		}
	}

	private function validateValue(int|float|DateTimeInterface|IComparable $value): bool
	{
		if (is_float($value) && is_nan($value)) {
			return false;
		}
		return Comparison::compare($value, $this->min) >= 0;
	}

	#[Override]
	public function validate(mixed $value, string $targetName): RequestValidationItem|null
	{
		if ($value === null || $this->validateValue($value)) {
			return null;
		}

		$min = Comparison::format($this->min);
		if ($min === null) {
			return new RequestValidationItem(I18n::message('request.model.validation.min:unformatted', [
				'TARGET_NAME' => $targetName,
			]));
		}
		return new RequestValidationItem(I18n::message('request.model.validation.min', [
			'TARGET_NAME' => $targetName,
			'MIN' => $min,
		]));
	}
}
