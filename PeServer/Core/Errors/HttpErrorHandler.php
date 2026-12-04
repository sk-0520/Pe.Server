<?php

declare(strict_types=1);

namespace PeServer\Core\Errors;

use PeServer\Core\Http\RequestPath;
use PeServer\Core\Log\ILogger;
use PeServer\Core\Text;

class HttpErrorHandler extends ErrorHandler
{
	public function __construct(
		protected RequestPath $requestPath,
		ILogger $logger
	) {
		parent::__construct($logger);
	}

	#region ErrorHandler

	protected function registerImpl(): void
	{
		$isJson = Text::startsWith($this->requestPath->full, 'api/', true) || Text::startsWith($this->requestPath->full, 'ajax/', true);

		$whoops = new \Whoops\Run();
		$handler = $isJson
			? new \Whoops\Handler\JsonResponseHandler()
			: new \Whoops\Handler\PrettyPageHandler();
		if ($handler instanceof \Whoops\Handler\PrettyPageHandler) {
			$handler->setEditor('vscode');
		}
		$whoops->pushHandler($handler);
		$whoops->register();
	}

	#endregion
}
