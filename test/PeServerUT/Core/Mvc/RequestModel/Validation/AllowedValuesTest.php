<?php

declare(strict_types=1);

namespace PeServerUT\Core\Mvc\RequestModel\Validation;

use PeServer\Core\Mvc\RequestModel\Validation\AllowedValues;
use PeServerTest\TestClass;
use PHPUnit\Framework\Attributes\TestWith;

class AllowedValuesTest extends TestClass
{
	#[TestWith([['encode', 'decode'], 'encode', true])]
	#[TestWith([['encode', 'decode'], 'not-encode', false])]
	#[TestWith([['encode', 'decode'], 'Encode', false])]
	#[TestWith([[1], '1', false])]
	#[TestWith([[0], false, false])]
	#[TestWith([[''], '', true])]
	#[TestWith([[], '', false])]
	#[TestWith([[], null, true])]
	public function test_validate(array $values, mixed $value, bool $valid): void
	{
		$result = (new AllowedValues($values))->validate($value, 'kind');

		if ($valid) {
			$this->assertNull($result);
		} else {
			$this->assertNotNull($result);
			$this->assertSame('入力可能な値を選択してください', $result->message);
		}
	}

	#[TestWith([['encode', 'decode'], 'EnCoDe', true])]
	#[TestWith([['encode', 'decode'], 'not-encode', false])]
	#[TestWith([[''], '', true])]
	#[TestWith([[], '', false])]
	#[TestWith([[], null, true])]
	#[TestWith([[1], 1, true])]
	#[TestWith([[1], '1', false])]
	#[TestWith([['1'], 1, false])]
	#[TestWith([[0], false, false])]
	#[TestWith([[1], 1.0, false])]
	#[TestWith([['Ä'], 'ä', false])]
	#[TestWith([["A\0B"], "a\0b", true])]
	public function test_validate_ignore_case(array $values, mixed $value, bool $valid): void
	{
		$result = (new AllowedValues($values, ignoreCase: true))->validate($value, 'kind');

		$this->assertSame($valid, $result === null);
	}

	public function test_validate_explicit_case_sensitive(): void
	{
		$this->assertNotNull((new AllowedValues(['encode'], false))->validate('Encode', 'kind'));
	}

	public function test_non_string_values_remain_strict(): void
	{
		$object = new \stdClass();
		$validator = new AllowedValues([$object, [1]], true);

		$this->assertNull($validator->validate($object, 'kind'));
		$this->assertNotNull($validator->validate(new \stdClass(), 'kind'));
		$this->assertNull($validator->validate([1], 'kind'));
		$this->assertNotNull($validator->validate(['1'], 'kind'));
	}
}
