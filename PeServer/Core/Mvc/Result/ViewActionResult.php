<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\Result;

use PeServer\Core\Http\ContentType;
use PeServer\Core\Http\HttpResponse;
use PeServer\Core\IO\Directory;
use PeServer\Core\IO\Path;
use PeServer\Core\Mime;
use PeServer\Core\Mvc\Result\IActionResult;
use PeServer\Core\Mvc\Template\ITemplateFactory;
use PeServer\Core\Mvc\Template\TemplateOptions;
use PeServer\Core\Mvc\Template\TemplateParameter;
use PeServer\Core\ProgramContext;
use PeServer\Core\Web\IUrlHelper;
use PeServer\Core\Web\WebSecurity;

/**
 * 結果操作: View。
 */
readonly class ViewActionResult implements IActionResult
{
	/** @var TemplateParameter<object|null> */
	protected TemplateParameter $templateParameter;

	/**
	 * 生成。
	 *
	 * @param non-empty-string $templateBaseName
	 * @param non-empty-string $actionName
	 * @param TemplateParameter<object|null> $templateParameter
	 * @param array<non-empty-string,string[]> $headers
	 */
	public function __construct(
		protected string $templateBaseName,
		protected string $actionName,
		TemplateParameter $templateParameter,
		protected array $headers,
		protected ProgramContext $programContext,
		protected ITemplateFactory $templateFactory,
		protected IUrlHelper $urlHelper,
		protected WebSecurity $webSecurity
	) {
		$this->templateParameter = $templateParameter;
	}

	#region IActionResult

	public function createResponse(): HttpResponse
	{
		$response = new HttpResponse();

		$response->status = $this->templateParameter->httpStatus;

		foreach ($this->headers as $name => $headers) {
			$response->header->setValues($name, $headers);
		}
		if (!$response->header->existsHeader(ContentType::NAME)) {
			$response->header->addValue(ContentType::NAME, Mime::HTML);
		}

		$options = new TemplateOptions(
			__DIR__ . '/../../template',
			'',
			$this->programContext,
			$this->urlHelper,
			$this->webSecurity,
			Path::combine(Directory::getTemporaryDirectory(), 'PeServer-Core', 'template')
		);
		$template = $this->templateFactory->createTemplate($options);

		$response->content = $template->build($this->actionName, $this->templateParameter);

		return $response;
	}

	#endregion
}
