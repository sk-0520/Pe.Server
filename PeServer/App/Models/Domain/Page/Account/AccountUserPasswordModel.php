<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\Core\Mvc\RequestModel\ModelMapping;
use PeServer\Core\Serialization\Converter\TrimStringConverter;

class AccountUserPasswordModel
{
	#[ModelMapping('account_password_current', converter: TrimStringConverter::class)]
	public string $current = '';

	#[ModelMapping('account_password_new')]
	public string $new = '';

	#[ModelMapping('account_password_confirm', converter: TrimStringConverter::class)]
	public string $confirm = '';
}
