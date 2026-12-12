<?php

declare(strict_types=1);

namespace PeServerDev\PHPStan;

use PeServerDev\PHPStan\AllowedValuesCoverage;
use PhpParser\Node;
use PhpParser\Node\Stmt\Switch_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * @implements Rule<Switch_>
 */
class AllowedValuesSwitchRule implements Rule
{
	public function __construct(private AllowedValuesCoverage $coverage)
	{
		//NOP
	}

	public function getNodeType(): string
	{
		return Switch_::class;
	}

	public function processNode(Node $node, Scope $scope): array
	{
		$conditions = [];
		foreach ($node->cases as $case) {
			if ($case->cond !== null) {
				$conditions[] = $case->cond;
			}
		}

		return $this->coverage->check($node->cond, $conditions, true, $scope);
	}
}
