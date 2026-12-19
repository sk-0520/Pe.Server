<?php

declare(strict_types=1);

namespace PeServer\App\Views\Pages\Tool;

use Override;
use PeServer\App\Models\Domain\Page\Tool\ToolJsonModel;
use PeServer\App\Views\Components\Pages\Default\SpaDefaultPage;
use PeServer\App\Views\Components\Pages\Default\SpaDefaultPageProps;
use PeServer\Core\Mvc\Template\Node\Fragment;
use PeServer\Core\Mvc\Template\Node\INode;
use PeServer\Core\Mvc\Template\Node\RootProps;

/**
 * @extends ToolPageBase<RootProps<ToolJsonModel>>
 */
class ToolJsonPage extends ToolPageBase
{
	#[Override]
	protected function getNode(): INode
	{
		$toolModel = $this->props->parameter->model;

		return new SpaDefaultPage(new SpaDefaultPageProps(
			spaScriptPath: '/scripts/entry/tool/ToolJsonPage.js',
			parameter: $this->props->parameter,
			title: 'ツール/Json',
			children: new Fragment([
				$this->warning(),
				$this->form('/tool/json', 'tool_json_input', 'tool_json_kind', [
					'format' => '整形',
					'minify' => 'ちっちゃくする',
				], $toolModel->input, $toolModel->kind),
				$this->result('tool_json_result', $toolModel->hasResult, $toolModel->result),
			]),
		), $this->context);
	}
}
