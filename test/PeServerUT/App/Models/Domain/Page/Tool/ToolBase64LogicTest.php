<?php

declare(strict_types=1);

namespace PeServerUT\App\Models\Domain\Page\Tool;

use PeServer\App\Models\Domain\Page\Tool\ToolBase64Logic;
use PeServer\App\Models\Domain\Page\Tool\ToolBase64Model;
use PeServer\Core\Environment;
use PeServer\Core\Http\HttpHeader;
use PeServer\Core\Http\HttpMethod;
use PeServer\Core\Http\HttpRequest;
use PeServer\Core\Http\HttpStatus;
use PeServer\Core\Log\ILogger;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\Core\Store\SpecialStore;
use PeServer\Core\Store\Stores;
use PeServerTest\TestClass;
use PHPUnit\Framework\Attributes\TestWith;

class ToolBase64LogicTest extends TestClass
{
	/**
	 * @param array<string,mixed> $values
	 */
	private function createLogic(HttpMethod $method, array $values = []): ToolBase64Logic
	{
		$special = $this->createStub(SpecialStore::class);
		$exists = fn(string $name): bool => isset($values[$name]);
		$get = fn(string $name, string $fallbackValue = ''): string => $values[$name] ?? $fallbackValue;
		$getRaw = fn(string $name, mixed $fallbackValue = null): mixed => $values[$name] ?? $fallbackValue;
		$special->method('containsGetName')->willReturnCallback($exists);
		$special->method('containsPostName')->willReturnCallback($exists);
		$special->method('getGet')->willReturnCallback($get);
		$special->method('getPost')->willReturnCallback($get);
		$special->method('getGetRaw')->willReturnCallback($getRaw);
		$special->method('getPostRaw')->willReturnCallback($getRaw);

		$request = new HttpRequest($special, $method, new HttpHeader(), []);
		return new ToolBase64Logic(new LogicParameter(
			$request,
			$this->createStub(Stores::class),
			$this->createStub(Environment::class),
			$this->createStub(ILogger::class),
		));
	}

	public function test_initialize_defaults(): void
	{
		$logic = $this->createLogic(HttpMethod::Get);

		$this->assertTrue($logic->run(LogicCallMode::Initialize));
		$view = $logic->getViewData();
		$this->assertSame(HttpStatus::OK, $view->httpStatus);
		$this->assertSame([
			'tool_base64_input' => '',
			'tool_base64_kind' => 'encode',
			'tool_base64_result' => '',
		], $view->values);
		$this->assertInstanceOf(ToolBase64Model::class, $view->model);
		$this->assertFalse($view->model->hasResult);
		$this->assertSame([], $view->errors);
	}

	public function test_initialize_preserves_trimmed_input_but_selects_encode(): void
	{
		$logic = $this->createLogic(HttpMethod::Get, [
			'tool_base64_input' => " \t初期値\n ",
			'tool_base64_kind' => 'decode',
		]);

		$this->assertTrue($logic->run(LogicCallMode::Initialize));
		$view = $logic->getViewData();
		$this->assertSame([
			'tool_base64_input' => '初期値',
			'tool_base64_kind' => 'encode',
			'tool_base64_result' => '',
		], $view->values);
		$this->assertInstanceOf(ToolBase64Model::class, $view->model);
		$this->assertFalse($view->model->hasResult);
		$this->assertSame([], $view->errors);
	}

