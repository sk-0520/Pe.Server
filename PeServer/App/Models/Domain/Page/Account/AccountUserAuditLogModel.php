<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\Core\Database\DatabaseTableResult;
use PeServer\Core\Mvc\Pagination;
use PeServer\Core\Mvc\RequestModel\ModelMapping;
use PeServer\Core\Serialization\Converter\TrimStringConverter;

class AccountUserAuditLogModel
{
	#[ModelMapping('page_number', converter: TrimStringConverter::class)]
	public string $pageNumber = '';

	/** @var DatabaseTableResult<array{timestamp:string,event:string,info:string,ip_address:string,user_agent:string}> */
	#[ModelMapping(ignore: true)]
	public DatabaseTableResult $items;

	#[ModelMapping(ignore: true)]
	public Pagination $pager;
}
