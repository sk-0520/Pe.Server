<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\Core\Mvc\RequestModel\ModelMapping;
use PeServer\Core\Serialization\Converter\TrimStringConverter;

class AccountUserPluginReserveModel
{
	#[ModelMapping('account_plugin_reserve_plugin_id', converter: TrimStringConverter::class)]
	public string $pluginId = '';

	#[ModelMapping('account_plugin_reserve_plugin_name', converter: TrimStringConverter::class)]
	public string $pluginName = '';
}
