<?php

declare(strict_types=1);

namespace PeServerDev\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;

/**
 * @implements Rule<Expr>
 */
class AllowedValuesAssignmentRule implements Rule
{
	public function __construct(private AllowedValuesCoverage $coverage)
	{
		//NOP
	}

	public function getNodeType(): string
	{
		return Expr::class;
	}

	public function processNode(Node $node, Scope $scope): array
	{
		if ($node instanceof Expr\Assign) {
			return $this->checkTarget($node->var, $scope->getType($node->expr), $scope);
		}
		if ($node instanceof Expr\AssignOp) {
			return $this->checkTarget($node->var, $scope->getType($node), $scope);
		}
		if ($node instanceof Expr\AssignRef || $node instanceof Expr\PreInc || $node instanceof Expr\PostInc || $node instanceof Expr\PreDec || $node instanceof Expr\PostDec) {
			return $this->checkTarget($node->var, new MixedType(), $scope);
		}
		return [];
	}

	/** @return list<IdentifierRuleError> */
	private function checkTarget(Expr $target, Type $valueType, Scope $scope): array
	{
		if ($target instanceof Expr\ArrayDimFetch) {
			return $this->checkTarget($target->var, new MixedType(), $scope);
		}
		if ($target instanceof Expr\List_ || $target instanceof Expr\Array_) {
			$errors = [];
			foreach ($target->items as $index => $item) {
				if ($item === null) {
					continue;
				}
				$key = $item->key === null ? new ConstantIntegerType($index) : $scope->getType($item->key);
				$errors = array_merge($errors, $this->checkTarget($item->value, $valueType->getOffsetValueType($key), $scope));
			}
			return $errors;
		}
		return $this->coverage->checkAssignment($target, $valueType, $scope);
	}
}
