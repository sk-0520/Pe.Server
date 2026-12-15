<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\Core\Mvc\RequestModel\ModelMapping;
use PeServer\Core\Serialization\Converter\TrimStringConverter;

class AccountLoginModel
{
	#[ModelMapping('account_login_login_id', converter: TrimStringConverter::class)]
	public string $loginId = '';

	#[ModelMapping('account_login_password', converter: TrimStringConverter::class)]
	public string $password = '';
}
