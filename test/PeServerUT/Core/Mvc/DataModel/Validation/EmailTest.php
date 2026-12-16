<?php

declare(strict_types=1);

namespace PeServerUT\Core\Mvc\DataModel\Validation;

use PeServer\Core\Mvc\DataModel\RequestValidationItem;
use PeServer\Core\Mvc\DataModel\Validation\Email;
use PeServerTest\TestClass;
use PHPUnit\Framework\Attributes\TestWith;
use TypeError;

class EmailTest extends TestClass
{
	#[TestWith([true, null])]
	#[TestWith([true, 'user@example.com'])]
	#[TestWith([false, 'not-an-email'])]
	public function test_validate(bool $expected, ?string $value): void
	{
		$result = (new Email())->validate($value, 'value');
		$this->assertSame($expected, $result === null);
		if (!$expected) {
			$this->assertInstanceOf(RequestValidationItem::class, $result);
		}
	}

	public function test_invalid_value_type(): void
	{
		$this->expectException(TypeError::class);
		(new Email())->validate(123, 'value');
	}
}
