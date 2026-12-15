<?php

declare(strict_types=1);

namespace PeServerUT\App\Models\Domain\Page\Tool;

use PeServer\App\Models\Domain\Page\Tool\ToolJsonLogic;
use PeServer\App\Models\Domain\Page\Tool\ToolJsonModel;
use PeServer\Core\Environment;
use PeServer\Core\Http\HttpHeader;
use PeServer\Core\Http\HttpMethod;
use PeServer\Core\Http\HttpRequest;
use PeServer\Core\Log\ILogger;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\Core\Store\SpecialStore;
use PeServer\Core\Store\Stores;
use PeServerTest\TestClass;
use PHPUnit\Framework\Attributes\TestWith;

class ToolJsonLogicTest extends TestClass
{
	/** @param array<non-empty-string,string> $parameters */
	private function createLogic(HttpMethod $method, array $parameters): LocalToolJsonLogic
	{
		$request = new HttpRequest(
			$this->createStub(SpecialStore::class),
			$method,
			new HttpHeader(),
			$parameters,
		);
		return new LocalToolJsonLogic(new LogicParameter(
			$request,
			$this->createStub(Stores::class),
			$this->createStub(Environment::class),
			$this->createStub(ILogger::class),
		));
	}

	public function test_initialize_resets_model_and_view_kind(): void
	{
		$logic = $this->createLogic(HttpMethod::Get, ['tool_json_kind' => 'format', 'tool_json_input' => ' {"ok":true} ']);

		$this->assertTrue($logic->run(LogicCallMode::Initialize));
		$this->assertSame('', $logic->getModel()->kind);
		$this->assertSame('', $logic->getViewData()->values['tool_json_kind']);
		$this->assertSame('{"ok":true}', $logic->getViewData()->values['tool_json_input']);
	}

	#[TestWith(['format', "{\n    \"ok\": true\n}"])]
	#[TestWith(['minify', '{"ok":true}'])]
	public function test_submit_updates_model_and_view(string $kind, string $expected): void
	{
		$logic = $this->createLogic(HttpMethod::Post, ['tool_json_input' => '{"ok":true}', 'tool_json_kind' => $kind]);

		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$this->assertSame($expected, $logic->getModel()->result);
		$this->assertTrue($logic->getModel()->hasResult);
		$this->assertSame($expected, $logic->getViewData()->values['tool_json_result']);
		$this->assertArrayNotHasKey('has_result', $logic->getViewData()->values);
	}

	public function test_encode_failure_does_not_set_result(): void
	{
		$input = str_repeat('[', 513) . '0' . str_repeat(']', 513);
		$logic = $this->createLogic(HttpMethod::Post, ['tool_json_input' => $input, 'tool_json_kind' => 'minify']);

		$this->assertFalse($logic->run(LogicCallMode::Submit));
		$this->assertFalse($logic->getModel()->hasResult);
		$this->assertArrayNotHasKey('has_result', $logic->getViewData()->values);
		$this->assertSame(['Maximum stack depth exceeded'], $logic->getViewData()->errors['tool_json_input']);
	}
}

// phpcs:ignore PSR1.Classes.ClassDeclaration.MultipleClasses
class LocalToolJsonLogic extends ToolJsonLogic
{
	public function getModel(): ToolJsonModel
	{
		return $this->model;
	}
}
