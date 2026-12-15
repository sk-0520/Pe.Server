<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\Core\Mvc\RequestModel\ModelMapping;
use PeServer\Core\Serialization\Converter\TrimStringConverter;

class AccountUserEditModel
{
	#[ModelMapping('account_edit_name', converter: TrimStringConverter::class)]
	public string $name = '';

	#[ModelMapping('account_edit_website', converter: TrimStringConverter::class)]
	public string $website = '';

	#[ModelMapping('account_edit_description', converter: TrimStringConverter::class)]
	public string $description = '';
}