	#[TestWith([" \tあ\n ", ' encode ', 'あ', 'encode', '44GC'])]
	#[TestWith([" 44GC\n", 'decode', '44GC', 'decode', 'あ'])]
	#[TestWith([' U!GU= ', 'decode', 'U!GU=', 'decode', 'Pe'])]
	#[TestWith(['0', 'encode', '0', 'encode', 'MA=='])]
	#[TestWith(['/w==', 'decode', '/w==', 'decode', "\xff"])]
	public function test_submit_encodes_or_decodes(
		string $input,
		string $kind,
		string $expectedInput,
		string $expectedKind,
		string $expectedResult
	): void {
		$logic = $this->createLogic(HttpMethod::Post, [
			'tool_base64_input' => $input,
			'tool_base64_kind' => $kind,
			'tool_base64_result' => 'client result',
			'has_result' => 'client flag',
		]);

		$this->assertTrue($logic->run(LogicCallMode::Submit));
		$view = $logic->getViewData();
		$this->assertSame([
			'tool_base64_input' => $expectedInput,
			'tool_base64_kind' => $expectedKind,
			'tool_base64_result' => $expectedResult,
		], $view->values);
		$this->assertInstanceOf(ToolBase64Model::class, $view->model);
		$this->assertTrue($view->model->hasResult);
		$this->assertSame([], $view->errors);
	}

	#[TestWith([[], '', '', ['tool_base64_input' => ['未入力です'], 'tool_base64_kind' => ['未入力です', '入力可能な値を選択してください']]])]
	#[TestWith([['tool_base64_input' => " \n　", 'tool_base64_kind' => 'encode'], '', 'encode', ['tool_base64_input' => ['未入力です']]])]
	#[TestWith([['tool_base64_input' => ' Pe ', 'tool_base64_kind' => 'invalid'], 'Pe', 'invalid', ['tool_base64_kind' => ['入力可能な値を選択してください']]])]
	#[TestWith([['tool_base64_input' => 'Pe', 'tool_base64_kind' => 'not-encode'], 'Pe', 'not-encode', ['tool_base64_kind' => ['入力可能な値を選択してください']]])]
	#[TestWith([['tool_base64_input' => 'Pe', 'tool_base64_kind' => 'Encode'], 'Pe', 'Encode', ['tool_base64_kind' => ['入力可能な値を選択してください']]])]
	public function test_submit_validation_errors_preserve_display_values(
		array $input,
		string $expectedInput,
		string $expectedKind,
		array $expectedErrors
	): void {
		$logic = $this->createLogic(HttpMethod::Post, $input);

		$this->assertFalse($logic->run(LogicCallMode::Submit));
		$view = $logic->getViewData();
		$this->assertSame([
			'tool_base64_input' => $expectedInput,
			'tool_base64_kind' => $expectedKind,
			'tool_base64_result' => '',
		], $view->values);
		$this->assertInstanceOf(ToolBase64Model::class, $view->model);
		$this->assertFalse($view->model->hasResult);
		$this->assertSame($expectedErrors, $view->errors);
	}

	public function test_invalid_submit_resets_client_supplied_result_flag(): void
	{
		$logic = $this->createLogic(HttpMethod::Post, [
			'tool_base64_input' => '',
			'tool_base64_kind' => 'encode',
			'tool_base64_result' => 'client result',
			'has_result' => 'true',
		]);

		$this->assertFalse($logic->run(LogicCallMode::Submit));
		$view = $logic->getViewData();
		$this->assertArrayNotHasKey('has_result', $view->values);
		$this->assertInstanceOf(ToolBase64Model::class, $view->model);
		$this->assertFalse($view->model->hasResult);
		$this->assertSame('client result', $view->values['tool_base64_result']);
		$this->assertSame(['tool_base64_input' => ['未入力です']], $view->errors);
	}

	public function test_non_string_input_is_a_validation_error(): void
	{
		$logic = $this->createLogic(HttpMethod::Post, [
			'tool_base64_input' => ['Pe'],
			'tool_base64_kind' => 'encode',
		]);

		$this->assertFalse($logic->run(LogicCallMode::Submit));
		$view = $logic->getViewData();
		$this->assertSame(['tool_base64_input' => ['入力値の形式が正しくありません']], $view->errors);
		$this->assertSame('', $view->values['tool_base64_input']);
		$this->assertArrayNotHasKey('has_result', $view->values);
		$this->assertInstanceOf(ToolBase64Model::class, $view->model);
		$this->assertFalse($view->model->hasResult);
	}
}
