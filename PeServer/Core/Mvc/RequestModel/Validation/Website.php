<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\RequestModel\Validation;

use Attribute;
use Override;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\RequestModel\RequestValidationItem;

/**
 * HTTP または HTTPS の URL か検証する。null は検証をスキップする。
 *
 * @extends ValidateBase<string|null>
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Website extends ValidateBase
{
	#[Override]
	public function validate(mixed $value, string $targetName): RequestValidationItem|null
	{
		if ($value === null) {
			return null;
		}

		$isHttpUrl = str_starts_with($value, 'http://') || str_starts_with($value, 'https://');
		if ($isHttpUrl && filter_var($value, FILTER_VALIDATE_URL) !== false) {
			return null;
		}

		return new RequestValidationItem(I18n::message('request.model.validation.website', [
			'TARGET_NAME' => $targetName,
		]));
	}
}
