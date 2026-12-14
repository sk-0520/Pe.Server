<?php

declare(strict_types=1);

namespace PeServerDev\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * @implements Rule<Param>
 */
class AllowedValuesPromotedDefaultRule implements Rule
{
	public function __construct(private AllowedValuesCoverage $coverage)
	{
		//NOP
	}

	public function getNodeType(): string
	{
		return Param::class;
	}

	public function processNode(Node $node, Scope $scope): array
	{
		if (($node->flags === 0 && $node->hooks === []) || $node->default === null || !$node->var instanceof Variable || !is_string($node->var->name)) {
			return [];
		}
		$class = $scope->getClassReflection();
		if ($class === null || !$class->hasNativeProperty($node->var->name)) {
			return [];
		}
		return $this->coverage->checkPropertyAssignment($class->getNativeProperty($node->var->name), $scope->getType($node->default));
	}
}
