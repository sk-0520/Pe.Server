<?php

declare(strict_types=1);

namespace PeServerUT\Core\Mvc\RequestModel\Validation;

use PeServer\Core\Mvc\RequestModel\Validation\Required;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;
use PeServerTest\TestClass;
use PHPUnit\Framework\Attributes\TestWith;

class RequiredTest extends TestClass
{
	#[TestWith([false, null])]
	#[TestWith([false, ''])]
	#[TestWith([true, '0'])]
	#[TestWith([true, 0])]
	#[TestWith([true, false])]
	#[TestWith([true, []])]
	#[TestWith([true, 'value'])]
	public function test_validate(bool $expected, mixed $value): void
	{
		$result = (new Required())->validate($value, 'value');
		$this->assertSame($expected, $result === null);
		if (!$expected) {
			$this->assertInstanceOf(RequestValidationItem::class, $result);
		}
	}
}
