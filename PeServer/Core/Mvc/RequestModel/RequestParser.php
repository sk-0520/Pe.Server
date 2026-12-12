<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel;

use InvalidArgumentException;
use PeServer\Core\Http\HttpRequest;
use PeServer\Core\Http\HttpRequestExists;
use PeServer\Core\I18n;
use PeServer\Core\Mime;
use PeServer\Core\Mvc\Logic\UploadedFile;
use PeServer\Core\Mvc\RequestModel\Validation\Required;
use PeServer\Core\Mvc\RequestModel\Validation\ValidateBase;
use PeServer\Core\ReflectionUtility;
use PeServer\Core\Serialization\Converter\TypeConverterBase;
use PeServer\Core\Throws\FormatException;
use PeServer\Core\Throws\InvalidOperationException;
use PeServer\Core\Throws\ParseException;
use ReflectionNamedType;
use ReflectionProperty;

class RequestParser
{
	public function __construct(private readonly HttpRequest $request)
	{
		//NOP
	}

	#region function

	/** @param ReflectionNamedType[] $types */
	private function matchesPropertyType(ReflectionProperty $property, array $types, mixed $value): bool
	{
		if ($types === []) {
			return true;
		}
		foreach ($types as $type) {
			if ($value === null && $type->allowsNull()) {
				return true;
			}
			$name = $type->getName();
			if ($name === 'self') {
				$name = $property->getDeclaringClass()->getName();
			} elseif ($name === 'parent') {
				$parent = $property->getDeclaringClass()->getParentClass();
				if ($parent === false) {
					throw new InvalidArgumentException('Parent type has no parent class.');
				}
				$name = $parent->getName();
			}
			$matches = match ($name) {
				'mixed' => true,
				'string' => is_string($value),
				'int' => is_int($value),
				'float' => is_float($value) && is_finite($value),
				'bool' => is_bool($value),
				'true' => $value === true,
				'false' => $value === false,
				'array' => is_array($value),
				'object' => is_object($value),
				'iterable' => is_iterable($value),
				'null' => $value === null,
				default => is_object($value) && is_a($value, $name),
			};
			if ($matches) {
				return true;
			}
		}
		return false;
	}

	private function convertScalar(ReflectionNamedType $type, mixed $value, mixed &$converted): bool
	{
		switch ($type->getName()) {
			case 'int':
				if (is_string($value) && preg_match('/^[+-]?[0-9]+$/D', $value) === 1) {
					$negative = str_starts_with($value, '-');
					$digits = ltrim(ltrim($value, '+-'), '0');
					$number = ($negative && $digits !== '' ? '-' : '') . ($digits === '' ? '0' : $digits);
					$result = filter_var($number, FILTER_VALIDATE_INT);
					if ($result !== false) {
						$converted = $result;
						return true;
					}
				}
				break;
			case 'float':
				if ((is_int($value) || (is_string($value) && is_numeric($value))) && is_finite((float)$value)) {
					$converted = (float)$value;
					return true;
				}
				break;
			case 'bool':
				if (is_string($value)) {
					$value = strtolower($value);
				}
				if ($value === 'true' || $value === '1' || $value === 1) {
					$converted = true;
					return true;
				}
				if ($value === 'false' || $value === '0' || $value === 0) {
					$converted = false;
					return true;
				}
				break;
		}
		return false;
	}


	/**
	 * @param array<string,RequestValidationItem[]> $items
	 */
	private function convertValue(ReflectionProperty $property, ModelMapping $mapping, mixed $value, string $key, array &$items, mixed &$converted, bool &$errorReported): bool
	{
		$type = $property->getType();
		$types = ReflectionUtility::getTypes($type);
		if ($type !== null && $types === []) {
			throw new InvalidArgumentException("Unsupported property type: $key");
		}

		if ($mapping->converter !== '') {
			if (count($types) !== 1) {
				throw new InvalidArgumentException("A converter requires a single named property type: $key");
			}
			$className = $mapping->converter;
			if (!is_subclass_of($className, TypeConverterBase::class)) {
				throw new InvalidArgumentException("Invalid converter: $className");
			}
			$converter = new $className();
			try {
				$converted = $converter->read($key, $types[0], $value);
			} catch (InvalidOperationException | FormatException | ParseException) {
				return false;
			}
			return $this->matchesPropertyType($property, $types, $converted);
		}

		if ($mapping->arrayValueClassName !== '') {
			if ($value === null && $this->matchesPropertyType($property, $types, null)) {
				$converted = null;
				return true;
			}
			if (!is_array($value)) {
				return false;
			}
			$className = $mapping->arrayValueClassName;
			if (!class_exists($className)) {
				throw new InvalidArgumentException("Invalid array value class: $className");
			}
			$converted = [];
			$valid = true;
			foreach ($value as $index => $element) {
				if (!is_array($element)) {
					$valid = false;
					$errorReported = true;
					$items[$key . '.' . $index][] = new RequestValidationItem(I18n::message('request.model.validation.type', [
						'TARGET_NAME' => $key . '.' . $index,
					]));
					continue;
				}
				$child = new ModelReflection($className);
				$this->mapModel($child, $element, $key . '.' . $index . '.', $items);
				$converted[$index] = $child->instance;
			}
			return $valid && $this->matchesPropertyType($property, $types, $converted);
		}

		if ($type === null || $this->matchesPropertyType($property, $types, $value)) {
			$converted = $value;
			return true;
		}
		foreach ($types as $namedType) {
			if ($this->convertScalar($namedType, $value, $converted)) {
				return true;
			}
		}
		return false;
	}


