<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Tool;

use PeServer\Core\Mvc\RequestModel\ModelMapping;
use PeServer\Core\Mvc\RequestModel\Validation\AllowedValues;
use PeServer\Core\Mvc\RequestModel\Validation\Required;
use PeServer\Core\Serialization\Converter\TrimStringConverter;

class ToolBase64Model
{
	#region variable

	#[ModelMapping("tool_base64_input", converter: TrimStringConverter::class)]
	#[Required]
	public string $input = "";
	#[ModelMapping("tool_base64_kind", converter: TrimStringConverter::class)]
	#[Required]
	#[AllowedValues(['encode', 'decode'])]
	public string $kind = ""; // @phpstan-ignore allowedValues.assignment
	#[ModelMapping("tool_base64_result", converter: TrimStringConverter::class)]
	public string $result = "";
	#[ModelMapping("has_result", ignore: true)]
	public bool $hasResult = false;

	#endregion
}
