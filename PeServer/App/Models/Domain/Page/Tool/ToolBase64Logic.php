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
	}

	#region PageLogicBase

	protected ?string $modelClassName = ToolBase64Model::class;
	protected array $validateCallModes = [LogicCallMode::Submit];

	protected function executeImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			$this->model->kind = 'encode';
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
	}

	#endregion
}
