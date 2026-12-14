<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\Logic;

use Closure;
use DateInterval;
use DateTimeImmutable;
use Iterator;
use PeServer\Core\Binary;
use PeServer\Core\Collections\Arr;
use PeServer\Core\Environment;
use PeServer\Core\Http\HttpRequest;
use PeServer\Core\Http\HttpStatus;
use PeServer\Core\I18n;
use PeServer\Core\IO\File;
use PeServer\Core\IO\Path;
use PeServer\Core\IO\Stream;
use PeServer\Core\Log\ILogger;
use PeServer\Core\Mime;
use PeServer\Core\Mvc\Content\CallbackChunkedContent;
use PeServer\Core\Mvc\Content\DataContentBase;
use PeServer\Core\Mvc\Content\DownloadDataContent;
use PeServer\Core\Mvc\Content\StaticDataContent;
use PeServer\Core\Mvc\Logic\IValidationReceiver;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\Core\Mvc\Logic\UploadedFile;
use PeServer\Core\Mvc\Logic\Validator;
use PeServer\Core\Mvc\RequestModel\RequestParsedResult;
use PeServer\Core\Mvc\RequestModel\RequestParser;
use PeServer\Core\Mvc\RequestModel\ResponseWorker;
use PeServer\Core\Mvc\Template\TemplateParameter;
use PeServer\Core\ReflectionUtility;
use PeServer\Core\Serialization\IMapper;
use PeServer\Core\Serialization\Mapper;
use PeServer\Core\Store\CookieOptions;
use PeServer\Core\Store\SessionStore;
use PeServer\Core\Store\Stores;
use PeServer\Core\Text;
use PeServer\Core\Throws\ArgumentException;
use PeServer\Core\Throws\InvalidOperationException;
use PeServer\Core\Throws\KeyNotFoundException;
use PeServer\Core\Utc;
use ReflectionClass;

/**
 * コントローラから呼び出されるロジック基底処理。
 *
 * @phpstan-import-type SameSiteAlias from CookieOptions
 * @template TModel of object
 */
abstract class LogicBase implements IValidationReceiver
{
	#region define

	protected const SESSION_ALL_CLEAR = Text::EMPTY;

	#endregion

	#region variable

	/**
	 * ロジック開始日時。
	 */
	protected readonly DateTimeImmutable $beginTimestamp;

	/**
	 * ロガー。
	 */
	protected readonly ILogger $logger;

	/**
	 * リクエストデータ。
	 */
	protected readonly HttpRequest $request;

	/**
	 * HTTPステータスコード。
	 */
	private HttpStatus $httpResponseStatus;
	/**
	 * 検証エラー。
	 *
	 * @var array<string,string[]>
	 */
	private array $errors = [];
	/**
	 * 応答データ。
	 *
	 * @var array<non-empty-string,mixed>
	 */
	private array $values = [];

	/**
	 * 要素設定がなされている場合に応答データのキーをこの項目に固定。
	 *
	 * @var non-empty-string[]
	 */
	private array $keys = [];

	/**
	 * コントローラ内結果データ。
	 *
	 * @var array<string,mixed>
	 */
	protected array $result = [];

	/**
	 * 検証処理。
	 */
	protected Validator $validator;

	/**
	 * @var class-string<TModel>|null
	 */
	protected ?string $modelClassName = null;

	/** @var LogicCallMode[] */
	protected array $validateCallModes = [];

	/** @var RequestParsedResult<TModel>|null */
	private ?RequestParsedResult $requestParsedResult = null;

	//phpcs:disable PSR2.Classes.PropertyDeclaration.Multiple, PSR2.Classes.PropertyDeclaration.ScopeMissing, Generic.WhiteSpace.ScopeIndent.IncorrectExact -- プロパティフックの誤検出
	/** @var TModel */
	protected object $model {
		get {
			if ($this->requestParsedResult === null) {
				throw new InvalidOperationException('Request model has not been parsed.');
			}
			return $this->requestParsedResult->model;
		}
	}

