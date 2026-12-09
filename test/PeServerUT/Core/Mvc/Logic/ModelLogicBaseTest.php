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
use PeServer\Core\Mvc\Logic\ModelLogicBase;
use PeServer\Core\Mvc\RequestModel\RequestParsedResult;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;
use PeServer\Core\Mvc\RequestModel\Validation\Required;
use PeServer\Core\Store\SpecialStore;
use PeServer\Core\Store\Stores;
use PeServerTest\TestClass;
use ReflectionProperty;
use stdClass;

class ModelLogicBaseTest extends TestClass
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
		$logic = new LocalModelLogic($this->createParameter(), stdClass::class);
		$result = new RequestParsedResult(new stdClass(), [
			'name' => [new RequestValidationItem('required'), new RequestValidationItem('too short')],
		]);

		$logic->validateResult($result);

		$errors = new ReflectionProperty(LogicBase::class, 'errors');
		$this->assertSame(['name' => ['required', 'too short']], $errors->getValue($logic));
	}

	public function test_run_maps_model_before_execution(): void
	{
		$logic = new LocalModelLogic($this->createParameter(['name' => 'value']), LocalRequestModel::class);

		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$this->assertTrue($logic->executed);
		$this->assertSame('value', $logic->model->name);
	}

	public function test_initialize_maps_model_without_forwarding_validation_errors(): void
	{
		$logic = new LocalModelLogic($this->createParameter(['title' => 'initial']), LocalRequestModel::class);

		$this->assertTrue($logic->run(LogicCallMode::Initialize));
		$this->assertTrue($logic->executed);
		$this->assertSame('initial', $logic->model->title);
	}

	public function test_run_stops_on_validation_error(): void
	{
		$logic = new LocalModelLogic($this->createParameter(), LocalRequestModel::class);

		$this->assertFalse($logic->run(LogicCallMode::Submit));
		$this->assertFalse($logic->executed);
		$errors = new ReflectionProperty(LogicBase::class, 'errors');
		$this->assertArrayHasKey('name', $errors->getValue($logic));
	}

	public function test_logic_factory_supplies_parameter_to_model_logic(): void
	{
		$parameter = $this->createParameter(['name' => 'factory']);
		$container = $this->container();
		$container->registerValue($parameter->request, HttpRequest::class);
		$container->registerValue($parameter->stores, Stores::class);
		$container->registerValue($parameter->environment, Environment::class);
		$container->registerValue($this->createStub(ILogProvider::class), ILogProvider::class);

		$logic = (new LogicFactory($container))->createLogic(LocalFactoryModelLogic::class);
		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$this->assertSame('factory', $logic->model->name);
	}
}

/**
 * @extends ModelLogicBase<stdClass|LocalRequestModel>
 */
class LocalModelLogic extends ModelLogicBase
{
	public bool $executed = false;

	/**
	 * @param RequestParsedResult<stdClass> $result
	 */
	public function validateResult(RequestParsedResult $result): void
	{
		$this->parsedResult = $result;
		$this->validateImpl(LogicCallMode::Submit);
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		$this->executed = true;
	}
}

class LocalRequestModel
{
	#[Required]
	public string $name;

	public string $title;
}

class LocalFactoryModelLogic extends LocalModelLogic
{
	public function __construct(LogicParameter $parameter)
	{
		parent::__construct($parameter, LocalRequestModel::class);
	}
}
