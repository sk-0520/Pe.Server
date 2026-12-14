<?php

declare(strict_types=1);

namespace PeServerUT\Core\Mvc\RequestModel\Validation;

use PeServer\Core\Encoding;
use PeServer\Core\Mvc\RequestModel\Validation\TextLength;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;
use PeServerTest\TestClass;
use PHPUnit\Framework\Attributes\DataProvider;
use TypeError;

class TextLengthTest extends TestClass
{
	public static function provider_validate(): array
	{
		return [
			[true, null, TextLength::MODE_TEXT, 1, 2],
			[false, '', TextLength::MODE_TEXT, 1, 2],
			[true, 'あい', TextLength::MODE_TEXT, 1, 2],
			[false, 'あいう', TextLength::MODE_TEXT, 1, 2],
			[true, '', TextLength::MODE_TEXT, null, 2],
			[true, 'あ', TextLength::MODE_BYTE, 2, 2],
			[false, 'あい', TextLength::MODE_BYTE, null, 2],
			[true, '👨‍👩‍👧‍👦', TextLength::MODE_GRAPHEME, 1, 1],
			[true, "e\u{0301}", TextLength::MODE_GRAPHEME, 1, 1],
			[false, "e\u{0301}a", TextLength::MODE_GRAPHEME, null, 1],
			[false, "e\u{0301}", TextLength::MODE_TEXT, null, 1],
		];
	}

	#[DataProvider('provider_validate')]
	public function test_validate(bool $expected, ?string $value, int $mode, ?int $min, int $max): void
	{
		$validator = new TextLength($max, $min, $mode, Encoding::getShiftJis());

		$result = $validator->validate($value, 'value');
		$this->assertSame($expected, $result === null);
		if (!$expected) {
			$this->assertInstanceOf(RequestValidationItem::class, $result);
		}
	}

	public function test_byte_length_after_substitution(): void
	{
		$substitute = mb_substitute_character();
		try {
			mb_substitute_character(0x3F);
			$validator = new TextLength(1, mode: TextLength::MODE_BYTE, encoding: Encoding::getAscii());
			$this->assertNull($validator->validate('あ', 'value'));
		} finally {
			mb_substitute_character($substitute);
		}
	}

	public function test_grapheme_with_non_utf8_default(): void
	{
		$default = Encoding::getDefaultEncoding();
		try {
			Encoding::setDefaultEncoding(Encoding::getShiftJis());
			$validator = new TextLength(1, mode: TextLength::MODE_GRAPHEME);
			$this->assertNull($validator->validate("\x82\xA0", 'value'));
		} finally {
			Encoding::setDefaultEncoding($default);
		}
	}

	public function test_invalid_value_type(): void
	{
		$this->expectException(TypeError::class);
		(new TextLength(10))->validate(123, 'value');
	}

	public function test_invalid_mode(): void
	{
		$this->expectException(\InvalidArgumentException::class);
		(new TextLength(10, mode: 999))->validate('test', 'value');
	}
}
