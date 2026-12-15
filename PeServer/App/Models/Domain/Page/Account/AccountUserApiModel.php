<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\Core\Mvc\RequestModel\ModelMapping;

class AccountUserApiModel
{
	#[ModelMapping(ignore: true)]
	public bool $isRegister = false;

	#[ModelMapping(ignore: true)]
	public string $apiKey = '';

	#[ModelMapping(ignore: true)]
	public string $createdTimestamp = '';

	#[ModelMapping(ignore: true)]
	public ?string $secretKey = null;
}