	/** @var ResponseWorker<TModel>|null */
	private ResponseWorker|null $cachedResponseWorker = null;
	/** @var ResponseWorker<TModel> */
	protected ResponseWorker $responseWorker {
		get {
			if ($this->cachedResponseWorker === null) {
				$this->cachedResponseWorker = new ResponseWorker($this->model);
			}
			return $this->cachedResponseWorker;
		}
	}
	//phpcs:enable PSR2.Classes.PropertyDeclaration.Multiple, PSR2.Classes.PropertyDeclaration.ScopeMissing, Generic.WhiteSpace.ScopeIndent.IncorrectExact

	/**
	 * 応答データ。
	 */
	private DataContentBase|null $content = null;

	/**
	 */
	protected readonly Stores $stores;

	protected readonly Environment $environment;

	/**
	 * 応答ヘッダ。
	 *
	 * @var array<non-empty-string,string[]>
	 */
	private array $responseHeaders = [];

	#endregion

	/**
	 * 生成。
	 *
	 * @param LogicParameter $parameter ロジック用パラメータ。
	 */
	protected function __construct(LogicParameter $parameter)
	{
		$this->beginTimestamp = Utc::create();
		$this->httpResponseStatus = HttpStatus::OK;
		$this->request = $parameter->request;
		$this->stores = $parameter->stores;
		$this->environment = $parameter->environment;
		$this->logger = $parameter->logger;

		$this->validator = new Validator($this);
	}

	#region function

	/**
	 * 要求データの取得。
	 *
	 * @param string $key 要求キー。
	 * @param string $fallbackValue 要求キーに存在しない場合の戻り値。
	 * @param bool $trim 取得データをトリムするか。
	 * @return string 要求データ。
	 */
	protected function getRequest(string $key, string $fallbackValue = Text::EMPTY, bool $trim = true): string
	{
		if (!$this->request->exists($key)->exists) {
			return $fallbackValue;
		}

		$value = $this->request->getValue($key);

		if ($trim) {
			return Text::trim($value);
		}

		return $value;
	}

	protected function getFile(string $key): UploadedFile
	{
		if (!$this->request->exists($key, true)->exists) {
			throw new KeyNotFoundException('$key: ' . $key);
		}

		$file = $this->request->getFile($key);
		return $file;
	}

	/**
	 * 要求本文の生データを取得。
	 *
	 * @return Binary
	 */
	protected function getRequestContent(): Binary
	{
		return $this->request->specialStore->getRequestContent();
	}

	/**
	 * 要求本文から JSON を取得。
	 *
	 * @return array<mixed>
	 */
	protected function getRequestJson(): array
	{
		return $this->request->specialStore->getRequestJson();
	}

	/**
	 * HTTP応答ステータスコードの設定。
	 *
	 * @param HttpStatus $httpStatus HTTPステータスコード。
	 * @return void
	 */
	protected function setHttpStatus(HttpStatus $httpStatus): void
	{
		$this->httpResponseStatus = $httpStatus;
	}

	/**
	 * HTTP応答ステータスコードの取得。
	 *
	 * @return HttpStatus
	 */
	public function getHttpStatus(): HttpStatus
	{
		return $this->httpResponseStatus;
	}

	/**
	 * Cookie を取得。
	 *
	 * @param string $key キー。
	 * @param string $fallbackValue 取得失敗時の値。
	 * @return string
	 */
	protected function getCookie(string $key, string $fallbackValue = Text::EMPTY): string
	{
		return $this->stores->cookie->getOr($key, $fallbackValue);
	}

	/**
	 * Cookie を設定。
	 *
	 * @param string $key キー。
	 * @param string $value 設定値。
	 * @param CookieOptions|array{path:?non-empty-string,span:?DateInterval,secure:?bool,httpOnly:?bool,sameSite:?SameSiteAlias}|null $options オプション。
	 * @return void
	 */
	protected function setCookie(string $key, string $value, CookieOptions|array|null $options = null): void
	{
		/** @var CookieOptions|null */
		$cookieOptions = null;

		if ($options !== null) {
			if ($options instanceof CookieOptions) {
				$cookieOptions = $options;
			} else {
				$path = $options['path'] ?? $this->stores->cookie->options->path;
				$span = $options['span'] ?? $this->stores->cookie->options->span;
				$secure = $options['secure'] ?? $this->stores->cookie->options->secure;
				$httpOnly = $options['httpOnly'] ?? $this->stores->cookie->options->httpOnly;
				$sameSite = $options['sameSite'] ?? $this->stores->cookie->options->sameSite;

				$cookieOptions = new CookieOptions(
					$path,
					$span,
					$secure,
					$httpOnly,
					$sameSite
				);
			}
		}

		$this->stores->cookie->set($key, $value, $cookieOptions);
	}

