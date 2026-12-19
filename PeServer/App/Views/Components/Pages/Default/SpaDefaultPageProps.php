<?php

declare(strict_types=1);

namespace PeServer\App\Views\Components\Pages\Default;

use PeServer\Core\DI\Inject;
use PeServer\Core\Environment;
use PeServer\Core\Mvc\Template\Node\Html\Attribute\Value\Bcp47;
use PeServer\Core\Mvc\Template\Node\Html\CssSourceNode;
use PeServer\Core\Mvc\Template\Node\Html\ScriptSourceNodeBase;
use PeServer\Core\Text;
use PeServer\Core\Mvc\Template\Node\INode;
use PeServer\Core\Mvc\Template\TemplateParameter;

readonly class SpaDefaultPageProps extends DefaultPageProps
{
	/** @param TemplateParameter<object|null> $parameter */
	public function __construct(
		public string $spaScriptPath,
		TemplateParameter $parameter,
		Bcp47 $lang = Bcp47::Japanese,
		string|null $title = null,
		INode|null $customHeadNode = null,
		INode|null $customTailNode = null,
		ScriptSourceNodeBase|null $customScriptCode = null,
		CssSourceNode|null $customStyleCode = null,
		//string|null $defaultStylePath = null,
		//string|null $defaultScriptPath = null,
		INode|null $children = null,
	) {
		parent::__construct(
			parameter: $parameter,
			lang: $lang,
			title: $title,
			customHeadNode: $customHeadNode,
			customTailNode: $customTailNode,
			customScriptCode: $customScriptCode,
			customStyleCode: $customStyleCode,
			defaultStylePath: Text::EMPTY,
			defaultScriptPath: Text::EMPTY,
			children: $children,
		);
	}
}
