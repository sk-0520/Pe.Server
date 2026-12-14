<?php

declare(strict_types=1);

namespace PeServerDev\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\If_;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * @implements Rule<If_>
 */
class AllowedValuesIfRule implements Rule
{
	public function __construct(private AllowedValuesCoverage $coverage)
	{
		//NOP
	}

	public function getNodeType(): string
	{
		return If_::class;
	}

	public function processNode(Node $node, Scope $scope): array
	{
		$conditions = [$node->cond];
		foreach ($node->elseifs as $elseif) {
			$conditions[] = $elseif->cond;
		}

		$finder = new NodeFinder();
		$printer = new Standard();
		$subjects = [];
		foreach ($conditions as $condition) {
			foreach ($finder->find($condition, static fn (Node $item): bool => $item instanceof Expr\PropertyFetch || $item instanceof Expr\StaticPropertyFetch) as $subject) {
				if (!$subject instanceof Expr) {
					continue;
				}
				$subjects[$printer->prettyPrintExpr($subject)] = $subject;
			}
		}

		$errors = [];
		foreach ($subjects as $key => $subject) {
			$predicate = function ($candidate) use ($conditions, $subject, $key, $scope, $printer): ?bool {
				$result = false;
				foreach ($conditions as $condition) {
					$value = $this->evaluate($condition, $subject, $key, $candidate, $scope, $printer);
					if ($value === true) {
						return true;
					}
					if ($value === null) {
						$result = null;
					}
				}
				return $result;
			};
			$errors = array_merge($errors, $this->coverage->checkPredicate($subject, $predicate, $scope));
		}
		return $errors;
	}

	/**
	 * @param int|float|string|bool|null $candidate
	 */
	private function evaluate(Expr $expr, Expr $subject, string $key, int|float|string|bool|null $candidate, Scope $scope, Standard $printer): ?bool
	{
		if ($expr instanceof Expr\BooleanNot) {
			$value = $this->evaluate($expr->expr, $subject, $key, $candidate, $scope, $printer);
			return $value === null ? null : !$value;
		}
		if ($expr instanceof Expr\BinaryOp\BooleanAnd || $expr instanceof Expr\BinaryOp\LogicalAnd || $expr instanceof Expr\BinaryOp\BooleanOr || $expr instanceof Expr\BinaryOp\LogicalOr) {
			$left = $this->evaluate($expr->left, $subject, $key, $candidate, $scope, $printer);
			$right = $this->evaluate($expr->right, $subject, $key, $candidate, $scope, $printer);
			if ($expr instanceof Expr\BinaryOp\BooleanAnd || $expr instanceof Expr\BinaryOp\LogicalAnd) {
				return $left === false || $right === false ? false : ($left === true && $right === true ? true : null);
			}
			return $left === true || $right === true ? true : ($left === false && $right === false ? false : null);
		}
		if ($expr instanceof Expr\BinaryOp\Identical || $expr instanceof Expr\BinaryOp\NotIdentical || $expr instanceof Expr\BinaryOp\Equal || $expr instanceof Expr\BinaryOp\NotEqual || $expr instanceof Expr\BinaryOp\Smaller || $expr instanceof Expr\BinaryOp\SmallerOrEqual || $expr instanceof Expr\BinaryOp\Greater || $expr instanceof Expr\BinaryOp\GreaterOrEqual) {
			$left = $this->value($expr->left, $subject, $key, $candidate, $scope, $printer);
			$right = $this->value($expr->right, $subject, $key, $candidate, $scope, $printer);
			if ($left === null || $right === null) {
				return null;
			}
			return match (true) {
				$expr instanceof Expr\BinaryOp\Identical => $left[0] === $right[0],
				$expr instanceof Expr\BinaryOp\NotIdentical => $left[0] !== $right[0],
				$expr instanceof Expr\BinaryOp\Equal => $left[0] == $right[0],
				$expr instanceof Expr\BinaryOp\NotEqual => $left[0] != $right[0],
				$expr instanceof Expr\BinaryOp\Smaller => $left[0] < $right[0],
				$expr instanceof Expr\BinaryOp\SmallerOrEqual => $left[0] <= $right[0],
				$expr instanceof Expr\BinaryOp\Greater => $left[0] > $right[0],
				default => $left[0] >= $right[0],
			};
		}
		$value = $this->value($expr, $subject, $key, $candidate, $scope, $printer);
		return $value === null ? null : (bool) $value[0];
	}

	/**
	 * @param int|float|string|bool|null $candidate
	 * @return array{int|float|string|bool|null}|null
	 */
	private function value(Expr $expr, Expr $subject, string $key, int|float|string|bool|null $candidate, Scope $scope, Standard $printer): ?array
	{
		if (($expr instanceof Expr\PropertyFetch || $expr instanceof Expr\StaticPropertyFetch) && $printer->prettyPrintExpr($expr) === $key) {
			if (
				($subject instanceof Expr\PropertyFetch && !$this->isStableOwner($subject->var))
				|| ($subject instanceof Expr\StaticPropertyFetch && $subject->class instanceof Expr && !$this->isStableOwner($subject->class))
			) {
				return null;
			}
			return [$candidate];
		}
		$finder = new NodeFinder();
		if ($finder->findFirst($expr, static fn (Node $item): bool => ($item instanceof Expr\PropertyFetch || $item instanceof Expr\StaticPropertyFetch) && $printer->prettyPrintExpr($item) === $key) !== null) {
			return null;
		}
		$type = $scope->getType($expr);
		$values = $type->getConstantScalarValues();
		return $type->isConstantScalarValue()->yes() && count($values) === 1 ? [$values[0]] : null;
	}

	private function isStableOwner(Expr $expr): bool
	{
		if ($expr instanceof Expr\Variable) {
			return is_string($expr->name);
		}
		return $expr instanceof Expr\PropertyFetch && $expr->name instanceof Identifier && $this->isStableOwner($expr->var);
	}
}
