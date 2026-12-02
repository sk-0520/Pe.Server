<?php

declare(strict_types=1);

namespace PeServerUT\Core\Mvc\RequestModel\Validation;

use PeServer\Core\Mvc\RequestModel\RequestValidationItem;
use PeServer\Core\Mvc\RequestModel\Validation\NotWhiteSpace;
use PeServerTest\TestClass;
use PHPUnit\Framework\Attributes\TestWith;
use TypeError;

class NotWhiteSpaceTest extends TestClass
{
	#[TestWith([false, null])]
	#[TestWith([false, ''])]
	#[TestWith([false, " \t\n"])]
	#[TestWith([true, '0'])]
	#[TestWith([true, 'text'])]
	public function test_validate(bool $expected, ?string $value): void
	{
		$result = (new NotWhiteSpace())->validate($value, 'value');
		$this->assertSame($expected, $result === null);
		if (!$expected) {
			$this->assertInstanceOf(RequestValidationItem::class, $result);
		}
	}

	public function test_invalid_value_type(): void
	{
		$this->expectException(TypeError::class);
		(new NotWhiteSpace())->validate(123, 'value');
	}
}
