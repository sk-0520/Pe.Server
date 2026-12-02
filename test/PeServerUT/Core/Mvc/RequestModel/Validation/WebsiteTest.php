<?php

declare(strict_types=1);

namespace PeServerUT\Core\Mvc\RequestModel\Validation;

use PeServer\Core\Mvc\RequestModel\RequestValidationItem;
use PeServer\Core\Mvc\RequestModel\Validation\Website;
use PeServerTest\TestClass;
use PHPUnit\Framework\Attributes\TestWith;
use TypeError;

class WebsiteTest extends TestClass
{
	#[TestWith([true, null])]
	#[TestWith([true, 'https://example.com/path'])]
	#[TestWith([true, 'http://example.com'])]
	#[TestWith([false, 'ftp://example.com'])]
	#[TestWith([false, 'not-a-url'])]
	public function test_validate(bool $expected, ?string $value): void
	{
		$result = (new Website())->validate($value, 'value');
		$this->assertSame($expected, $result === null);
		if (!$expected) {
			$this->assertInstanceOf(RequestValidationItem::class, $result);
		}
	}

	public function test_invalid_value_type(): void
	{
		$this->expectException(TypeError::class);
		(new Website())->validate(123, 'value');
	}
}
