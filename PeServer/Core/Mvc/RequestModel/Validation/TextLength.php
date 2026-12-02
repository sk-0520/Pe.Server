<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel\Validation;

use Attribute;
use Override;
use PeServer\Core\Encoding;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;
use PeServer\Core\Text;
use PeServer\Core\Throws\RegexException;

/**
 * @extends ValidateBase<string|null>
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class TextLength extends ValidateBase
{
	#region define

	/**
	 * $encoding に変換した後のバイト数。
	 */
	public const int MODE_BYTE = 1;
	/**
	 * 文字列長を実行中 PHP の文字列長(Text::getLength)で換算する。
	 */
	public const int MODE_TEXT = 2;
	/**
	 * 書記素クラスタの数。
	 */
	public const int MODE_GRAPHEME = 3;

	#endregion

	#region variable

	public readonly Encoding $encoding;

	#endregion

	/**
	 * Constructor for TextLength validation.
	 *
	 * @param positive-int $max
	 * @param non-negative-int|null $min
	 * @param self::MODE_* $mode
	 * @param Encoding|null $encoding
	 */
	public function __construct(
		public int $max,
		public ?int $min = null,
		public int $mode = self::MODE_TEXT,
		Encoding|null $encoding = null
	) {
		if ($min !== null && $max < $min) {
			throw new \InvalidArgumentException("\$max < \$min ($max < $min)");
		}

		$this->encoding = $encoding ?? Encoding::getDefaultEncoding();
	}

	#region function

	private function getLength(string $value): int
	{
		switch ($this->mode) {
			case self::MODE_BYTE:
				$length = $this->encoding->getBinary($value)->count();
				break;
			case self::MODE_TEXT:
				$length = Text::getLength($value);
				break;
			case self::MODE_GRAPHEME:
				$utf8 = Encoding::getUtf8()->getBinary($value);
				$length = preg_match_all('/\X/u', $utf8->raw);
				if ($length === false) {
					throw new RegexException(preg_last_error_msg(), preg_last_error());
				}
				break;
			default:
				throw new \InvalidArgumentException('Invalid text length mode: ' . $this->mode);
		}

		return $length;
	}

	#endregion

	#region ValidateBase

	#[Override]
	public function validate(mixed $value, string $targetName): RequestValidationItem|null
	{
		if ($value === null) {
			return null;
		}

		$length = $this->getLength($value);
		if ($length <= $this->max && ($this->min === null || $this->min <= $length)) {
			return null;
		}

		if ($this->min === null) {
			return new RequestValidationItem(I18n::message('request.model.validation.text_length:disabled-min', [
				'TARGET_NAME' => $targetName,
				'SAFE_LENGTH' => $this->max,
			]));
		}

		return new RequestValidationItem(I18n::message('request.model.validation.text_length:enabled-min', [
			'TARGET_NAME' => $targetName,
			'RANGE_MIN' => $this->min,
			'RANGE_MAX' => $this->max,
		]));
	}

	#endregion
}
