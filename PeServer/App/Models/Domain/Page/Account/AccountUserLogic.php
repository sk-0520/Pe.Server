<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\Core\Text;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\App\Models\SessionKey;
use PeServer\App\Models\AppCryptography;
use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\App\Models\Dao\Entities\UsersEntityDao;
use PeServer\App\Models\Dao\Entities\PluginsEntityDao;
use PeServer\Core\Collections\Arr;
use PeServer\Core\Mvc\Template\TemplateParameter;
use PeServer\Core\Throws\InvalidOperationException;

/**
 * @extends PageLogicBase<AccountUserModel>
 */
class AccountUserLogic extends PageLogicBase
{
	public function __construct(LogicParameter $parameter)
	{
		parent::__construct($parameter);
	}

	#region PageLogicBase

	protected ?string $modelClassName = AccountUserModel::class;
	protected array $validateCallModes = [LogicCallMode::Submit];

	/** @return TemplateParameter<AccountUserModel> */
	public function getViewData(): TemplateParameter
	{
		$parameter = parent::getViewData();
		if (!$parameter->model instanceof AccountUserModel) {
			throw new InvalidOperationException();
		}

		return new TemplateParameter($parameter->httpStatus, $parameter->values, $parameter->errors, $parameter->model);
	}

	protected function validateImpl(LogicCallMode $callMode): void
	{
		//NOP
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		$userInfo = $this->requireSession(SessionKey::ACCOUNT);

		$database = $this->openDatabase();

		$usersEntityDao = new UsersEntityDao($database);
		$pluginsEntityDao = new PluginsEntityDao($database);

		$userInfoData = $usersEntityDao->selectUserInfoData($userInfo->userId);
		$userPlugins = $pluginsEntityDao->selectPluginByUserId($userInfo->userId);

		$this->model->user = $userInfoData;
		$this->model->plugins = $userPlugins->rows;
	}

	#endregion
}