	/**
	 * Cookie を削除。
	 *
	 * @param string $key キー。
	 * @return void
	 */
	protected function removeCookie(string $key): void
	{
		$this->stores->cookie->remove($key);
	}

	protected function peekTemporary(string $key, mixed $fallbackValue = null): mixed
	{
		$value = $this->stores->temporary->peek($key);
		if ($value === null) {
			return $fallbackValue;
		}

		return $value;
	}

	protected function popTemporary(string $key, mixed $fallbackValue = null): mixed
	{
		$value = $this->stores->temporary->pop($key);
		if ($value === null) {
			return $fallbackValue;
		}

		return $value;
	}

	protected function pushTemporary(string $key, mixed $value): void
	{
		$this->stores->temporary->push($key, $value);
	}
	protected function removeTemporary(string $key): void
	{
		$this->stores->temporary->remove($key);
	}

	protected function existsSession(string $key): bool
	{
		return $this->stores->session->tryGet($key, $unused);
	}

	protected function getSession(string $key, mixed $fallbackValue = null): mixed
	{
		return $this->stores->session->getOr($key, $fallbackValue);
	}

	protected function requireSession(string $key): mixed
	{
		if ($this->stores->session->tryGet($key, $result)) {
			return $result;
		}

		throw new KeyNotFoundException($key);
	}


	protected function setSession(string $key, mixed $value): void
	{
		$this->stores->session->set($key, $value);
	}
	protected function removeSession(string $key): void
	{
		$this->stores->session->remove($key);
	}
	protected function cancelSession(): void
	{
		$this->stores->session->setApplyState(SessionStore::APPLY_CANCEL);
	}
	protected function restartSession(): void
	{
		$this->stores->session->setApplyState(SessionStore::APPLY_RESTART);
	}
	protected function shutdownSession(): void
	{
		$this->stores->session->setApplyState(SessionStore::APPLY_SHUTDOWN);
	}

	/**
	 * 応答HTTPヘッダ追加。
	 *
	 * @param non-empty-string $name
	 * @param string $value
	 * @return void
	 */
	public function addResponseHeader(string $name, string $value): void
	{
		if (isset($this->responseHeaders[$name])) {
			$this->responseHeaders[$name][] = $value;
		} else {
			$this->responseHeaders[$name] = [$value];
		}
	}

	/**
	 * パラメータキーの設定。
	 *
	 * TODO: これほんといらんかった系処理。消したい。
	 *
	 * @param non-empty-string[] $keys
	 * @param bool $overwrite キー項目を要求データで上書きするか
	 * @param bool $initialize キー情報を初期化するか
	 * @return void
	 */
	protected function registerParameterKeys(array $keys, bool $overwrite, bool $initialize = true): void
	{
		if ($initialize) {
			$this->keys = $keys;
		} else {
			$this->keys += $keys;
		}

		foreach ($this->keys as $key) {
			if ($overwrite) {
				$value = $this->getRequest($key, Text::EMPTY);
				$this->values[$key] = $value;
			} else {
				$this->values[$key] = Text::EMPTY;
			}
		}
	}

	/**
	 * 応答データとして設定。
	 *
	 * @param non-empty-string $key
	 * @param mixed $value
	 * @return void
	 * @throws ArgumentException 入力データとして未登録の場合に投げられる。
	 */
	protected function setValue(string $key, $value): void
	{
		if (Arr::getCount($this->keys)) {
			if (array_search($key, $this->keys) === false) {
				throw new ArgumentException("未登録 key -> $key");
			}
		}

		$this->values[$key] = $value;
	}

	protected function applyModel(): void
	{
		$this->responseWorker->setValues(function (string $key, mixed $value): void {
			$this->values[$key] = $value;
		});
	}

	/**
	 * 検証エラーが存在するか。
	 *
	 * @return boolean
	 */
	protected function hasError(): bool
	{
		return 0 < count($this->errors);
	}

