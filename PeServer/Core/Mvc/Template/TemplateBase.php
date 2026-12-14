<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\Template;

use PeServer\Core\Mvc\Template\TemplateParameter;

/**
 * View側のテンプレート処理。
 *
 * 初期化の呼び出しが必須。
 */
abstract class TemplateBase implements ITemplate
{
	protected function __construct(
		protected TemplateOptions $options
	) {
		//NOP
	}

	#region function

	/** @param TemplateParameter<object|null> $parameter */
	abstract public function build(string $templateName, TemplateParameter $parameter): string;

	#endregion
}
