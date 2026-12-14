<?php

declare(strict_types=1);

namespace PeServerDev\PHPStan;

use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\VarLikeIdentifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\AttributeReflection;
use PHPStan\Reflection\ExtendedPropertyReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\NullType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PeServer\Core\Mvc\RequestModel\Validation\AllowedValues;

class AllowedValuesCoverage
{
	/**
	 * @param list<Expr> $conditions
	 * @return list<IdentifierRuleError>
	 */
	public function check(Expr $subject, array $conditions, bool $looseComparison, Scope $scope): array
	{
		$cases = [];
		$hasUnknownCase = false;
		foreach ($conditions as $condition) {
			$type = $scope->getType($condition);
			$scalars = $type->getConstantScalarValues();
			if (!$type->isConstantScalarValue()->yes() || count($scalars) !== 1) {
				$hasUnknownCase = true;
				continue;
			}
			$cases[] = $scalars[0];
		}

		return $this->checkPredicate($subject, function ($candidate) use ($cases, $hasUnknownCase, $looseComparison): ?bool {
			foreach ($cases as $case) {
				if ($looseComparison ? $candidate == $case : $candidate === $case) {
					return true;
				}
			}
			return $hasUnknownCase ? null : false;
		}, $scope);
	}

	/**
	 * @param callable(int|float|string|bool|null): ?bool $predicate
	 * @return list<IdentifierRuleError>
	 */
	public function checkPredicate(Expr $subject, callable $predicate, Scope $scope): array
	{
		return $this->checkSubject($subject, $scope, function (ExtendedPropertyReflection $property) use ($predicate): array {
			return $this->checkProperty($property, function (array $candidates) use ($predicate): array {
				$missing = [];
				$hasUnknownCase = false;
				foreach ($candidates as $candidate) {
					$covered = $predicate($candidate);
					if ($covered === null) {
						$hasUnknownCase = true;
					} elseif (!$covered) {
						$missing[] = var_export($candidate, true);
					}
				}

				if ($hasUnknownCase) {
					return [$this->unresolved('分岐条件を静的に確定できないため、AllowedValues の網羅性を確認できません。')];
				}
				if ($missing === []) {
					return [];
				}

				return [RuleErrorBuilder::message('AllowedValues の未処理の候補: ' . implode(', ', $missing))
					->identifier('allowedValues.missing')
					->build()];
			});
		});
	}

	/** @return list<IdentifierRuleError> */
	public function checkAssignment(Expr $subject, Type $valueType, Scope $scope): array
	{
		return $this->checkSubject($subject, $scope, fn (ExtendedPropertyReflection $property): array => $this->checkPropertyAssignment($property, $valueType));
	}

	/** @return list<IdentifierRuleError> */
	public function checkPropertyAssignment(ExtendedPropertyReflection $property, Type $valueType): array
	{
		if ($valueType->isNull()->yes()) {
			return [];
		}
		return $this->checkProperty($property, function (array $candidates, AttributeReflection $attribute) use ($valueType): array {
			$ignoreCaseType = $attribute->getArgumentTypes()['ignoreCase'] ?? null;
			if ($ignoreCaseType !== null && !$ignoreCaseType->isTrue()->yes() && !$ignoreCaseType->isFalse()->yes()) {
				return [$this->unresolved('AllowedValues の ignoreCase を静的に確定できません。')];
			}
			$ignoreCase = $ignoreCaseType !== null && $ignoreCaseType->isTrue()->yes();
			$types = $valueType->getConstantScalarTypes();
			$knownType = TypeCombinator::union(new NullType(), ...$types);
			if (!$knownType->isSuperTypeOf($valueType)->yes()) {
				return [$this->unresolved('代入値を静的に確定できないため、AllowedValues を確認できません。')];
			}

			$invalid = [];
			foreach ($types as $type) {
				$value = $type->getValue();
				if (in_array($value, $candidates, true)) {
					continue;
				}
				foreach ($candidates as $candidate) {
					if ($ignoreCase && is_string($value) && is_string($candidate) && strcasecmp($value, $candidate) === 0) {
						continue 2;
					}
				}
				$invalid[] = var_export($value, true);
			}
			if ($invalid === []) {
				return [];
			}
			return [RuleErrorBuilder::message('AllowedValues の候補外の代入値: ' . implode(', ', $invalid))
				->identifier('allowedValues.assignment')
				->build()];
		});
	}

	/**
	 * @param callable(ExtendedPropertyReflection): list<IdentifierRuleError> $check
	 * @return list<IdentifierRuleError>
	 */
	private function checkSubject(Expr $subject, Scope $scope, callable $check): array
	{
		if ($subject instanceof Expr\PropertyFetch && $subject->name instanceof Identifier) {
			$ownerType = $scope->getType($subject->var);
		} elseif ($subject instanceof Expr\StaticPropertyFetch && $subject->name instanceof VarLikeIdentifier) {
			$ownerType = $subject->class instanceof Name ? $scope->resolveTypeByName($subject->class) : $scope->getType($subject->class);
		} else {
			return [];
		}
		$propertyName = $subject->name->toString();
		$classes = $ownerType->getObjectClassReflections();
		if (count($classes) > 1) {
			foreach ($classes as $class) {
				if (!$class->hasNativeProperty($propertyName)) {
					continue;
				}
				foreach ($class->getNativeProperty($propertyName)->getAttributes() as $attribute) {
					if ($attribute->getName() === AllowedValues::class) {
						return [$this->unresolved('対象プロパティのクラスを一意に確定できないため、AllowedValues の網羅性を確認できません。')];
					}
				}
			}
			return [];
		}

		$property = $scope->getPropertyReflection($ownerType, $propertyName);
		if ($property === null) {
			return [];
		}
		return $check($property);
	}

	/**
	 * @param callable(list<int|float|string|bool|null>, AttributeReflection): list<IdentifierRuleError> $check
	 * @return list<IdentifierRuleError>
	 */
	private function checkProperty(ExtendedPropertyReflection $property, callable $check): array
	{
		foreach ($property->getAttributes() as $attribute) {
			if ($attribute->getName() !== AllowedValues::class) {
				continue;
			}

			$arguments = $attribute->getArgumentTypes();
			$values = $arguments['values'] ?? null;
			$arrays = $values?->getConstantArrays() ?? [];
			if ($values === null || !$values->isConstantArray()->yes() || count($arrays) !== 1 || $arrays[0]->getOptionalKeys() !== []) {
				return [$this->unresolved('AllowedValues の候補を静的に確定できません。')];
			}

			$candidates = [];
			foreach ($arrays[0]->getValueTypes() as $value) {
				$scalars = $value->getConstantScalarValues();
				if (!$value->isConstantScalarValue()->yes() || count($scalars) !== 1) {
					return [$this->unresolved('AllowedValues の候補を静的に確定できません。')];
				}
				$candidates[] = $scalars[0];
			}

			return $check($candidates, $attribute);
		}

		return [];
	}

	private function unresolved(string $message): IdentifierRuleError
	{
		return RuleErrorBuilder::message($message)->identifier('allowedValues.unresolved')->build();
	}
}