	protected function clearErrors(): void
	{
		$this->errors = [];
	}

	protected function removeError(string $key): void
	{
		if (isset($this->errors[$key])) {
			unset($this->errors[$key]);
		}
	}

	protected function addCommonError(string $message): void
	{
		$this->addError(Validator::COMMON, $message);
	}

	protected function addError(string $key, string $message): void
	{
		if (isset($this->errors[$key])) {
			if (array_search($message, $this->errors[$key]) === false) {
				$this->errors[$key][] = $message;
			}
		} else {
			$this->errors[$key] = [$message];
		}
	}

	/**
	 * キーに対する一括検証処理。
	 *
	 * @param string $key
	 * @param callable(string,string):void $callback
	 * @param array{default?:string,trim?:bool}|null $options オプション
	 *   * default: 取得失敗時の値。
	 *   * trim: 値をトリムするか。
	 * @return void
	 */
	protected function validation(string $key, callable $callback, ?array $options = null): void
	{
		/** @var string */
		$default = $options['default'] ?? Text::EMPTY;
		/** @var bool */
		$trim = $options['trim'] ?? true;

		$value = $this->getRequest($key, $default, $trim);
		$callback($key, $value);
	}

	/**
	 * 検証ロジック実装。
	 *
	 * @param LogicCallMode $callMode 呼び出し。
	 * @return void
	 */
	protected function validateImpl(LogicCallMode $callMode): void
	{
		//NOP
	}

	/**
	 * 実行ロジック実装。
	 *
	 * @param LogicCallMode $callMode 呼び出し。
	 * @return void
	 */
	abstract protected function executeImpl(LogicCallMode $callMode): void;

	protected function startup(LogicCallMode $callMode): void
	{
		//NOP
	}

	protected function cleanup(LogicCallMode $callMode): void
	{
		//NOP
	}

	/**
	 * 検証ロジック実装。
	 *
	 * @param LogicCallMode $callMode 呼び出し。
	 * @return void
	 */
	private function validate(LogicCallMode $callMode): void
	{
		$this->validateImpl($callMode);
	}

	/**
	 * 実行ロジック。
	 *
	 * @param LogicCallMode $callMode 呼び出し。
	 * @return void
	 */
	private function execute(LogicCallMode $callMode): void
	{
		$this->executeImpl($callMode);
	}

	/**
	 * ロジック処理。
	 *
	 * @param LogicCallMode $callMode 呼び出し。
	 * @return boolean
	 */
	public function run(LogicCallMode $callMode): bool
	{
		try {
			if (!Arr::isNullOrEmpty($this->validateCallModes)) {
				if ($this->modelClassName === null) {
					throw new InvalidOperationException("modelClassName");
				}

				$requestParser = new RequestParser($this->request);
				$this->requestParsedResult = $requestParser->parse($this->modelClassName);
			}

			$this->startup($callMode);

			$parsedResult = $this->requestParsedResult;
			if ($parsedResult !== null && Arr::containsValue($this->validateCallModes, $callMode)) {
				foreach ($parsedResult->items as $key => $items) {
					foreach ($items as $item) {
						$this->addError($key, $item->message);
					}
				}
				if (!$parsedResult->isValid()) {
					return false;
				}
			}

			$this->validate($callMode);
			if ($this->hasError()) {
				return false;
			}

			$this->execute($callMode);

			if ($this->hasError()) {
				return false;
			}

			return true;
		} finally {
			$this->cleanup($callMode);
		}
	}

	/**
	 * 応答ヘッダの取得。
	 *
	 * @return array<non-empty-string,string[]>
	 */
	public function getResponseHeaders(): array
	{
		return $this->responseHeaders;
	}

	/**
	 * View表示用データの取得。
	 *
	 * @return TemplateParameter<TModel|null>
	 */
	public function getViewData(): TemplateParameter
	{
		if ($this->requestParsedResult !== null) {
			$this->applyModel();
		}

		$model = null;
		if ($this->requestParsedResult !== null) {
			$model = $this->requestParsedResult->model;
		}

		return new TemplateParameter(
			$this->httpResponseStatus,
			$this->values,
			$this->errors,
			$model,
		);
	}


