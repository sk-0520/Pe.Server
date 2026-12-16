<?php

declare(strict_types=1);

namespace PeServerUT\Core\Mvc\Logic;

use PeServer\Core\Environment;
use PeServer\Core\Http\HttpHeader;
use PeServer\Core\Http\HttpMethod;
use PeServer\Core\Http\HttpRequest;
use PeServer\Core\Log\ILogger;
use PeServer\Core\Log\ILogProvider;
use PeServer\Core\Mvc\Logic\LogicBase;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicFactory;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\Core\Mvc\DataModel\ModelMapping;
use PeServer\Core\Mvc\DataModel\RequestParser;
use PeServer\Core\Mvc\DataModel\Validation\Max;
use PeServer\Core\Mvc\DataModel\Validation\Min;
use PeServer\Core\Mvc\DataModel\Validation\Required;
use PeServer\Core\Store\SpecialStore;
use PeServer\Core\Store\Stores;
use PeServer\Core\Throws\InvalidOperationException;
use PeServerTest\TestClass;
use ReflectionProperty;
use RuntimeException;

class LogicBaseTest extends TestClass
{
	private function createParameter(array $values = []): LogicParameter
	{
		$request = new HttpRequest(new SpecialStore(), HttpMethod::Get, new HttpHeader(), $values);
		return new LogicParameter(
			$request,
			$this->createStub(Stores::class),
			$this->createStub(Environment::class),
			$this->createStub(ILogger::class),
		);
	}

	public function test_validation_items_are_forwarded_as_messages(): void
	{
		$parameter = $this->createParameter(['count' => '5']);
		$logic = new LocalPlainLogic($parameter, LocalMultipleValidationModel::class, [LogicCallMode::Submit]);
		$result = (new RequestParser($parameter->request))->parse(LocalMultipleValidationModel::class);
		$messages = array_map(fn($item) => $item->message, $result->items['count']);

		$this->assertCount(2, $messages);
		$this->assertFalse($logic->run(LogicCallMode::Submit));
		$this->assertSame(['count' => $messages], $logic->getViewData()->errors);
		$this->assertSame(['startup', 'cleanup'], $logic->events);
	}

