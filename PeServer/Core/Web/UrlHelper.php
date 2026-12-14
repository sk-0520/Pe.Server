<?php

declare(strict_types=1);

namespace PeServer\Core\Web;

use PeServer\Core\Web\IUrlHelper;

class UrlHelper implements IUrlHelper
{
	public function __construct(
		private string $basePath
	) {
		//NOP
	}

	#region function

	public static function none(): self
	{
		return new self('');
	}

	#endregion

	#region IUrlHelper

	/**
	 *
	 * @return string
	 * @phpstan-pure
	 */
	public function getBasePath(): string
	{
		return $this->basePath;
	}

	#endregion
}
