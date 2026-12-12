<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Tool;

use Exception;
use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;

/**
 * @extends PageLogicBase<ToolBase64Model>
 */
class ToolBase64Logic extends PageLogicBase
{
	public function __construct(LogicParameter $parameter)
	{
		parent::__construct($parameter);
		$this->modelClassName = ToolBase64Model::class;
		$this->validateCallModes = [LogicCallMode::Submit];
	}

	#region PageLogicBase

	protected function startup(LogicCallMode $callMode): void
	{
		$this->setValue('tool_base64_input', $this->model->input);
		$this->setValue('tool_base64_kind', $this->model->kind);
		$this->setValue('tool_base64_result', $this->model->result);
		$this->setValue('has_result', $this->model->hasResult);
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			$this->model->kind = 'encode';
			$this->setValue('tool_base64_kind', $this->model->kind);
			return;
		}

		switch ($this->model->kind) {
			case 'encode':
				$this->model->result = base64_encode($this->model->input);
				break;

			case 'decode':
				$this->model->result = base64_decode($this->model->input);
				break;

			default:
				throw new Exception('kind');
		}

		$this->model->hasResult = true;
		$this->setValue('has_result', $this->model->hasResult);
		$this->setValue('tool_base64_result', $this->model->result);
	}

	#endregion
}
