<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel;

use ReflectionClass;
use ReflectionProperty;

/**
 * @template TModel of object
 */
readonly class ModelReflection
{
	#region variable

	/** @var ReflectionClass<TModel> */
	public ReflectionClass $class;
	/** @var ReflectionProperty[] */
	public array $properties;
	/** @var TModel */
	public object $instance;

	#endregion

	/**
	 * @param class-string<TModel> $className
	 */
	public function __construct(public string $className)
	{
		$this->class = new ReflectionClass($className);
		$this->properties = $this->class->getProperties();
		$this->instance = $this->class->newInstance();
	}
}
