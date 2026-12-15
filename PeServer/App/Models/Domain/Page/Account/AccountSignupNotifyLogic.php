<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\App\Models\AppConfiguration;
use PeServer\App\Models\AppEmailInformation;
use PeServer\App\Models\Data\EmailInformation;
use PeServer\App\Models\Data\SessionAnonymous;
use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\App\Models\Domain\Page\SessionAnonymousTrait;
use PeServer\App\Models\SessionKey;
use PeServer\Core\Http\HttpStatus;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\Core\Mvc\Template\TemplateParameter;
use PeServer\Core\Text;
use PeServer\Core\Throws\HttpStatusException;
use PeServer\Core\Throws\InvalidOperationException;

/**
 * @extends PageLogicBase<AccountSignupNotifyModel>
 */
class AccountSignupNotifyLogic extends PageLogicBase
{
	use SessionAnonymousTrait;

	public function __construct(LogicParameter $parameter, private AppEmailInformation $appEmailInformation)
	{
		parent::__construct($parameter);
	}

	#region PageLogicBase

	protected ?string $modelClassName = AccountSignupNotifyModel::class;
	protected array $validateCallModes = [LogicCallMode::Submit];

	/** @return TemplateParameter<AccountSignupNotifyModel> */
	public function getViewData(): TemplateParameter
	{
		$parameter = parent::getViewData();
		if (!$parameter->model instanceof AccountSignupNotifyModel) {
			throw new InvalidOperationException();
		}

		return new TemplateParameter($parameter->httpStatus, $parameter->values, $parameter->errors, $parameter->model);
	}

	protected function validateImpl(LogicCallMode $callMode): void
	{
		$this->throwHttpStatusIfNotSignup1(HttpStatus::NotFound);
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		$this->model->emailInformation = $this->appEmailInformation;
	}

	#endregion
}
