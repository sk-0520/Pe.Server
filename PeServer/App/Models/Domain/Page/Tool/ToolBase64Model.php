<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Tool;

use Exception;
use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\Core\Mvc\RequestModel\ModelMapping;

class ToolBase64Model
{
	#region variable

	#[ModelMapping("tool_base64_input")]
	public string $input = "";
	#[ModelMapping("tool_base64_kind")]
	public string $kind = "";
	#[ModelMapping("tool_base64_result")]
	public string $result = "";
	#[ModelMapping("has_result", ignore: true)]
	public bool $hasResult = false;

	#endregion
}