	public function test_run_maps_model_before_execution(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(['name' => 'value']), LocalRequestModel::class, [LogicCallMode::Submit]);

		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$this->assertContains('execute', $logic->events);
		$this->assertSame('value', $logic->model()->name);
		$this->assertSame('value', $logic->startupName);
		$this->assertSame($logic->model(), $logic->getViewData()->model);
	}

	public function test_initialize_maps_model_without_forwarding_validation_errors(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(['title' => 'initial']), LocalRequestModel::class, [LogicCallMode::Submit]);

		$this->assertTrue($logic->run(LogicCallMode::Initialize));
		$this->assertContains('execute', $logic->events);
		$this->assertSame('initial', $logic->model()->title);
	}

	public function test_run_stops_on_validation_error(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(), LocalRequestModel::class, [LogicCallMode::Submit]);

		$this->assertFalse($logic->run(LogicCallMode::Submit));
		$this->assertNotContains('execute', $logic->events);
		$this->assertArrayHasKey('name', $logic->getViewData()->errors);
	}

	public function test_plain_logic_without_model_keeps_lifecycle_and_view_values(): void
	{
		$logic = new LocalPlainLogic($this->createParameter());
		$logic->setViewName('view value');

		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$this->assertSame(['startup', 'validate', 'execute', 'cleanup'], $logic->events);
		$this->assertSame(['name' => 'view value'], $logic->getViewData()->values);
		$this->assertSame([], $logic->getViewData()->errors);
	}

	public function test_default_model_class_is_unconfigured(): void
	{
		$logic = new LocalUnconfiguredLogic($this->createParameter());

		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$this->assertTrue($logic->executed);
		$this->expectException(InvalidOperationException::class);
		$logic->model();
	}

	public function test_model_is_available_in_startup_without_calling_parent(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(['name' => 'request value']), LocalRequestModel::class, [LogicCallMode::Submit]);
		$logic->setViewName('view value');

		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$this->assertSame(['startup', 'validate', 'execute', 'cleanup'], $logic->events);
		$this->assertSame('request value', $logic->startupName);
		$this->assertSame('request value', $logic->model()->name);
		$this->assertSame(['name' => 'request value'], $logic->getViewData()->values);
	}

	public function test_registered_keys_do_not_restrict_model_view_values(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(['count' => '42']), LocalCountModel::class, [LogicCallMode::Submit]);
		$logic->registerViewCount = true;

		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$this->assertSame(['count' => 42], $logic->getViewData()->values);
	}

	public function test_ignored_model_values_are_not_exposed_in_view_values(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(), LocalIgnoredViewModel::class, [LogicCallMode::Submit]);
		$this->assertTrue($logic->run(LogicCallMode::Initialize));

		$parameter = $logic->getViewData();
		$this->assertSame(['input' => 'visible'], $parameter->values);
		$this->assertSame('internal', $parameter->model->internal);
	}

	public function test_configured_validation_stops_before_validation_and_execution(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(), LocalRequestModel::class, [LogicCallMode::Submit]);

		$this->assertFalse($logic->run(LogicCallMode::Submit));
		$this->assertSame(['startup', 'cleanup'], $logic->events);
		$this->assertArrayHasKey('name', $logic->getViewData()->errors);
	}

	public function test_initialize_parses_incomplete_model_without_forwarding_errors(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(['title' => 'initial']), LocalRequestModel::class, [LogicCallMode::Submit]);

		$this->assertTrue($logic->run(LogicCallMode::Initialize));
		$this->assertSame(['startup', 'validate', 'execute', 'cleanup'], $logic->events);
		$model = $logic->model();
		$this->assertSame('initial', $model->title);
		$this->assertFalse((new ReflectionProperty(LocalRequestModel::class, 'name'))->isInitialized($model));
		$this->assertSame([], $logic->getViewData()->errors);
	}

	public function test_default_validation_modes_do_not_parse_model(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(), LocalCountModel::class);

		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$this->assertSame(['startup', 'validate', 'execute', 'cleanup'], $logic->events);
		$this->assertSame([], $logic->getViewData()->errors);
		$this->expectException(InvalidOperationException::class);
		$logic->model();
	}

	public function test_initialize_can_enable_validation(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(), LocalRequestModel::class, [LogicCallMode::Initialize]);

		$this->assertFalse($logic->run(LogicCallMode::Initialize));
		$this->assertSame(['startup', 'cleanup'], $logic->events);
		$this->assertArrayHasKey('name', $logic->getViewData()->errors);
	}

	public function test_type_conversion_error_prevents_validation_and_execution(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(['count' => 'invalid']), LocalCountModel::class, [LogicCallMode::Submit]);
		$logic->registerViewCount = true;

		$this->assertFalse($logic->run(LogicCallMode::Submit));
		$this->assertArrayHasKey('count', $logic->getViewData()->errors);
		$this->assertSame(['count' => 'invalid'], $logic->getViewData()->values);
		$this->assertSame(['startup', 'cleanup'], $logic->events);
		$this->assertFalse((new ReflectionProperty(LocalCountModel::class, 'count'))->isInitialized($logic->model()));
	}

	public function test_model_returns_converted_typed_value(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(['count' => '42']), LocalCountModel::class, [LogicCallMode::Submit]);

		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$this->assertSame(42, $logic->model()->count);
	}

	public function test_legacy_validation_and_execution_errors_keep_lifecycle(): void
	{
		$validation = new LocalPlainLogic($this->createParameter());
		$validation->errorInValidation = true;
		$this->assertFalse($validation->run(LogicCallMode::Submit));
		$this->assertSame(['startup', 'validate', 'cleanup'], $validation->events);
		$this->assertSame(['test' => ['validation error']], $validation->getViewData()->errors);

		$execution = new LocalPlainLogic($this->createParameter());
		$execution->errorInExecution = true;
		$this->assertFalse($execution->run(LogicCallMode::Submit));
		$this->assertSame(['startup', 'validate', 'execute', 'cleanup'], $execution->events);
		$this->assertSame(['test' => ['execution error']], $execution->getViewData()->errors);
	}

	public function test_model_requires_run_and_configured_model(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(), LocalRequestModel::class);
		try {
			$logic->model();
			$this->fail('実行前のモデル取得は失敗する必要があります。');
		} catch (InvalidOperationException) {
			//NOP
		}

		$withoutModel = new LocalPlainLogic($this->createParameter());
		$this->assertTrue($withoutModel->run(LogicCallMode::Submit));
		$this->expectException(InvalidOperationException::class);
		$withoutModel->model();
	}

	public function test_validation_modes_require_model_class(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(), null, [LogicCallMode::Submit]);
		try {
			$logic->run(LogicCallMode::Submit);
			$this->fail('モデルクラスが未設定の場合は失敗する必要があります。');
		} catch (InvalidOperationException $exception) {
			$this->assertSame('modelClassName', $exception->getMessage());
		}
		$this->assertSame(['cleanup'], $logic->events);
	}

	public function test_cleanup_runs_when_startup_throws(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(['name' => 'value']), LocalRequestModel::class, [LogicCallMode::Submit]);
		$logic->throwInStartup = true;
		try {
			$logic->run(LogicCallMode::Submit);
			$this->fail('例外が伝播する必要があります。');
		} catch (RuntimeException $exception) {
			$this->assertSame('startup failure', $exception->getMessage());
		}
		$this->assertSame(['startup', 'cleanup'], $logic->events);
	}

	public function test_cleanup_runs_when_model_parsing_throws(): void
	{
		$logic = new LocalPlainLogic($this->createParameter(), LocalThrowingModel::class, [LogicCallMode::Submit]);
		try {
			$logic->run(LogicCallMode::Submit);
			$this->fail('例外が伝播する必要があります。');
		} catch (RuntimeException $exception) {
			$this->assertSame('model failure', $exception->getMessage());
		}
		$this->assertSame(['cleanup'], $logic->events);
	}

	public function test_logic_factory_supplies_parameter_to_model_logic(): void
	{
		$parameter = $this->createParameter(['name' => 'factory']);
		$container = $this->container();
		$container->registerValue($parameter->request, HttpRequest::class);
		$container->registerValue($parameter->stores, Stores::class);
		$container->registerValue($parameter->environment, Environment::class);
		$container->registerValue($this->createStub(ILogProvider::class), ILogProvider::class);

		/** @var LocalPlainLogic */
		$logic = (new LogicFactory($container))->createLogic(LocalFactoryModelLogic::class);
		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$this->assertSame('factory', $logic->model()->name);
	}
}

