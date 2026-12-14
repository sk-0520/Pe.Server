<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel;

use PeServer\Core\Collections\Arr;
use PeServer\Core\Mvc\RequestModel\ModelUtility;
use ReflectionClass;

/**
 * @template TModel of object
 */
class ResponseWorker
{
	#region variable

	/** @var ReflectionClass<TModel> */
	private readonly ReflectionClass $reflectionClass;

	#endregion

	/**
	 * @param TModel $model
	 */
	public function __construct(private readonly object $model)
	{
		$this->reflectionClass = new ReflectionClass($model);
	}

	#region function

	/**
	 * @param callable $callbackSetValue
	 * @psalm-param callable(non-empty-string, mixed): void $callbackSetValue
	 */
	public function setValue(string $propertyName, callable $callbackSetValue): void
	{
		$property = $this->reflectionClass->getProperty($propertyName);
		if (!ModelUtility::isProperty($property) || !$property->isInitialized($this->model)) {
			return;
		}

		$mapping = ModelUtility::getModelMapping($property);
		if ($mapping->ignore) {
			return;
		}

		$name = ModelUtility::getPropertyName($property, $mapping);
		$callbackSetValue($name, $property->getValue($this->model));
	}

	/**
	 * @param callable $callbackSetValue
	 * @psalm-param callable(non-empty-string, mixed): void $callbackSetValue
	 */
	public function setValues(callable $callbackSetValue): void
	{
		$setPropertyNames = [];

		$properties = $this->reflectionClass->getProperties();

		foreach ($properties as $property) {
			if (!ModelUtility::isProperty($property) || !$property->isInitialized($this->model)) {
				continue;
			}

			$mapping = ModelUtility::getModelMapping($property);
			if ($mapping->ignore) {
				continue;
			}

			$name = ModelUtility::getPropertyName($property, $mapping);
			$values[$name] = $property->getValue($this->model);
			$callbackSetValue($name, $values[$name]);
			$setPropertyNames[] = $name;
		}

		foreach ($properties as $property) {
			$mapping = ModelUtility::getModelMapping($property);
			$name = ModelUtility::getPropertyName($property, $mapping);

			if (
				Arr::in($setPropertyNames, $name)
				|| !ModelUtility::isProperty($property)
				|| !$property->isInitialized($this->model)
			) {
				continue;
			}

			$callbackSetValue($name, $this->model->{$property->getName()});
		}
	}

	#endregion
}
