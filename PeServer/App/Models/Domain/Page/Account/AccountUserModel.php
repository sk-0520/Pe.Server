<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\App\Models\Data\Dto\UserInformationDto;
use PeServer\Core\Mvc\RequestModel\ModelMapping;

class AccountUserModel
{
	#[ModelMapping(ignore: true)]
	public UserInformationDto $user;

	/** @var array<array{plugin_id:string,plugin_name:string,display_name:string,state:string}> */
	#[ModelMapping(ignore: true)]
	public array $plugins = [];
}
