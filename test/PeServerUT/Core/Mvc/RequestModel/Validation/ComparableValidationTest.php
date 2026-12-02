<?php

declare(strict_types=1);

namespace PeServerUT\Core\Mvc\RequestModel\Validation;

use DateTime;
use DateTimeImmutable;
use InvalidArgumentException;
use PeServer\Core\Comparison;
use PeServer\Core\IComparable;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;
use PeServer\Core\Mvc\RequestModel\Validation\Max;
use PeServer\Core\Mvc\RequestModel\Validation\Min;
use PeServer\Core\Mvc\RequestModel\Validation\Range;
use PeServerTest\TestClass;
use ReflectionProperty;
use Stringable;

class ComparableValidationTest extends TestClass
{
	public function test_date_time_bounds(): void
	{
		$start = new DateTimeImmutable('2025-01-01T00:00:00+00:00');
		$end = new DateTimeImmutable('2025-01-02T00:00:00+00:00');
		$sameInstant = new DateTime('2025-01-01T09:00:00+09:00');
		$before = new DateTimeImmutable('2024-12-31T23:59:59.999999+00:00');
		$after = new DateTimeImmutable('2025-01-02T00:00:00.000001+00:00');

		$this->assertNull((new Min($start))->validate($sameInstant, 'value'));
		$this->assertInstanceOf(RequestValidationItem::class, (new Min($start))->validate($before, 'value'));
		$this->assertNull((new Max($end))->validate($end, 'value'));
		$this->assertInstanceOf(RequestValidationItem::class, (new Max($end))->validate($after, 'value'));
		$range = new Range($start, $end);
		$this->assertNull($range->validate($sameInstant, 'value'));
		$this->assertNull($range->validate($end, 'value'));
		$this->assertInstanceOf(RequestValidationItem::class, $range->validate($before, 'value'));
		$this->assertInstanceOf(RequestValidationItem::class, $range->validate($after, 'value'));
		$this->assertNull($range->validate(null, 'value'));
	}

	public function test_comparable_bounds(): void
	{
		$min = new LocalComparableValue(1);
		$max = new LocalComparableValue(3);

		$this->assertNull((new Min($min))->validate(new LocalComparableValue(1), 'value'));
		$this->assertInstanceOf(RequestValidationItem::class, (new Min($min))->validate(new LocalComparableValue(0), 'value'));
		$this->assertNull((new Max($max))->validate(new LocalComparableValue(3), 'value'));
		$this->assertInstanceOf(RequestValidationItem::class, (new Max($max))->validate(new LocalComparableValue(4), 'value'));
		$range = new Range($min, $max);
		$this->assertNull($range->validate(new LocalComparableValue(2), 'value'));
		$this->assertInstanceOf(RequestValidationItem::class, $range->validate(new LocalComparableValue(4), 'value'));
	}

	public function test_incompatible_types_are_rejected(): void
	{
		$this->expectException(InvalidArgumentException::class);
		(new Min(new DateTimeImmutable('2025-01-01')))->validate(1, 'value');
	}

	public function test_incompatible_range_bounds_are_rejected(): void
	{
		$this->expectException(InvalidArgumentException::class);
		new Range(1, new DateTimeImmutable('2025-01-01'));
	}

	public function test_reversed_date_range_is_rejected(): void
	{
		$this->expectException(InvalidArgumentException::class);
		new Range(new DateTimeImmutable('2025-01-02'), new DateTimeImmutable('2025-01-01'));
	}

	public function test_incompatible_comparable_types_are_rejected(): void
	{
		$this->expectException(InvalidArgumentException::class);
		(new Min(new LocalComparableValue(1)))->validate(new LocalPrintableValue(1), 'value');
	}

	public function test_bound_formatting(): void
	{
		$this->assertSame('2025-01-01T00:00:00.123456+09:00', Comparison::format(new DateTimeImmutable('2025-01-01T00:00:00.123456+09:00')));
		$this->assertSame('2', Comparison::format(new LocalPrintableValue(2)));
		$this->assertNull(Comparison::format(new LocalComparableValue(2)));
	}

	public function test_datetime_bound_message(): void
	{
		$validator = new Min(new DateTimeImmutable('2025-01-01T00:00:00+00:00'));

		$result = $validator->validate(new DateTimeImmutable('2024-12-31T00:00:00+00:00'), 'value');
		$this->assertSame('request.model.validation.min', $result?->message);
	}

	public function test_non_stringable_bounds_use_unformatted_messages(): void
	{
		$min = new LocalComparableValue(1);
		$max = new LocalComparableValue(3);

		$this->assertSame('request.model.validation.min:unformatted', (new Min($min))->validate(new LocalComparableValue(0), 'value')?->message);
		$this->assertSame('request.model.validation.max:unformatted', (new Max($max))->validate(new LocalComparableValue(4), 'value')?->message);
		$this->assertSame('request.model.validation.range:unformatted', (new Range($min, $max))->validate(new LocalComparableValue(4), 'value')?->message);
	}

	public function test_datetime_attribute(): void
	{
		$property = new ReflectionProperty(LocalAttributedModel::class, 'value');
		$validator = $property->getAttributes(Min::class)[0]->newInstance();

		$this->assertNull($validator->validate(new DateTimeImmutable('2025-01-01T00:00:00+00:00'), 'value'));
		$this->assertInstanceOf(RequestValidationItem::class, $validator->validate(new DateTimeImmutable('2024-12-31T23:59:59+00:00'), 'value'));
	}

	public function test_comparable_attribute(): void
	{
		$property = new ReflectionProperty(LocalAttributedModel::class, 'comparable');
		$validator = $property->getAttributes(Range::class)[0]->newInstance();

		$this->assertNull($validator->validate(new LocalComparableValue(2), 'value'));
		$this->assertInstanceOf(RequestValidationItem::class, $validator->validate(new LocalComparableValue(4), 'value'));
	}
}

class LocalComparableValue implements IComparable
{
	public function __construct(private int $value)
	{
		//NOP
	}

	public function compareTo(IComparable $other): int
	{
		if (!$other instanceof self) {
			throw new InvalidArgumentException('Incompatible value.');
		}
		return $this->value <=> $other->value;
	}
}

class LocalPrintableValue implements IComparable, Stringable
{
	public function __construct(private int $value)
	{
		//NOP
	}

	public function compareTo(IComparable $other): int
	{
		if (!$other instanceof self) {
			throw new InvalidArgumentException('Incompatible value.');
		}
		return $this->value <=> $other->value;
	}

	public function __toString(): string
	{
		return (string)$this->value;
	}
}

class LocalAttributedModel
{
	#[Min(new DateTimeImmutable('2025-01-01T00:00:00+00:00'))]
	public ?DateTimeImmutable $value = null;

	#[Range(new LocalComparableValue(1), new LocalComparableValue(3))]
	public ?LocalComparableValue $comparable = null;
}
