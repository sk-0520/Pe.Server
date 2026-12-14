<?php

declare(strict_types=1);

namespace PeServerUT\Dev\Data;

use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\App\Models\Domain\Page\Tool\ToolBase64Model;
use PeServer\Core\Mvc\RequestModel\Validation\AllowedValues;

class AllowedValuesCases
{
	private const CHOICES = ['encode', 'decode'];
	private const ENCODE = 'encode';

	#[AllowedValues(self::CHOICES)]
	public string $kind = ''; // invalid default
	#[AllowedValues(values: ['encode', 'decode'], ignoreCase: true)]
	public string $ignoreCase = 'ENCODE';
	#[AllowedValues([1, 2])]
	public mixed $number = 1;
	#[AllowedValues([null, false, 1])]
	public mixed $mixed = null;
	#[AllowedValues([new \stdClass()])]
	public mixed $unsupported = null;
	#[AllowedValues(['encode', 'decode'])]
	public static string $staticKind = 'encode';
	public string $unrestricted = '';

	public function cases(string $dynamic): void
	{
		switch ($this->kind) {
			case self::ENCODE:
			case 'decode':
				break;
		}

		switch ($this->kind) { // missing switch
			case self::ENCODE:
				break;
			default:
				break;
		}

		switch ($this->kind) { // all candidates missing
			default:
				break;
		}

		echo match ($this->kind) { // missing match
			'encode' => 1,
			default => 0,
		};
		echo match ($this->kind) {
			'encode', 'decode' => 1,
			default => 0,
		};

		switch ($this->ignoreCase) { // ignore case does not normalize input
			case 'ENCODE':
			case 'decode':
				break;
		}

		switch ($this->number) {
			case '1':
			case 2:
				break;
		}
		echo match ($this->number) { // match is strict
			'1', 2 => 1,
			default => 0,
		};
		echo match ($this->mixed) {
			null, false, 1 => 1,
			default => 0,
		};

		switch ($this->kind) { // unknown branch
			case $dynamic:
				break;
		}
		switch ($this->kind) {
			case 'encode':
			case 'decode':
			case $dynamic:
				break;
		}
		switch ($this->unsupported) { // unsupported candidate
			default:
				break;
		}
		switch ($this->unrestricted) {
			default:
				break;
		}
	}

	public function union(LocalAlternativeModel|self $model): void
	{
		switch ($model->kind) { // ambiguous model
			case 'encode':
				break;
			default:
				break;
		}
	}

	public function ifCases(string $dynamic, bool $flag): void
	{
		if ($this->kind === 'encode') { // single if
			echo 1;
		}
		if ('encode' === $this->kind) {
			echo 1;
		} elseif ($this->kind === 'decode') {
			echo 2;
		}
		if ($this->kind === 'encode') { // else is not a candidate
			echo 1;
		} else {
			echo 2;
		}
		if ($this->kind === 'encode' || $this->kind === 'decode') {
			echo 1;
		}
		if ($this->kind !== 'encode') { // not equal
			echo 1;
		}
		if (!($this->kind !== 'encode') || $this->kind == 'decode') {
			echo 1;
		}
		if ($this->kind === 'encode' && $flag) { // unknown guard
			echo 1;
		}
		if ($this->kind === 'encode' || $this->kind === $dynamic) { // unknown alternative
			echo 1;
		}
		if (($this->kind === 'encode' && $flag) || $this->kind === 'encode' || $this->kind === 'decode') {
			echo 1;
		}
		if (strtolower($this->kind) === 'encode') { // unsupported condition
			echo 1;
		}
		if ($this->number == '1' || $this->number === 2) {
			echo 1;
		}
		if ($this->number === '1' || $this->number === 2) { // strict if
			echo 1;
		}
		if ($this->mixed === null || $this->mixed === false || $this->mixed === 1) {
			echo 1;
		}
		if (self::$staticKind === 'encode') { // static if
			echo 1;
		}
		if ($this->unrestricted === 'anything') {
			echo 1;
		}
	}

	public function assignments(string $dynamic, bool $flag): void
	{
		$this->kind = 'encode';
		$this->kind = 'invalid'; // invalid assignment
		$this->kind = $dynamic; // unknown assignment
		$this->kind = $flag ? 'encode' : 'decode';
		$this->kind = $flag ? 'encode' : 'invalid'; // partly invalid assignment
		$this->ignoreCase = 'DECODE';
		$this->number = '1'; // strict assignment
		$this->mixed = null;
		[$this->kind] = ['invalid']; // destructuring assignment
		$this->kind .= $dynamic; // compound assignment
		$this->kind[0] = 'x'; // offset assignment
		self::$staticKind = 'invalid'; // static assignment
		$this->kind = 'encode';
		$this->kind .= 'x'; // known compound assignment
		$this->unrestricted = $dynamic;
	}
}

// phpcs:ignore PSR1.Classes.ClassDeclaration.MultipleClasses
class LocalPromotedModel
{
	public function __construct(
		#[AllowedValues(['encode', 'decode'])] // promoted default
		public string $kind = 'invalid',
	) {
		//NOP
	}
}

// phpcs:ignore PSR1.Classes.ClassDeclaration.MultipleClasses
class LocalPromotedValidModel
{
	/** @param 'encode'|'decode' $kind */
	public function __construct(
		#[AllowedValues(['encode', 'decode'])]
		public string $kind = 'encode',
	) {
		//NOP
	}
}

// phpcs:ignore PSR1.Classes.ClassDeclaration.MultipleClasses
class LocalAlternativeModel
{
	#[AllowedValues(['other'])]
	public string $kind = 'other';
}

/**
 * @extends PageLogicBase<ToolBase64Model>
 */
// phpcs:ignore PSR1.Classes.ClassDeclaration.MultipleClasses
abstract class LocalActualModelCases extends PageLogicBase
{
	public function checkModel(): void
	{
		switch ($this->model->kind) { // model property
			case 'encode':
				break;
			default:
				break;
		}
	}
}
