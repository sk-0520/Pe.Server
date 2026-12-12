<?php

declare(strict_types=1);

namespace PeServerUT\Core\Mvc\RequestModel;

use PeServer\Core\Http\ContentType;
use PeServer\Core\Http\HttpHeader;
use PeServer\Core\Http\HttpMethod;
use PeServer\Core\Http\HttpRequest;
use PeServer\Core\Mime;
use PeServer\Core\Mvc\Logic\UploadedFile;
use PeServer\Core\Mvc\RequestModel\ModelMapping;
use PeServer\Core\Mvc\RequestModel\RequestParser;
use PeServer\Core\Mvc\RequestModel\Validation\Max;
use PeServer\Core\Mvc\RequestModel\Validation\Min;
use PeServer\Core\Mvc\RequestModel\Validation\NotWhiteSpace;
use PeServer\Core\Mvc\RequestModel\Validation\AllowedValues;
use PeServer\Core\Mvc\RequestModel\Validation\Required;
use PeServer\Core\Serialization\Converter\TypeConverterBase;
use PeServer\Core\Store\SpecialStore;
use PeServer\Core\Throws\InvalidOperationException;
use PeServerTest\TestClass;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionNamedType;
use ReflectionProperty;
use RuntimeException;

class RequestParserTest extends TestClass
{
	private function jsonParser(array $source): RequestParser
	{
		$header = new HttpHeader();
		$header->setContentType(ContentType::create(Mime::JSON));
		return new RequestParser(new HttpRequest(new LocalRequestStore($source), HttpMethod::Post, $header, []));
	}

	public function test_json_content_type_is_case_insensitive(): void
	{
		$header = new HttpHeader();
		$header->setValue(ContentType::NAME, 'ApPlIcAtIoN/JsOn; charset=UTF-8');
		$request = new HttpRequest(new LocalRequestStore(['enabled' => 'false']), HttpMethod::Post, $header, []);
		$result = (new RequestParser($request))->parse(LocalScalarModel::class);

		$this->assertTrue($result->isValid());
		$this->assertFalse($result->model->enabled);
	}

	public function test_defaults_missing_and_required(): void
	{
		$parser = $this->jsonParser(['defaultValue' => null, 'constructorValue' => '', 'missingRequired' => '', 'zero' => '0']);
		$result = $parser->parse(LocalRequestDefaults::class);

		$this->assertSame(42, $result->model->defaultValue);
		$this->assertSame('constructed', $result->model->constructorValue);
		$this->assertSame(0, $result->model->zero);
		$this->assertArrayHasKey('missingRequired', $result->items);
		$this->assertArrayNotHasKey('optional', $result->items);
		$this->assertFalse((new ReflectionProperty(LocalRequestDefaults::class, 'optional'))->isInitialized($result->model));
		$this->assertFalse($result->isValid());
	}

	public function test_default_is_still_validated(): void
	{
		$result = $this->jsonParser([])->parse(LocalRequiredDefault::class);
		$this->assertArrayHasKey('value', $result->items);
	}

	public function test_strict_conversion_and_independent_errors(): void
	{
		$result = $this->jsonParser([
			'count' => 'not-a-number',
			'enabled' => 'false',
			'ratio' => '1.25',
			'other' => '999999999999999999999999999999',
		])->parse(LocalScalarModel::class);

		$this->assertSame(false, $result->model->enabled);
		$this->assertSame(1.25, $result->model->ratio);
		$this->assertArrayHasKey('count', $result->items);
		$this->assertArrayHasKey('other', $result->items);
		$this->assertFalse((new ReflectionProperty(LocalScalarModel::class, 'count'))->isInitialized($result->model));
	}

	#[TestWith(['true', true])]
	#[TestWith(['false', false])]
	#[TestWith(['1', true])]
	#[TestWith(['0', false])]
	public function test_boolean_conversion(string $input, bool $expected): void
	{
		$result = $this->jsonParser(['enabled' => $input])->parse(LocalScalarModel::class);
		$this->assertTrue($result->isValid());
		$this->assertSame($expected, $result->model->enabled);
	}

	public function test_invalid_boolean_and_non_finite_number_are_errors(): void
	{
		$result = $this->jsonParser(['enabled' => 'yes', 'ratio' => INF])->parse(LocalScalarModel::class);
		$this->assertArrayHasKey('enabled', $result->items);
		$this->assertArrayHasKey('ratio', $result->items);
	}

	public function test_all_validation_errors_are_collected(): void
	{
		$result = $this->jsonParser(['value' => 5])->parse(LocalMultipleValidationModel::class);
		$this->assertCount(2, $result->items['value']);
	}

	public function test_empty_string_collects_all_string_validation_errors(): void
	{
		$result = $this->jsonParser(['value' => ''])->parse(LocalEmptyValidationModel::class);
		$this->assertCount(2, $result->items['value']);
	}

