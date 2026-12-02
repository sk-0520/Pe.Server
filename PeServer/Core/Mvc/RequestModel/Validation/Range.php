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
 * 両端を含む範囲内か検証する。null は検証をスキップする。
 *
 * @extends ValidateBase<int|float|DateTimeInterface|IComparable|null>
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Range extends ValidateBase
{
	public function __construct(
		public int|float|DateTimeInterface|IComparable $min,
		public int|float|DateTimeInterface|IComparable $max
	) {
		if (Comparison::compare($min, $max) > 0) {
			throw new InvalidArgumentException('Invalid range.');
		}
	}

	private function validateValue(int|float|DateTimeInterface|IComparable $value): bool
	{
		if (is_float($value) && is_nan($value)) {
			return false;
		}
		return Comparison::compare($value, $this->min) >= 0 && Comparison::compare($value, $this->max) <= 0;
	}

	#[Override]
	public function validate(mixed $value, string $targetName): RequestValidationItem|null
	{
		if ($value === null || $this->validateValue($value)) {
			return null;
		}

		$min = Comparison::format($this->min);
		$max = Comparison::format($this->max);
		if ($min === null || $max === null) {
			return new RequestValidationItem(I18n::message('request.model.validation.range:unformatted', [
				'TARGET_NAME' => $targetName,
			]));
		}
		return new RequestValidationItem(I18n::message('request.model.validation.range', [
			'TARGET_NAME' => $targetName,
			'RANGE_MIN' => $min,
			'RANGE_MAX' => $max,
		]));
	}
}
