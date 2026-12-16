<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\App\Models\AppEmailInformation;
use PeServer\Core\Mvc\DataModel\ModelMapping;

class AccountSignupNotifyModel
{
	#[ModelMapping(ignore: true)]
	public AppEmailInformation $emailInformation;
}
