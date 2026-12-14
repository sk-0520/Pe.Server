<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\Template\Node;

use PeServer\Core\Mvc\Template\TemplateParameter;

/**
 * ページコンポーネントへ渡す共通 Props。
 *
 * @template TModel of object|null
 */
readonly class RootProps extends Props
{
	/** @param TemplateParameter<TModel> $parameter */
	public function __construct(
		public TemplateParameter $parameter,
	) {
		//NOP
	}
}
