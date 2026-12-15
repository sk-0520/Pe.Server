<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\App\Models\AppEmailInformation;
use PeServer\Core\Mvc\RequestModel\ModelMapping;
use PeServer\Core\Serialization\Converter\TrimStringConverter;

class AccountSignupStep1Model
{
	#[ModelMapping('account_signup_email', converter: TrimStringConverter::class)]
	public string $email = '';

	#[ModelMapping('account_signup_token', converter: TrimStringConverter::class)]
	public string $token = '';

	#[ModelMapping('account_signup_value', converter: TrimStringConverter::class)]
	public string $inputValue = '';

	#[ModelMapping(ignore: true)]
	public string $challenge = '';

	#[ModelMapping(ignore: true)]
	public AppEmailInformation $emailInformation;
}
