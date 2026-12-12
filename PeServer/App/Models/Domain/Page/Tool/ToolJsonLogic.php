<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Tool;

use Exception;
use JsonException;
use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\App\Models\Domain\Page\Tool\ToolJsonModel;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;

/**
 * @extends PageLogicBase<ToolJsonModel>
 */
class ToolJsonLogic extends PageLogicBase
{
	public function __construct(LogicParameter $parameter)
	{
		parent::__construct($parameter);
	}

	#region PageLogicBase

	protected ?string $modelClassName = ToolJsonModel::class;
	protected array $validateCallModes = [LogicCallMode::Submit];

	protected function executeImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			$this->model->kind = ''; // @phpstan-ignore allowedValues.assignment
			return;
		}

		try {
			$json = json_decode($this->model->input, true, 1024, JSON_THROW_ON_ERROR);
		} catch (JsonException $ex) {
			$this->addError('tool_json_input', strval(($ex)));
			return;
		}

		try {
			switch ($this->model->kind) {
				case 'format':
					$this->model->result = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
					break;

				case 'minify':
					$this->model->result = json_encode($json, JSON_THROW_ON_ERROR);
					break;

				default:
					throw new Exception('kind');
			}
		} catch (JsonException $ex) {
			$this->addError('tool_json_input', $ex->getMessage());
			return;
		}

		$this->model->hasResult = true;
	}

	#endregion
}
