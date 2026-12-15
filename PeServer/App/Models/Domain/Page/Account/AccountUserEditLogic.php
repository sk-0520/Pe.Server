<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\App\Models\AppDatabaseCache;
use PeServer\App\Models\AuditLog;
use PeServer\App\Models\Dao\Entities\UsersEntityDao;
use PeServer\App\Models\Domain\AccountValidator;
use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\App\Models\Data\SessionAccount;
use PeServer\App\Models\SessionKey;
use PeServer\Core\Database\IDatabaseContext;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\Core\Mvc\Template\TemplateParameter;
use PeServer\Core\Throws\InvalidOperationException;

/**
 * @extends PageLogicBase<AccountUserEditModel>
 */
class AccountUserEditLogic extends PageLogicBase
{
	public function __construct(LogicParameter $parameter, private AppDatabaseCache $dbCache)
	{
		parent::__construct($parameter);
	}

	#region PageLogicBase

	protected ?string $modelClassName = AccountUserEditModel::class;
	protected array $validateCallModes = [LogicCallMode::Submit];

	/** @return TemplateParameter<AccountUserEditModel> */
	public function getViewData(): TemplateParameter
	{
		$parameter = parent::getViewData();
		if (!$parameter->model instanceof AccountUserEditModel) {
			throw new InvalidOperationException();
		}

		return new TemplateParameter($parameter->httpStatus, $parameter->values, $parameter->errors, $parameter->model);
	}

	protected function validateImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			return;
		}

		$accountValidator = new AccountValidator($this, $this->validator);
		$accountValidator->isUserName('account_edit_name', $this->model->name);
		$accountValidator->isWebsite('account_edit_website', $this->model->website);
		$accountValidator->isDescription('account_edit_description', $this->model->description);
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			$this->executeInitialize($callMode);
		} else {
			$this->executeSubmit($callMode);
		}
	}

	private function executeInitialize(LogicCallMode $callMode): void
	{
		$userInfo = $this->requireSession(SessionKey::ACCOUNT);

		$database = $this->openDatabase();
		$usersEntityDao = new UsersEntityDao($database);

		$userEditData = $usersEntityDao->selectUserEditData($userInfo->userId);

		$this->model->name = $userEditData->fields['name'];
		$this->model->website = $userEditData->fields['website'];
		$this->model->description = $userEditData->fields['description'];
	}

	private function executeSubmit(LogicCallMode $callMode): void
	{
		$userInfo = $this->requireSession(SessionKey::ACCOUNT);

		$params = [
			'user_id' => $userInfo->userId,
			'user_name' => $this->model->name,
			'website' => $this->model->website,
			'description' => $this->model->description,
		];

		$database = $this->openDatabase();

		$database->transaction(function (IDatabaseContext $context) use ($params) {
			$usersEntityDao = new UsersEntityDao($context);

			// ユーザー情報更新
			$usersEntityDao->updateUserSetting(
				$params['user_id'],
				$params['user_name'],
				$params['website'],
				$params['description']
			);

			$this->writeAuditLogCurrentUser(AuditLog::USER_EDIT, null, $context);

			return true;
		});


		$source = $this->requireSession(SessionKey::ACCOUNT);
		$account = new SessionAccount(
			$source->userId,
			$source->loginId,
			$params['user_name'],
			$source->level,
			$source->state
		);
		$this->setSession(SessionKey::ACCOUNT, $account);

		$this->addTemporaryMessage(I18n::message('message/flash/updated_user'));
		$this->dbCache->exportUserInformation();
	}

	#endregion
}
