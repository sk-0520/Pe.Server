<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\Logic;

use Override;
use PeServer\Core\Collections\Arr;
use PeServer\Core\Mvc\RequestModel\RequestParser;
use PeServer\Core\Mvc\RequestModel\RequestParsedResult;

/**
 * @template TModel of object
 */
abstract class ModelLogicBase extends LogicBase
{
	#region variable

	/**
	 * 検証自動呼び出し方法。
	 * 指定された呼び出し方法の場合、自動的に検証を行う。
	 *
	 * @var LogicCallMode[]
	 * */
	protected array $validateCallModes = [
		LogicCallMode::Submit
	];

	/** @var RequestParsedResult<TModel> */
	protected RequestParsedResult $parsedResult;

	#endregion

	public function __construct(
		LogicParameter $parameter,
		/** @var class-string<TModel> */
		protected string $modelClass
	) {
		parent::__construct($parameter);
	}

	#region property

	/** @var TModel */
	public object $model {
		get {
			return $this->parsedResult->model;
		}
	}

	#endregion

	#region function

	/**
	 * 要求データをマッピングして取得。
	 *
	 * 単純な構造にしかマッピングできない点に注意。
	 *
	 * @param string $className マッピング先のクラス名。
	 * @param class-string<TModel> $className
	 * @return RequestParsedResult<TModel>
	 */
	protected function getRequestModel(string $className): RequestParsedResult
	{
		$parser = new RequestParser($this->request);
		$parsedResult = $parser->parse($className);

		return $parsedResult;
	}

	#endregion

	#region LogicBase

	#[Override]
	protected function startup(LogicCallMode $callMode): void
	{
		$this->parsedResult = $this->getRequestModel($this->modelClass);
	}

	#[Override]
	protected function validateImpl(LogicCallMode $callMode): void
	{
		if (Arr::containsValue($this->validateCallModes, $callMode)) {
			foreach ($this->parsedResult->items as $key => $items) {
				foreach ($items as $item) {
					$this->addError($key, $item->message);
				}
			}
		}
	}


	#endregion
}