class LocalIgnoredViewModel
{
	public string $input = 'visible';
	#[ModelMapping(ignore: true)]
	public string $internal = 'internal';
}

class LocalRequestModel
{
	#[Required]
	public string $name;

	public string $title;
}

/**
 * @template TModel of object
 * @extends LogicBase<TModel>
 */
class LocalPlainLogic extends LogicBase
{
	/** @var string[] */
	public array $events = [];
	public ?string $startupName = null;
	public bool $throwInStartup = false;
	public bool $errorInValidation = false;
	public bool $errorInExecution = false;
	public bool $registerViewCount = false;

	/**
	 * @param class-string<TModel>|null $modelClass
	 * @param LogicCallMode[]|null $modes
	 */
	public function __construct(LogicParameter $parameter, ?string $modelClass = null, ?array $modes = null)
	{
		parent::__construct($parameter);
		$this->modelClassName = $modelClass;
		if ($modes !== null) {
			$this->validateCallModes = $modes;
		}
	}

	/**
	 * @return TModel
	 */
	public function model(): object
	{
		return $this->model;
	}

	public function setViewName(string $value): void
	{
		$this->setValue('name', $value);
	}

	protected function startup(LogicCallMode $callMode): void
	{
		$this->events[] = 'startup';
		if ($this->registerViewCount) {
			$this->registerParameterKeys(['count'], true);
		}
		if ($this->modelClassName === LocalRequestModel::class && $this->validateCallModes !== []) {
			$model = $this->model;
			$this->startupName = isset($model->name) ? $model->name : null;
		}
		if ($this->throwInStartup) {
			throw new RuntimeException('startup failure');
		}
	}

	protected function validateImpl(LogicCallMode $callMode): void
	{
		$this->events[] = 'validate';
		if ($this->errorInValidation) {
			$this->addError('test', 'validation error');
		}
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		$this->events[] = 'execute';
		if ($this->errorInExecution) {
			$this->addError('test', 'execution error');
		}
	}

	protected function cleanup(LogicCallMode $callMode): void
	{
		$this->events[] = 'cleanup';
	}
}

/** @extends LocalPlainLogic<LocalRequestModel> */
class LocalFactoryModelLogic extends LocalPlainLogic
{
	public function __construct(LogicParameter $parameter)
	{
		parent::__construct($parameter, LocalRequestModel::class, [LogicCallMode::Submit]);
	}
}

class LocalMultipleValidationModel
{
	#[Min(10)]
	#[Max(0)]
	public int $count;
}

/** @extends LogicBase<LocalRequestModel> */
class LocalUnconfiguredLogic extends LogicBase
{
	public bool $executed = false;

	public function __construct(LogicParameter $parameter)
	{
		parent::__construct($parameter);
	}

	public function model(): object
	{
		return $this->model;
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		$this->executed = true;
	}
}

class LocalCountModel
{
	public int $count;
}

class LocalThrowingModel
{
	public function __construct()
	{
		throw new RuntimeException('model failure');
	}
}
