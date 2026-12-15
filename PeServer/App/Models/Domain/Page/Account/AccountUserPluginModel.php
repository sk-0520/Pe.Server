<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\App\Models\Data\Dto\PluginCategoryDto;
use PeServer\Core\Mvc\RequestModel\ModelMapping;
use PeServer\Core\Serialization\Converter\TrimStringConverter;

class AccountUserPluginModel
{
	#[ModelMapping('plugin_id', converter: TrimStringConverter::class)]
	public string $routePluginId = '';
	#[ModelMapping('from_account_plugin_plugin_id', converter: TrimStringConverter::class)]
	public string $fromPluginId = '';
	#[ModelMapping('account_plugin_plugin_id', converter: TrimStringConverter::class)]
	public string $pluginId = '';
	#[ModelMapping('account_plugin_plugin_name', converter: TrimStringConverter::class)]
	public string $pluginName = '';
	#[ModelMapping('account_plugin_display_name', converter: TrimStringConverter::class)]
	public string $displayName = '';
	#[ModelMapping('account_plugin_state', converter: TrimStringConverter::class)]
	public string $state = '';
	#[ModelMapping('account_plugin_check_url', converter: TrimStringConverter::class)]
	public string $checkUrl = '';
	#[ModelMapping('account_plugin_lp_url', converter: TrimStringConverter::class)]
	public string $landingUrl = '';
	#[ModelMapping('account_plugin_project_url', converter: TrimStringConverter::class)]
	public string $projectUrl = '';
	#[ModelMapping('account_plugin_description', converter: TrimStringConverter::class)]
	public string $description = '';

	/** @var PluginCategoryDto[] */
	#[ModelMapping(ignore: true)]
	public array $categories = [];
	/** @var string[] */
	#[ModelMapping(ignore: true)]
	public array $categoryMappings = [];
	/** @var string[] */
	#[ModelMapping(ignore: true)]
	public array $states = [];
	/** @var string[] */
	#[ModelMapping(ignore: true)]
	public array $editableStates = [];
	/** @var array<string,bool> */
	#[ModelMapping(ignore: true)]
	public array $selectedCategories = [];
	#[ModelMapping(ignore: true)]
	public string $inputPluginId = '';
	#[ModelMapping(ignore: true)]
	public string $inputPluginName = '';
	#[ModelMapping(ignore: true)]
	public string $inputState = '';
}