	#[TestWith(['encode', true])]
	#[TestWith(['decode', true])]
	#[TestWith(['Encode', false])]
	#[TestWith(['not-encode', false])]
	#[TestWith([' encode ', false])]
	#[TestWith(['', false])]
	#[TestWith([null, false])]
	public function test_allowed_values_with_required(?string $value, bool $valid): void
	{
		$result = $this->jsonParser(['tool_kind' => $value])->parse(LocalAllowedValuesModel::class);

		$this->assertSame($valid, $result->isValid());
		if (!$valid) {
			$this->assertCount(1, $result->items['tool_kind']);
			if ($value !== null && $value !== '') {
				$this->assertSame('入力可能な値を選択してください', $result->items['tool_kind'][0]->message);
			}
		}
	}

	public function test_allowed_values_with_required_rejects_missing_value(): void
	{
		$result = $this->jsonParser([])->parse(LocalAllowedValuesModel::class);

		$this->assertFalse($result->isValid());
		$this->assertCount(1, $result->items['tool_kind']);
	}

	#[TestWith(['EnCoDe', true])]
	#[TestWith(['not-encode', false])]
	#[TestWith([null, true])]
	public function test_allowed_values_attribute_ignore_case(?string $value, bool $valid): void
	{
		$result = $this->jsonParser(['kind' => $value])->parse(LocalAllowedValuesIgnoreCaseModel::class);

		$this->assertSame($valid, $result->isValid());
		if (!$valid) {
			$this->assertSame('入力可能な値を選択してください', $result->items['kind'][0]->message);
		}
	}

	public function test_custom_converter_and_converter_failure(): void
	{
		$result = $this->jsonParser(['value' => 'hello', 'failed' => 'fail', 'nullable' => 'null'])->parse(LocalConverterModel::class);
		$this->assertSame('HELLO', $result->model->value);
		$this->assertNull($result->model->nullable);
		$this->assertArrayHasKey('failed', $result->items);
	}

	public function test_unexpected_converter_exception_propagates(): void
	{
		$this->expectException(RuntimeException::class);
		$this->jsonParser(['value' => 'unexpected'])->parse(LocalConverterModel::class);
	}

	public function test_nested_array_mapping_and_errors(): void
	{
		$result = $this->jsonParser([
			'entries' => [
				['display_name' => 'good', 'count' => '2'],
				['display_name' => '', 'count' => 'bad'],
			],
		])->parse(LocalArrayModel::class);

		$this->assertInstanceOf(LocalArrayItem::class, $result->model->entries[0]);
		$this->assertSame(2, $result->model->entries[0]->count);
		$this->assertArrayHasKey('entries.1.display_name', $result->items);
		$this->assertArrayHasKey('entries.1.count', $result->items);
	}

	public function test_invalid_array_element_does_not_assign_partial_array(): void
	{
		$result = $this->jsonParser(['entries' => [['display_name' => 'ok', 'count' => '1'], 'bad']])->parse(LocalArrayModel::class);
		$this->assertArrayHasKey('entries.1', $result->items);
		$this->assertFalse((new ReflectionProperty(LocalArrayModel::class, 'entries'))->isInitialized($result->model));
	}

	public function test_nullable_array_with_element_mapping(): void
	{
		$result = $this->jsonParser(['entries' => null])->parse(LocalNullableArrayModel::class);
		$this->assertTrue($result->isValid());
		$this->assertNull($result->model->entries);
	}

	public function test_form_and_file_without_content_type(): void
	{
		$file = new UploadedFile('example.txt', '/tmp/example', 'text/plain', 10, UPLOAD_ERR_OK);
		$store = new LocalRequestStore([], $file);
		$request = new HttpRequest($store, HttpMethod::Post, new HttpHeader(), ['input_name' => '12']);
		$result = (new RequestParser($request))->parse(LocalFormModel::class);

		$this->assertTrue($result->isValid());
		$this->assertSame(12, $result->model->number);
		$this->assertSame($file, $result->model->file);
	}

	public function test_form_array_mapping(): void
	{
		$original = $_POST;
		try {
			$_POST = ['entries' => [['display_name' => 'form', 'count' => '3']]];
			$request = new HttpRequest(new SpecialStore(), HttpMethod::Post, new HttpHeader(), []);
			$result = (new RequestParser($request))->parse(LocalArrayModel::class);
			$this->assertTrue($result->isValid());
			$this->assertSame('form', $result->model->entries[0]->name);
			$this->assertSame(3, $result->model->entries[0]->count);
		} finally {
			$_POST = $original;
		}
	}

	public function test_file_upload_errors(): void
	{
		$file = new UploadedFile('', '', '', 0, UPLOAD_ERR_NO_FILE);
		$request = new HttpRequest(new LocalRequestStore([], $file), HttpMethod::Post, new HttpHeader(), []);
		$result = (new RequestParser($request))->parse(LocalRequiredFile::class);
		$this->assertArrayHasKey('file', $result->items);

		$file = new UploadedFile('', '', '', 0, UPLOAD_ERR_PARTIAL);
		$request = new HttpRequest(new LocalRequestStore([], $file), HttpMethod::Post, new HttpHeader(), []);
		$result = (new RequestParser($request))->parse(LocalRequiredFile::class);
		$this->assertSame('request.model.validation.upload', $result->items['file'][0]->message);
	}

