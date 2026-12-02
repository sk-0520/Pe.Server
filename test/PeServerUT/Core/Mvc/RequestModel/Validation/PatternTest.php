<?php

declare(strict_types=1);

namespace PeServerUT\Core\Mvc\RequestModel\Validation;

use PeServer\Core\Mvc\RequestModel\RequestValidationItem;
use PeServer\Core\Mvc\RequestModel\Validation\Pattern;
use PeServerTest\TestClass;
use PHPUnit\Framework\Attributes\TestWith;
use TypeError;

class PatternTest extends TestClass
{
	#[TestWith([true, '/^[a-z]+$/', false, 'letters'])]
	#[TestWith([false, '/^[a-z]+$/', false, 'letters1'])]
	#[TestWith([true, '/localhost/', true, 'https://example.com'])]
	#[TestWith([false, '/localhost/', true, 'http://localhost'])]
	#[TestWith([true, '/.*/', false, null])]
	public function test_validate(bool $expected, string $pattern, bool $negate, ?string $value): void
	{
		$result = (new Pattern($pattern, $negate))->validate($value, 'value');
		$this->assertSame($expected, $result === null);
		if (!$expected) {
			$this->assertInstanceOf(RequestValidationItem::class, $result);
		}
	}

	public function test_invalid_value_type(): void
	{
		$this->expectException(TypeError::class);
		(new Pattern('/.*/'))->validate(123, 'value');
	}
}
