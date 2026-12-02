<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel;

/**
 * @template TModel of object
 */
class RequestParsedResult
{
	public function __construct(
		/** @var TModel */
		public object $model,
		/** @var array<string,RequestValidationItem[]> */
		public array $items,
	) {
		//NOP
	}

	#region function

	public function isValid(): bool
	{
		return count($this->items) === 0;
	}

	#endregion
}
