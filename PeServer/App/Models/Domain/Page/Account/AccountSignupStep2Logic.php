<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\App\Models\AppCryptography;
use PeServer\App\Models\AppDatabaseCache;
use PeServer\App\Models\AppMailer;
use PeServer\App\Models\AppTemplate;
use PeServer\App\Models\AuditLog;
use PeServer\App\Models\Dao\Entities\SignUpWaitEmailsEntityDao;
use PeServer\App\Models\Dao\Entities\UserAuthenticationsEntityDao;
use PeServer\App\Models\Dao\Entities\UsersEntityDao;
use PeServer\App\Models\Domain\AccountValidator;
use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\App\Models\Domain\Page\SessionAnonymousTrait;
use PeServer\App\Models\Domain\UserLevel;
use PeServer\App\Models\Domain\UserState;
use PeServer\App\Models\Domain\UserUtility;
use PeServer\App\Models\Data\SessionAccount;
use PeServer\App\Models\Data\SessionAnonymous;
use PeServer\App\Models\SessionKey;
use PeServer\Core\Cryptography;
use PeServer\Core\Database\IDatabaseContext;
use PeServer\Core\Http\HttpStatus;
use PeServer\Core\I18n;
use PeServer\Core\Mail\EmailAddress;
use PeServer\Core\Mail\EmailMessage;
use PeServer\Core\Mail\Mailer;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\Core\Mvc\Template\TemplateParameter;
use PeServer\Core\Text;
use PeServer\Core\Throws\InvalidOperationException;

/**
 * @extends PageLogicBase<AccountSignupStep2Model>
 */
class AccountSignupStep2Logic extends PageLogicBase
{
	use SessionAnonymousTrait;

	public function __construct(LogicParameter $parameter, private AppCryptography $cryptography, private AppDatabaseCache $dbCache, private Mailer $mailer, private AppTemplate $appTemplate)
	{
		parent::__construct($parameter);
	}

	#region PageLogicBase

	protected ?string $modelClassName = AccountSignupStep2Model::class;
	protected array $validateCallModes = [LogicCallMode::Submit];

	protected function startup(LogicCallMode $callMode): void
	{
		if ($callMode !== LogicCallMode::Initialize) {
			$this->throwHttpStatusIfNotSignup2(HttpStatus::NotFound);
		}
	}

	/** @return TemplateParameter<AccountSignupStep2Model> */
	public function getViewData(): TemplateParameter
	{
		$parameter = parent::getViewData();
		if (!$parameter->model instanceof AccountSignupStep2Model) {
			throw new InvalidOperationException();
		}

		$model = clone $parameter->model;
		$model->password = '';
		$model->passwordConfirm = '';
		$parameter->values['account_signup_password'] = '';
		$parameter->values['account_signup_password_confirm'] = '';
		return new TemplateParameter($parameter->httpStatus, $parameter->values, $parameter->errors, $model);
	}

	protected function validateImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			return;
		}

		$accountValidator = new AccountValidator($this, $this->validator);
		if ($accountValidator->isEmail('account_signup_email', $this->model->email)) {
			$database = $this->openDatabase();
			$signUpWaitEmailsEntityDao = new SignUpWaitEmailsEntityDao($database);
			$email = $signUpWaitEmailsEntityDao->selectEmail($this->model->token);
			$rawEmail = $this->cryptography->decrypt($email);
			if ($this->model->email !== $rawEmail) {
				$this->addError('account_signup_email', I18n::message('error/sign_up_not_equal_email'));
			}
		}

		if ($accountValidator->isLoginId('account_signup_login_id', $this->model->loginId)) {
			$database = $this->openDatabase();
			$accountValidator->isFreeLoginId($database, 'account_signup_login_id', $this->model->loginId);
		}

		$accountValidator->isPassword('account_signup_password', $this->model->password);

		$this->validator->isNotWhiteSpace('account_signup_password_confirm', $this->model->passwordConfirm);
		if ($this->model->passwordConfirm !== $this->model->password) {
			$this->addError('account_signup_password_confirm', I18n::message('error/password_confirm'));
		}

		$accountValidator->isUserName('account_signup_name', $this->model->name);
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			$this->setSession(SessionKey::ANONYMOUS, new SessionAnonymous(signup2: true));
			return;
		}

		$userId = UserUtility::generateUserId();
		$token = $this->model->token;
		$email = $this->model->email;
		$password = $this->model->password;

		$params = [
			'token' => $token,
			'user_id' => $userId,
			'login_id' => $this->model->loginId,
			'email' => $this->cryptography->encrypt($email),
			'mark_email' => $this->cryptography->toMark($email),
			'user_name' => $this->model->name,
			'password' => Cryptography::hashPassword($password)
		];

		$database = $this->openDatabase();
		$database->transaction(function (IDatabaseContext $context) use ($params) {
			$usersEntityDao = new UsersEntityDao($context);
			$userAuthenticationsEntityDao = new UserAuthenticationsEntityDao($context);
			$signUpWaitEmailsEntityDao = new SignUpWaitEmailsEntityDao($context);

			$usersEntityDao->insertUser(
				$params['user_id'],
				$params['login_id'],
				UserLevel::USER,
				UserState::ENABLED,
				$params['user_name'],
				$params['email'],
				$params['mark_email'],
				Text::EMPTY,
				Text::EMPTY,
				Text::EMPTY
			);

			$userAuthenticationsEntityDao->insertUserAuthentication(
				$params['user_id'],
				$params['password']
			);

			$signUpWaitEmailsEntityDao->deleteToken($params['token']);

			$this->writeAuditLogTargetUser($params['user_id'], AuditLog::USER_CREATE, ['token' => $params['token']], $context);

			return true;
		});

		$subject = I18n::message('subject/sign_up_step2');
		$values = [
			'name' => $params['user_name'],
			'login_id' => $params['login_id'],
		];
		$html = $this->appTemplate->createNodeMailTemplate('mail_signup_step2', $subject, $values);

		$this->mailer->toAddresses = [
			new EmailAddress($email, $params['user_name']),
		];
		$this->mailer->subject = $subject;
		$this->mailer->setMessage(new EmailMessage(null, $html));

		$this->mailer->send();

		$this->removeSession(SessionKey::ANONYMOUS);
		$this->setSession(SessionKey::ACCOUNT, new SessionAccount(
			$userId,
			$params['login_id'],
			$params['user_name'],
			UserLevel::USER,
			UserState::ENABLED
		));
		$this->dbCache->exportUserInformation();
		$this->restartSession();

		$this->addTemporaryMessage('現在ログイン中です');
		$this->addTemporaryMessage('ユーザー登録が完了しました、通知メールを確認してください');
	}

	#endregion
}
