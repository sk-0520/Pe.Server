<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel;

use ReflectionProperty;

abstract class ModelUtility
{
	#region function

	public static function isProperty(ReflectionProperty $property): bool
	{
		return $property->isPublic() && !$property->isStatic() && !$property->isReadOnly();
	}

	public static function getModelMapping(ReflectionProperty $property): ModelMapping
	{
		$attributes = $property->getAttributes(ModelMapping::class);
		return $attributes === [] ? new ModelMapping() : $attributes[0]->newInstance();
	}

	/**
	 *
	 * @param ReflectionProperty $property
	 * @param ModelMapping $mapping
	 * @return non-empty-string
	 */
	public static function getPropertyName(ReflectionProperty $property, ModelMapping $mapping): string
	{
		return $mapping->name !== '' ? $mapping->name : $property->getName();
	}

	#endregion
}