	/**
	 * @param array<string,RequestValidationItem[]> $items
	 */
	private function validateMissing(ReflectionProperty $property, string $key, array &$items): bool
	{
		$failed = false;
		foreach ($property->getAttributes(Required::class, \ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
			$result = $attribute->newInstance()->validate(null, $key);
			if ($result !== null) {
				$items[$key][] = $result;
				$failed = true;
			}
		}
		return $failed;
	}

	/**
	 * @param array<string,RequestValidationItem[]> $items
	 */
	private function validateProperty(ReflectionProperty $property, mixed $value, string $key, array &$items): void
	{
		foreach ($property->getAttributes(ValidateBase::class, \ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
			$result = $attribute->newInstance()->validate($value, $key);
			if ($result !== null) {
				$items[$key][] = $result;
			}
		}
	}

	/**
	 * @param ModelReflection<object> $model
	 * @param array<mixed>|null $source null は HTTP リクエストを表す。
	 * @param array<string,RequestValidationItem[]> $items
	 */
	private function mapModel(ModelReflection $model, ?array $source, string $prefix, array &$items): void
	{
		foreach ($model->properties as $property) {
			if (!$property->isPublic() || $property->isStatic() || $property->isReadOnly()) {
				continue;
			}

			$attributes = $property->getAttributes(ModelMapping::class);
			$mapping = $attributes === [] ? new ModelMapping() : $attributes[0]->newInstance();
			if ($mapping->ignore) {
				continue;
			}
			$name = $mapping->name !== '' ? $mapping->name : $property->getName();
			$key = $prefix . $name;

			if ($source !== null) {
				$exists = array_key_exists($name, $source);
				$value = $exists ? $source[$name] : null;
			} else {
				$state = $this->request->exists($name);
				$exists = $state->exists;
				$value = !$exists ? null : ($state->kind === HttpRequestExists::KIND_FILE
					? $this->request->getFile($name)
					: $this->request->getRawValue($name));
				if ($value instanceof UploadedFile && $value->errorCode === UPLOAD_ERR_NO_FILE) {
					$exists = false;
					$value = null;
				} elseif ($value instanceof UploadedFile && $value->errorCode !== UPLOAD_ERR_OK) {
					$items[$key][] = new RequestValidationItem(I18n::message('request.model.validation.upload', [
						'TARGET_NAME' => $key,
					]));
					continue;
				}
			}

			if ((!$exists || $value === null || $value === '') && $property->isInitialized($model->instance)) {
				$this->validateProperty($property, $property->getValue($model->instance), $key, $items);
				continue;
			}

			if (!$exists) {
				$this->validateMissing($property, $key, $items);
				continue;
			}

			if ($value === null || $value === '') {
				$types = ReflectionUtility::getTypes($property->getType());
				if (
					$mapping->converter === '' && $mapping->arrayValueClassName === ''
					&& ($property->getType() === null || $this->matchesPropertyType($property, $types, $value))
				) {
					$property->setValue($model->instance, $value);
					$this->validateProperty($property, $value, $key, $items);
					continue;
				}
				if ($this->validateMissing($property, $key, $items)) {
					continue;
				}
			}

			$errorReported = false;
			if (!$this->convertValue($property, $mapping, $value, $key, $items, $converted, $errorReported)) {
				if (!$errorReported) {
					$items[$key][] = new RequestValidationItem(I18n::message('request.model.validation.type', [
						'TARGET_NAME' => $key,
					]));
				}
				continue;
			}

			$property->setValue($model->instance, $converted);
			$this->validateProperty($property, $converted, $key, $items);
		}
	}


	/**
	 * リクエストからモデルを作成し、項目ごとのエラーを収集する。
	 *
	 * public の非 static・非 readonly プロパティを対象とする。
	 * ModelMapping の ignore が true のプロパティはマッピングと検証を行わない。
	 * 未指定、null、空文字は初期値があれば初期値を使う。
	 * 型変換エラーがある項目は検証せず、他の項目の処理は続行する。
	 * 配列要素のエラーキーは `items.0.name` の形式とする。
	 *
	 * 既定の変換は、整数には整数文字列、浮動小数点数には数値文字列・整数、
	 * 真偽値には true/false・1/0 の文字列または整数 1/0 を受け付ける。
	 * converter を指定する場合、プロパティの型は単一の名前付き型でなければならない。
	 *
	 * @template TValue of object
	 * @param class-string<TValue> $className
	 * @return RequestParsedResult<TValue>
	 */
	public function parse(string $className): RequestParsedResult
	{
		$header = $this->request->httpHeader;
		$source = $header->existsContentType() && strcasecmp($header->getContentType()->mime, Mime::JSON) === 0
			? $this->request->specialStore->getRequestJson()
			: null;

		$model = new ModelReflection($className);
		$items = [];
		$this->mapModel($model, $source, '', $items);
		return new RequestParsedResult($model->instance, $items);
	}

	#endregion
}
