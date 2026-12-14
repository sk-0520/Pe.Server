<?php

declare(strict_types=1);

namespace PeServerDev\PHPStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Rules\Rule;

/**
 * @implements Rule<ClassPropertyNode>
 */
class AllowedValuesDefaultRule implements Rule
{
	public function __construct(private AllowedValuesCoverage $coverage)
	{
		//NOP
	}

	public function getNodeType(): string
	{
		return ClassPropertyNode::class;
	}

	public function processNode(Node $node, Scope $scope): array
	{
		if ($node->isPromoted()) {
			return $this->coverage->checkPropertyAssignment(
				$node->getClassReflection()->getNativeProperty($node->getName()),
				$scope->getVariableType($node->getName()),
			);
		}
		$default = $node->getDefault();
		if ($default === null) {
			return [];
		}
		return $this->coverage->checkPropertyAssignment(
			$node->getClassReflection()->getNativeProperty($node->getName()),
			$scope->getType($default),
		);
	}
}
