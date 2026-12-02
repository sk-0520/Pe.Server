<?php

declare(strict_types=1);

namespace PeServerUT\Core\Mvc\RequestModel\Validation;

use InvalidArgumentException;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\RequestModel\Validation\Max;
use PeServer\Core\Mvc\RequestModel\Validation\Min;
use PeServer\Core\Mvc\RequestModel\Validation\Range;
use PeServer\Core\Mvc\RequestModel\Validation\Required;
use PeServer\Core\Mvc\RequestModel\Validation\TextLength;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;
use PeServerTest\TestClass;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use TypeError;

class NumericValidationTest extends TestClass
{
	public static function provider_validate(): array
	{
		return [
			[new Min(1.5), null, true],
			[new Min(1.5), 1.4, false],
			[new Min(1.5), 1.5, true],
			[new Min(1.5), 2, true],
			[new Max(-1), null, true],
			[new Max(-1), -2, true],
			[new Max(-1), -1.0, true],
			[new Max(-1), 0, false],
			[new Range(-1, 1.5), null, true],
			[new Range(-1, 1.5), -2, false],
			[new Range(-1, 1.5), -1, true],
			[new Range(-1, 1.5), 0, true],
			[new Range(-1, 1.5), 1.5, true],
			[new Range(-1, 1.5), 2, false],
			[new Range(1, 1), 1, true],
			[new Min(0), NAN, false],
			[new Max(0), NAN, false],
			[new Range(0, 1), NAN, false],
		];
	}

	#[DataProvider('provider_validate')]
	public function test_validate(Min|Max|Range $validator, int|float|null $value, bool $expected): void
	{
		$result = $validator->validate($value, 'value');
		$this->assertSame($expected, $result === null);
		if (!$expected) {
			$this->assertInstanceOf(RequestValidationItem::class, $result);
		}
	}

	public static function provider_invalid_type(): array
	{
		return [
			[new Min(1), '1'],
			[new Max(1), false],
			[new Range(1, 2), []],
		];
	}

	#[DataProvider('provider_invalid_type')]
	public function test_invalid_type(Min|Max|Range $validator, mixed $value): void
	{
		$this->expectException(TypeError::class);
		$validator->validate($value, 'value');
	}

	public static function provider_invalid_bounds(): array
	{
		return [
			[Min::class, [NAN]],
			[Max::class, [NAN]],
			[Range::class, [2, 1]],
			[Range::class, [NAN, 1]],
			[Range::class, [1, NAN]],
		];
	}

	#[DataProvider('provider_invalid_bounds')]
	public function test_invalid_bounds(string $className, array $bounds): void
	{
		$this->expectException(InvalidArgumentException::class);
		new $className(...$bounds);
	}

	public function test_validation_error_messages(): void
	{
		$configuration = new ReflectionProperty(I18n::class, 'i18nConfiguration');
		$original = $configuration->getValue();
		try {
			$configuration->setValue(null, [
				'request.model.validation.required' => ['*' => '{TARGET_NAME}:required'],
				'request.model.validation.min' => ['*' => '{TARGET_NAME}:{MIN}'],
				'request.model.validation.max' => ['*' => '{TARGET_NAME}:{MAX}'],
				'request.model.validation.range' => ['*' => '{TARGET_NAME}:{RANGE_MIN}-{RANGE_MAX}'],
				'request.model.validation.text_length:disabled-min' => ['*' => '{TARGET_NAME}:{SAFE_LENGTH}'],
				'request.model.validation.text_length:enabled-min' => ['*' => '{TARGET_NAME}:{RANGE_MIN}-{RANGE_MAX}'],
			]);

			$this->assertSame('field:required', (new Required())->validate(null, 'field')?->message);
			$this->assertSame('field:2.5', (new Min(2.5))->validate(2, 'field')?->message);
			$this->assertSame('field:2.5', (new Max(2.5))->validate(3, 'field')?->message);
			$this->assertSame('field:1-3', (new Range(1, 3))->validate(4, 'field')?->message);
			$this->assertSame('field:2', (new TextLength(2))->validate('abc', 'field')?->message);
			$this->assertSame('field:2-3', (new TextLength(3, min: 2))->validate('a', 'field')?->message);
		} finally {
			$configuration->setValue(null, $original);
		}
	}
}
