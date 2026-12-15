<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\Core\I18n;
use PeServer\Core\Cryptography;
use PeServer\App\Models\AuditLog;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\Core\Mvc\Template\TemplateParameter;
use PeServer\Core\Throws\InvalidOperationException;
use PeServer\App\Models\SessionKey;
use PeServer\Core\Database\IDatabaseContext;
use PeServer\App\Models\Domain\AccountValidator;
use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\App\Models\Dao\Entities\UserAuthenticationsEntityDao;

/**
 * @extends PageLogicBase<AccountUserPasswordModel>
 */
class AccountUserPasswordLogic extends PageLogicBase
{
	public function __construct(LogicParameter $parameter)
	{
		parent::__construct($parameter);
	}

	#region PageLogicBase

	protected ?string $modelClassName = AccountUserPasswordModel::class;
	protected array $validateCallModes = [LogicCallMode::Submit];

	/** @return TemplateParameter<AccountUserPasswordModel> */
	public function getViewData(): TemplateParameter
	{
		$parameter = parent::getViewData();
		if (!$parameter->model instanceof AccountUserPasswordModel) {
			throw new InvalidOperationException();
		}

		$model = clone $parameter->model;
		$model->current = '';
		$model->new = '';
		$model->confirm = '';
		$parameter->values['account_password_current'] = '';
		$parameter->values['account_password_new'] = '';
		$parameter->values['account_password_confirm'] = '';
		return new TemplateParameter($parameter->httpStatus, $parameter->values, $parameter->errors, $model);
	}

	protected function validateImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			return;
		}

		$this->validator->isNotWhiteSpace('account_password_current', $this->model->current);
		$userInfo = $this->requireSession(SessionKey::ACCOUNT);
		$database = $this->openDatabase();
		$userAuthenticationsEntityDao = new UserAuthenticationsEntityDao($database);
		$passwords = $userAuthenticationsEntityDao->selectPassword($userInfo->userId);
		if (!Cryptography::verifyPassword($this->model->current, $passwords->fields['current_password'])) {
			$this->addError('account_password_current', I18n::message('error/password_incorrect'));
		}

		$accountValidator = new AccountValidator($this, $this->validator);
		$accountValidator->isPassword('account_password_new', $this->model->new);
		$this->validator->isNotWhiteSpace('account_password_confirm', $this->model->confirm);
		if ($this->model->confirm !== $this->model->new) {
			$this->addError('account_password_confirm', I18n::message('error/password_confirm'));
		}
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			return;
		}

		$userInfo = $this->requireSession(SessionKey::ACCOUNT);

		$newPassword = $this->model->new;

		$params = [
			'user_id' => $userInfo->userId,
			'password' => Cryptography::hashPassword($newPassword),
		];

		$database = $this->openDatabase();

		$database->transaction(function (IDatabaseContext $context) use ($params) {
			$userAuthenticationsEntityDao = new UserAuthenticationsEntityDao($context);
			$userAuthenticationsEntityDao->updateCurrentPassword($params['user_id'], $params['password']);

			$this->writeAuditLogCurrentUser(AuditLog::USER_PASSWORD_CHANGE, null, $context);

			return true;
		});


		$this->addTemporaryMessage(I18n::message('message/flash/updated_password'));
	}

	#endregion
}
