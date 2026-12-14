<?php

declare(strict_types=1);

namespace PeServerDev\PHPStan;

use PeServerDev\PHPStan\AllowedValuesCoverage;
use PhpParser\Node;
use PhpParser\Node\Expr\Match_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * @implements Rule<Match_>
 */
class AllowedValuesMatchRule implements Rule
{
	public function __construct(private AllowedValuesCoverage $coverage)
	{
		//NOP
	}

	public function getNodeType(): string
	{
		return Match_::class;
	}

	public function processNode(Node $node, Scope $scope): array
	{
		$conditions = [];
		foreach ($node->arms as $arm) {
			foreach ($arm->conds ?? [] as $condition) {
				$conditions[] = $condition;
			}
		}

		return $this->coverage->check($node->cond, $conditions, false, $scope);
	}
}
