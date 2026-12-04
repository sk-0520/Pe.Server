<?php

declare(strict_types=1);

namespace PeServer\App\Controllers\Page;

use PeServer\App\Models\Domain\Page\Home\HomeHealthcheckLogic;
use Exception;
use PeServer\App\Controllers\Page\PageControllerBase;
use PeServer\App\Models\Domain\Page\Home\HomeAboutLogic;
use PeServer\App\Models\Domain\Page\Home\HomeApiDocumentLogic;
use PeServer\App\Models\Domain\Page\Home\HomeContactLogic;
use PeServer\App\Models\Domain\Page\Home\HomeIndexLogic;
use PeServer\App\Models\Domain\Page\Home\HomePrivacyLogic;
use PeServer\App\Models\Domain\Page\Home\HomeWildcardLogic;
use PeServer\App\Views\Pages\Home\HomeAboutPage;
use PeServer\App\Views\Pages\Home\HomeApiPage;
use PeServer\App\Views\Pages\Home\HomeContactPage;
use PeServer\App\Views\Pages\Home\HomeHealthcheckPage;
use PeServer\App\Views\Pages\Home\HomeIndexPage;
use PeServer\App\Views\Pages\Home\HomePrivacyPage;
use PeServer\App\Views\Pages\Home\HomeStreamingPage;
use PeServer\Core\Binary;
use PeServer\Core\Http\HttpRequest;
use PeServer\Core\Http\HttpStatus;
use PeServer\Core\Mime;
use PeServer\Core\Mvc\Controller\ControllerArgument;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Result\IActionResult;
use PeServer\Core\Mvc\Template\TemplateParameter;

/**
 * [PAGE] ホームコントローラ。
 */
final class HomeController extends PageControllerBase
{
	public function __construct(ControllerArgument $argument)
	{
		parent::__construct($argument);
	}

	public function index(): IActionResult
	{
		$logic = $this->createLogic(HomeIndexLogic::class);
		$logic->run(LogicCallMode::Initialize);

		return $this->view(HomeIndexPage::class, $logic->getViewData());
	}

	public function privacy(): IActionResult
	{
		$logic = $this->createLogic(HomePrivacyLogic::class);
		$logic->run(LogicCallMode::Initialize);

		return $this->view(HomePrivacyPage::class, $logic->getViewData());
	}

	public function contact_get(): IActionResult
	{
		$logic = $this->createLogic(HomeContactLogic::class);
		$logic->run(LogicCallMode::Initialize);

		return $this->view(HomeContactPage::class, $logic->getViewData());
	}

	public function about(): IActionResult
	{
		$logic = $this->createLogic(HomeAboutLogic::class);
		$logic->run(LogicCallMode::Initialize);

		return $this->view(HomeAboutPage::class, $logic->getViewData());
	}

	public function api(): IActionResult
	{
		$logic = $this->createLogic(HomeApiDocumentLogic::class);
		$logic->run(LogicCallMode::Initialize);

		return $this->view(HomeApiPage::class, $logic->getViewData());
	}

	public function wildcard(): IActionResult
	{
		$logic = $this->createLogic(HomeWildcardLogic::class);
		$logic->run(LogicCallMode::Initialize);

		return $this->data($logic->getContent());
	}

	public function exception(): IActionResult
	{
		throw new Exception();
	}

	public function streaming_html(): IActionResult
	{
		return $this->view(
			HomeStreamingPage::class,
			new TemplateParameter(HttpStatus::OK, [], [])
		);
	}

	public function healthcheck(): IActionResult
	{
		$logic = $this->createLogic(HomeHealthcheckLogic::class);
		$logic->run(LogicCallMode::Initialize);

		return $this->view(
			HomeHealthcheckPage::class,
			$logic->getViewData()
		);
	}
}
