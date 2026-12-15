<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\Core\Mvc\RequestModel\ModelMapping;
use PeServer\Core\Serialization\Converter\TrimStringConverter;

class AccountSignupStep2Model
{
	#[ModelMapping('token', converter: TrimStringConverter::class)]
	public string $token = '';

	#[ModelMapping('account_signup_email', converter: TrimStringConverter::class)]
	public string $email = '';

	#[ModelMapping('account_signup_login_id', converter: TrimStringConverter::class)]
	public string $loginId = '';

	#[ModelMapping('account_signup_password')]
	public string $password = '';

	#[ModelMapping('account_signup_password_confirm', converter: TrimStringConverter::class)]
	public string $passwordConfirm = '';

	#[ModelMapping('account_signup_name', converter: TrimStringConverter::class)]
	public string $name = '';
}
