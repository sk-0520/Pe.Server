<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel;

class RequestValidationItem
{
	public function __construct(
		public string $message,
	) {
		//NOP
	}
}
