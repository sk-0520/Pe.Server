<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\Core\Mvc\RequestModel\ModelMapping;
use PeServer\Core\Serialization\Converter\TrimStringConverter;

class AccountUserEmailModel
{
	#[ModelMapping('account_email_mode', converter: TrimStringConverter::class)]
	public string $mode = '';

	#[ModelMapping('account_email_email', converter: TrimStringConverter::class)]
	public string $email = '';

	#[ModelMapping('account_email_token', converter: TrimStringConverter::class)]
	public string $token = '';

	#[ModelMapping(ignore: true)]
	public string $waitEmail = '';

	#[ModelMapping(ignore: true)]
	public string $tokenTimestampUtc = '';
}
