<?php

declare(strict_types=1);

namespace PeServer\App\Views\Pages\Home;

use Override;
use PeServer\Core\Mvc\Template\Node\Fragment;
use PeServer\Core\Mvc\Template\Node\Html\Attribute\HTMLAnchorAttributes;
use PeServer\Core\Mvc\Template\Node\Html\Attribute\HTMLBrAttributes;
use PeServer\Core\Mvc\Template\Node\Html\Attribute\HTMLTableCellAttributes;
use PeServer\Core\Mvc\Template\Node\Html\Attribute\HTMLTableHeaderCellAttributes;
use PeServer\Core\Mvc\Template\Node\Html\Attribute\HtmlGlobalAttributes;
use PeServer\Core\Mvc\Template\Node\INode;
use PeServer\Core\Mvc\Template\Node\RootProps;
use PeServer\Core\Mvc\Template\Node\TextNode;
use PeServer\Core\Text;

/**
 * @extends HomePageBase<RootProps>
 */
class HomeHealthcheckPage extends HomePageBase
{
	#[Override]
	protected function getNode(): INode
	{
		return $this->layout('ヘルスチェック', new Fragment([
			$this->context->builder->section(
				new HtmlGlobalAttributes(),
				new Fragment([
					$this->context->builder->p(
						new HtmlGlobalAttributes(
							style: <<<CSS

							font-size: 30vh;
							line-height: 30vh;
							text-align: center;
							margin: 0;
							padding: 0;

							CSS
						),
						new TextNode('🤗')
					)
				])
			)
		]));
	}
}