	public function test_non_public_static_and_readonly_are_not_mapped(): void
	{
		$result = $this->jsonParser(['value' => 'changed', 'protectedValue' => 'changed', 'staticValue' => 'changed'])->parse(LocalExcludedModel::class);
		$this->assertSame('original', $result->model->value);
		$this->assertSame('original', $result->model->protectedValue());
		$this->assertSame('original', LocalExcludedModel::$staticValue);
	}

	public function test_ignored_properties_are_not_mapped_or_validated(): void
	{
		$result = $this->jsonParser([
			'has_result' => 'invalid',
			'hasResult' => true,
			'entries' => [['has_result' => true]],
			'input' => 'mapped',
		])->parse(LocalIgnoredModel::class);

		$this->assertTrue($result->isValid());
		$this->assertFalse($result->model->hasResult);
		$this->assertFalse($result->model->entries[0]->hasResult);
		$this->assertSame('mapped', $result->model->input);
		$this->assertFalse((new ReflectionProperty(LocalIgnoredModel::class, 'required'))->isInitialized($result->model));
	}

	public function test_ignored_property_is_not_mapped_from_form(): void
	{
		$request = new HttpRequest(new LocalRequestStore([]), HttpMethod::Post, new HttpHeader(), ['has_result' => '1']);
		$result = (new RequestParser($request))->parse(LocalIgnoredModel::class);

		$this->assertTrue($result->isValid());
		$this->assertFalse($result->model->hasResult);
	}
}

class LocalRequestStore extends SpecialStore
{
	public function __construct(private array $json, private ?UploadedFile $file = null)
	{
		//NOP
	}

	public function getRequestJson(): array
	{
		return $this->json;
	}

	public function containsFileName(string $name): bool
	{
		return $name === 'file' && $this->file !== null;
	}

	public function getFile(string $name): UploadedFile
	{
		return $this->file ?? parent::getFile($name);
	}
}

class LocalRequestDefaults
{
	public int $defaultValue = 42;
	public string $constructorValue;
	#[Required]
	public string $missingRequired;
	public string $optional;
	public int $zero;

	public function __construct()
	{
		$this->constructorValue = 'constructed';
	}
}

class LocalRequiredDefault
{
	#[Required]
	public ?string $value = null;
}

class LocalScalarModel
{
	#[Min(1)]
	public int $count;
	public bool $enabled;
	public float $ratio;
	public int $other;
}

class LocalMultipleValidationModel
{
	#[Min(10)]
	#[Max(2)]
	public int $value;
}

class LocalEmptyValidationModel
{
	#[Required]
	#[NotWhiteSpace]
	public string $value;
}

class LocalAllowedValuesModel
{
	#[ModelMapping(name: 'tool_kind')]
	#[Required]
	#[AllowedValues(['encode', 'decode'])]
	public ?string $kind = null;
}

class LocalAllowedValuesIgnoreCaseModel
{
	#[AllowedValues(['encode', 'decode'], ignoreCase: true)]
	public ?string $kind = null;
}

class LocalConverterModel
{
	#[ModelMapping(converter: LocalRequestConverter::class)]
	public string $value;
	#[ModelMapping(converter: LocalRequestConverter::class)]
	public string $failed;
	#[ModelMapping(converter: LocalRequestConverter::class)]
	public ?string $nullable;
}

class LocalRequestConverter extends TypeConverterBase
{
	public function read(string $name, ReflectionNamedType $type, mixed $raw): ?string
	{
		if ($raw === 'fail') {
			throw new InvalidOperationException('conversion failed');
		}
		if ($raw === 'unexpected') {
			throw new RuntimeException('unexpected failure');
		}
		return $raw === 'null' ? null : strtoupper($raw);
	}
}

class LocalArrayModel
{
	#[ModelMapping(arrayValueClassName: LocalArrayItem::class)]
	public array $entries;
}

class LocalArrayItem
{
	#[Required]
	#[ModelMapping(name: 'display_name')]
	public string $name;
	public int $count;
}

class LocalNullableArrayModel
{
	#[ModelMapping(arrayValueClassName: LocalArrayItem::class)]
	public ?array $entries;
}

class LocalFormModel
{
	#[ModelMapping(name: 'input_name')]
	public int $number;
	public UploadedFile $file;
}

class LocalRequiredFile
{
	#[Required]
	public UploadedFile $file;
}

class LocalExcludedModel
{
	public readonly string $value;
	protected string $protectedValue = 'original';
	public static string $staticValue = 'original';

	public function __construct()
	{
		$this->value = 'original';
	}

	public function protectedValue(): string
	{
		return $this->protectedValue;
	}
}

class LocalIgnoredModel
{
	#[ModelMapping(name: 'has_result', ignore: true)]
	public bool $hasResult = false;
	#[ModelMapping(ignore: true)]
	#[Required]
	public string $required;
	#[ModelMapping(arrayValueClassName: LocalIgnoredItem::class)]
	public array $entries = [];
	public string $input = '';
}

class LocalIgnoredItem
{
	#[ModelMapping(name: 'has_result', ignore: true)]
	public bool $hasResult = false;
}
