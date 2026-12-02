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
 * 上限を含めて検証する。null は検証をスキップする。
 *
 * @extends ValidateBase<int|float|DateTimeInterface|IComparable|null>
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Max extends ValidateBase
{
	public function __construct(public int|float|DateTimeInterface|IComparable $max)
	{
		if (is_float($max) && is_nan($max)) {
			throw new InvalidArgumentException('max must not be NaN.');
		}
	}

	private function validateValue(int|float|DateTimeInterface|IComparable $value): bool
	{
		if (is_float($value) && is_nan($value)) {
			return false;
		}
		return Comparison::compare($value, $this->max) <= 0;
	}

	#[Override]
	public function validate(mixed $value, string $targetName): RequestValidationItem|null
	{
		if ($value === null || $this->validateValue($value)) {
			return null;
		}

		$max = Comparison::format($this->max);
		if ($max === null) {
			return new RequestValidationItem(I18n::message('request.model.validation.max:unformatted', [
				'TARGET_NAME' => $targetName,
			]));
		}
		return new RequestValidationItem(I18n::message('request.model.validation.max', [
			'TARGET_NAME' => $targetName,
			'MAX' => $max,
		]));
	}
}