	final protected function setTextContent(string $data): void
	{
		$this->setContent(Mime::TEXT, $data);
	}

	/**
	 * JSON応答データ設定。
	 *
	 * @param array<mixed> $data
	 * @return void
	 */
	final protected function setJsonContent(array $data): void
	{
		$this->setContent(Mime::JSON, $data);
	}

	/**
	 * 応答データ設定。
	 *
	 * @param non-empty-string $mime
	 * @phpstan-param non-empty-string|\PeServer\Core\Mime::* $mime
	 * @param string|array<mixed>|Binary $data
	 * @return void
	 */
	protected function setContent(string $mime, string|array|Binary $data): void
	{
		$this->content = new StaticDataContent(HttpStatus::OK, $mime, $data);
	}

	/**
	 * ファイルを応答として設定。
	 *
	 * @param string|null $mime
	 * @phpstan-param Mime::*|null $mime
	 * @param string $path
	 */
	protected function setFileContent(?string $mime, string $path): void
	{
		if (Text::isNullOrWhiteSpace($mime)) {
			$mime = Mime::fromFileName($path);
		}

		$content = File::readContent($path);
		$fileName = Path::getFileName($path);
		if (Text::isNullOrWhiteSpace($fileName)) {
			throw new InvalidOperationException();
		}

		$this->content = new DownloadDataContent($mime, $fileName, $content->raw);
	}

	/**
	 * ダウンロードデータ応答。
	 *
	 * @param non-empty-string $mime
	 * @phpstan-param non-empty-string|\PeServer\Core\Mime::* $mime
	 * @param non-empty-string $fileName
	 * @param Binary|Stream $data
	 * @return void
	 */
	final protected function setDownloadContent(string $mime, string $fileName, Binary|Stream $data): void
	{
		$this->content = new DownloadDataContent($mime, $fileName, $data);
	}

	/**
	 * ストリーミングデータ応答。
	 *
	 * @param Closure(): Iterator<Binary> $callback
	 * @param non-empty-string $mime
	 * @phpstan-param non-empty-string|\PeServer\Core\Mime::* $mime
	 * @return void
	 */
	final protected function setStreamingContent(Closure $callback, string $mime = Mime::STREAM): void
	{
		$this->content = new CallbackChunkedContent($callback, $mime);
	}

	/**
	 * 応答データ取得。
	 *
	 * @return DataContentBase
	 * @throws InvalidOperationException 応答データ未設定
	 */
	public function getContent(): DataContentBase
	{
		if ($this->content instanceof DataContentBase) {
			return $this->content;
		}

		throw new InvalidOperationException();
	}

	/**
	 * ロジック結果に指定キー項目が存在するか。
	 *
	 * @template TValue
	 * @param string $key
	 * @param mixed $result
	 * @phpstan-param TValue $result
	 * @return boolean
	 */
	public function tryGetResult(string $key, &$result): bool
	{
		return Arr::tryGet($this->result, $key, $result);
	}

	/**
	 * ロジック結果の指定キー項目が指定値に一致するか。
	 *
	 * @template TValue
	 * @param string $key
	 * @param mixed $value
	 * @phpstan-param TValue $value
	 * @return boolean
	 */
	public function equalsResult(string $key, $value): bool
	{
		if ($this->tryGetResult($key, $result)) {
			return $result === $value;
		}

		return false;
	}

	#endregion

	#region IValidationReceiver

	public function receiveErrorMessage(string $key, string $message): void
	{
		$this->addError($key, $message);
	}

	public function receiveErrorKind(string $key, int $kind, array $parameters): void
	{
		$map = [
			Validator::KIND_EMPTY => I18n::ERROR_EMPTY,
			Validator::KIND_WHITE_SPACE => I18n::ERROR_WHITE_SPACE,
			Validator::KIND_LENGTH => I18n::ERROR_LENGTH,
			Validator::KIND_RANGE => I18n::ERROR_RANGE,
			Validator::KIND_MATCH => I18n::ERROR_MATCH,
			Validator::KIND_EMAIL => I18n::ERROR_EMAIL,
			Validator::KIND_WEBSITE => I18n::ERROR_WEBSITE,
		];

		$this->receiveErrorMessage($key, I18n::message($map[$kind], $parameters));
	}

	#endregion
}
