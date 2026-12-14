<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel;

use Attribute;
use PeServer\Core\Serialization\Converter\TypeConverterBase;
use PeServer\Core\Serialization\Mapping;
use PeServer\Core\Text;

/**
 * モデルマッピング設定。
 *
 * Mapping を制限したものになる。
 * 実際の使用は Mapper を経由しない点に注意。
 *
 * @codeCoverageIgnore
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
readonly class ModelMapping extends Mapping
{
	/**
	 * 生成。
	 *
	 * 名前付き引数で呼び出すが吉。
	 *
	 * @param string $name 対象キー名。未設定の場合はプロパティ名から判定する。
	 * @param string $arrayValueClassName マッピング先が配列の場合に割り当てるオブジェクト。指定がない場合はただの配列となる。
	 * @phpstan-param class-string|Text::EMPTY $arrayValueClassName
	 * @param string $converter オブジェクト変換処理用の変換クラス名。
	 * @phpstan-param class-string<TypeConverterBase<class-string>>|string $converter
	 * @param bool $ignore リクエストからのマッピングと検証を行わない。
	 */
	public function __construct(
		string $name = Text::EMPTY,
		string $arrayValueClassName = Text::EMPTY,
		string $converter = Text::EMPTY,
		public bool $ignore = false,
	) {
		parent::__construct($name, Mapping::FLAG_NONE, $arrayValueClassName, $converter);
	}
}
