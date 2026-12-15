<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\App\Models\AppConfiguration;
use PeServer\App\Models\AppCryptography;
use PeServer\App\Models\AppMailer;
use PeServer\App\Models\AppTemplate;
use PeServer\App\Models\Dao\Entities\SignUpWaitEmailsEntityDao;
use PeServer\App\Models\AppEmailInformation;
use PeServer\App\Models\AppUrl;
use PeServer\App\Models\Data\EmailInformation;
use PeServer\App\Models\Data\SessionAnonymous;
use PeServer\App\Models\Domain\AccountValidator;
use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\App\Models\Domain\Page\SessionAnonymousTrait;
use PeServer\App\Models\Domain\UserUtility;
use PeServer\App\Models\SessionKey;
use PeServer\Core\Code;
use PeServer\Core\Collections\Arr;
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
use PeServer\Core\Web\UrlPath;

/**
 * @extends PageLogicBase<AccountSignupStep1Model>
 */
class AccountSignupStep1Logic extends PageLogicBase
{
	use SessionAnonymousTrait;

	private const TEMP_TOKEN = 'sign_up_token';
	private bool $modelReady = false;

	public function __construct(LogicParameter $parameter, private AppConfiguration $config, private AppCryptography $cryptography, private Mailer $mailer, private AppTemplate $appTemplate, private AppEmailInformation $appEmailInformation, private AppUrl $appUrl)
	{
		parent::__construct($parameter);
	}

	#region PageLogicBase

	protected ?string $modelClassName = AccountSignupStep1Model::class;
	protected array $validateCallModes = [LogicCallMode::Submit];

	protected function startup(LogicCallMode $callMode): void
	{
		$this->modelReady = true;
		$this->model->emailInformation = $this->appEmailInformation;
		if ($callMode !== LogicCallMode::Initialize) {
			$this->throwHttpStatusIfNotSignup1(HttpStatus::NotFound);
		}
	}

	/** @return TemplateParameter<AccountSignupStep1Model> */
	public function getViewData(): TemplateParameter
	{
		$parameter = parent::getViewData();
		if (!$parameter->model instanceof AccountSignupStep1Model) {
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
		$accountValidator->isEmail('account_signup_email', $this->model->email);

		$temp = $this->popTemporary(self::TEMP_TOKEN);
		$tempValue = $temp['value'] ?? null;
		$tempToken = $temp['token'] ?? null;

		$inputValue = $this->model->inputValue;
		$inputToken = $this->model->token;

		if (
			!is_string($tempValue) || $tempValue === ''
			|| !is_string($tempToken) || $tempToken === ''
			|| $tempValue !== $inputValue || $tempToken !== $inputToken
		) {
			$this->addError('account_signup_value', I18n::message('error/sign_up_token'));
		}
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			$this->setSession(SessionKey::ANONYMOUS, new SessionAnonymous(signup1: true));
			return;
		}

		$email = $this->model->email;
		$token = UserUtility::generateSignupToken();

		$params = [
			'token' => $token,
			'raw_email' => $email,
			'email' => $this->cryptography->encrypt($email),
			'mark_email' => $this->cryptography->toMark($email),
		];

		$this->logger->info('ユーザー登録処理開始: {0}', $params['token']);

		$database = $this->openDatabase();
		$database->transaction(function (IDatabaseContext $context) use ($params) {
			$signUpWaitEmailsEntityDao = new SignUpWaitEmailsEntityDao($context);

			$likeItems = $signUpWaitEmailsEntityDao->selectLikeEmails($params['mark_email']);
			foreach ($likeItems->rows as $likeItem) {
				$rawLikeEmail = $this->cryptography->decrypt($likeItem['email']);
				if ($rawLikeEmail === $params['raw_email']) {
					$this->logger->info('重複メールアドレスを破棄: {0}', $likeItem['token']);
					$signUpWaitEmailsEntityDao->deleteToken($likeItem['token']);
				}
			}

			$signUpWaitEmailsEntityDao->insertEmail(
				$params['token'],
				$params['email'],
				$params['mark_email'],
				$this->stores->special->getServer('REMOTE_ADDR'),
				$this->stores->special->getServer('HTTP_USER_AGENT')
			);

			return true;
		});


		$url = $this->appUrl->addPublicUrl(new UrlPath("account/signup/$token"));

		$subject = I18n::message('subject/sign_up_step1');
		$values = [
			'url' => $url->toString(),
		];
		$html = $this->appTemplate->createNodeMailTemplate('mail_signup_step1', $subject, $values);

		$this->mailer->toAddresses = [
			new EmailAddress($email),
		];
		$this->mailer->subject = $subject;
		$this->mailer->setMessage(new EmailMessage(null, $html));

		$this->mailer->send();
	}

	protected function cleanup(LogicCallMode $callMode): void
	{
		if (!$this->modelReady) {
			return;
		}
		if ($callMode === LogicCallMode::Submit && Arr::containsKey($this->result, 'token')) {
			$this->removeTemporary(self::TEMP_TOKEN);
			return;
		}

		$tempToken = Cryptography::generateRandomBinary(10)->toHex();
		$tempValue = sprintf('%04d', Cryptography::generateRandomInteger(0, 9999));
		$this->pushTemporary(self::TEMP_TOKEN, [
			'token' => $tempToken,
			'value' => $tempValue,
		]);
		$this->model->token = $tempToken;
		$this->model->inputValue = Text::EMPTY;
		$this->model->challenge = $tempValue;
	}

	#endregion
}
