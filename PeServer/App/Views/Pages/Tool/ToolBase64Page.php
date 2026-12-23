<?php

declare(strict_types=1);

namespace PeServer\App\Views\Pages\Tool;

use Override;
use PeServer\App\Views\Components\Pages\Default\SpaDefaultPage;
use PeServer\App\Views\Components\Pages\Default\SpaDefaultPageProps;
use PeServer\Core\Mvc\Template\Node\INode;
use PeServer\Core\Mvc\Template\Node\RootProps;

/**
 * @extends ToolPageBase<RootProps<object>>
 */
class ToolBase64Page extends ToolPageBase
{
	#[Override]
	protected function getNode(): INode
	{
		return new SpaDefaultPage(new SpaDefaultPageProps(
			spaScriptPath: '/scripts/entry/tool/ToolBase64Page.js',
			parameter: $this->props->parameter,
			title: 'ツール/base64',
		), $this->context);
	}
}
