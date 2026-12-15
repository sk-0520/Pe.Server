<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\App\Models\AppDatabaseCache;
use PeServer\App\Models\AuditLog;
use PeServer\App\Models\Dao\Entities\PluginCategoriesEntityDao;
use PeServer\App\Models\Dao\Entities\PluginCategoryMappingsEntityDao;
use PeServer\App\Models\Dao\Entities\PluginsEntityDao;
use PeServer\App\Models\Dao\Entities\PluginUrlsEntityDao;
use PeServer\App\Models\Data\Dto\PluginCategoryDto;
use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\App\Models\Domain\PluginState;
use PeServer\App\Models\Domain\PluginUrlKey;
use PeServer\App\Models\Domain\PluginValidator;
use PeServer\App\Models\SessionKey;
use PeServer\Core\Collections\Arr;
use PeServer\Core\Database\DatabaseTableResult;
use PeServer\Core\Database\IDatabaseContext;
use PeServer\Core\Http\HttpStatus;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\Core\Mvc\Template\TemplateParameter;
use PeServer\Core\Text;
use PeServer\Core\Throws\HttpStatusException;
use PeServer\Core\Throws\InvalidOperationException;
use PeServer\Core\TypeUtility;
use PeServer\Core\Uuid;

/**
 * @extends PageLogicBase<AccountUserPluginModel>
 */
class AccountUserPluginLogic extends PageLogicBase
{
	/**
	 * 新規作成か。
	 *
	 * 編集時は偽になる。
	 *
	 * @var boolean
	 */
	private bool $isRegister;

	/**
	 * プラグインカテゴリ一覧。
	 *
	 * @var PluginCategoryDto[]
	 */
	private array $pluginCategories = [];
	private bool $modelReady = false;

	public function __construct(LogicParameter $parameter, private AppDatabaseCache $dbCache, bool $isRegister)
	{
		parent::__construct($parameter);

		$this->isRegister = $isRegister;
	}

	#region PageLogicBase

	protected ?string $modelClassName = AccountUserPluginModel::class;
	protected array $validateCallModes = [LogicCallMode::Submit];

	/** @return TemplateParameter<AccountUserPluginModel> */
	public function getViewData(): TemplateParameter
	{
		$parameter = parent::getViewData();
		if (!$parameter->model instanceof AccountUserPluginModel) {
			throw new InvalidOperationException();
		}

		return new TemplateParameter($parameter->httpStatus, $parameter->values, $parameter->errors, $parameter->model);
	}

	protected function startup(LogicCallMode $callMode): void
	{
		$this->modelReady = true;
		$this->model->inputPluginId = $this->model->pluginId;
		$this->model->inputPluginName = $this->model->pluginName;
		$this->model->inputState = $this->model->state;
		$database = $this->openDatabase();
		$pluginCategoriesEntityDao = new PluginCategoriesEntityDao($database);
		$this->pluginCategories = $pluginCategoriesEntityDao->selectAllPluginCategories();

		if ($callMode === LogicCallMode::Submit) {
			// カテゴリーIDを含む動的なフィールド名は個別にモデルへ取り込む。
			foreach ($this->pluginCategories as $category) {
				$this->model->selectedCategories[$category->pluginCategoryId] = TypeUtility::parseBoolean(
					$this->getRequest('plugin_category_' . $category->pluginCategoryId)
				);
			}
		}

		if (!$this->isRegister) {
			$pluginId = Uuid::adjustGuid($this->model->routePluginId);
			if ($callMode === LogicCallMode::Initialize) {
				$this->model->pluginId = $pluginId;
				$this->model->fromPluginId = $pluginId;
			} else {
				$fromPluginId = $this->model->fromPluginId;
				// プラグインIDが変更されているので死んでもらう(二つとも合うように加工された場合はもう無理、要求を粛々と処理する)
				if (!Uuid::isEqualGuid($pluginId, $fromPluginId)) {
					throw new HttpStatusException(HttpStatus::BadRequest);
				}
				// プラグインIDとプラグイン名は原本を使用する
				$database = $this->openDatabase();
				$pluginsEntityDao = new PluginsEntityDao($database);
				// ルーティングでこのプラグイン所有者が保証されているのでプラグインIDのみで取得
				$map = $pluginsEntityDao->selectPluginIds($pluginId);
				$this->model->pluginId = $map->fields['plugin_id'];
				$this->model->pluginName = $map->fields['plugin_name'];
				$this->model->state = $map->fields['state'];
			}
		}
	}

	protected function validateImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			return;
		}

		$pluginValidator = new PluginValidator($this, $this->validator, $this->environment);
		if ($this->isRegister) {
			if ($pluginValidator->isPluginId('account_plugin_plugin_id', $this->model->inputPluginId)) {
				$database = $this->openDatabase();
				$pluginValidator->isFreePluginId($database, 'account_plugin_plugin_id', $this->model->inputPluginId);
			}
			if ($pluginValidator->isPluginName('account_plugin_plugin_name', $this->model->inputPluginName)) {
				$database = $this->openDatabase();
				$pluginValidator->isFreePluginName($database, 'account_plugin_plugin_name', $this->model->inputPluginName);
			}
		}

		if ($pluginValidator->isPluginName('account_plugin_plugin_id', $this->model->inputPluginId)) {
			$database = $this->openDatabase();
			$pluginValidator->isFreePluginName($database, 'account_plugin_plugin_id', $this->model->inputPluginId);
		}

		$pluginValidator->isDisplayName('account_plugin_display_name', $this->model->displayName);
		$pluginValidator->isCheckUrl('account_plugin_check_url', $this->model->checkUrl);
		$pluginValidator->isWebsite('account_plugin_lp_url', $this->model->landingUrl);
		$pluginValidator->isWebsite('account_plugin_project_url', $this->model->projectUrl);
		$pluginValidator->isDescription('account_plugin_description', $this->model->description);
		if (!$this->isRegister) {
			$pluginId = Uuid::adjustGuid($this->model->routePluginId);
			$database = $this->openDatabase();
			$pluginsEntityDao = new PluginsEntityDao($database);
			$currentPlugin = $pluginsEntityDao->selectEditPlugin($pluginId);
			// @phpstan-ignore variable.unused
			$currentState = $currentPlugin->fields['state'];
		}
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			if (!$this->isRegister) {
				// 既存データを引っ張ってくる
				$pluginId = $this->model->routePluginId;

				$database = $this->openDatabase();
				$pluginsEntityDao = new PluginsEntityDao($database);
				$pluginUrlsEntityDao = new PluginUrlsEntityDao($database);
				$pluginCategoryMappingsEntityDao = new PluginCategoryMappingsEntityDao($database);

				// ルーティングでこのプラグイン所有者が保証されているのでプラグインIDのみで取得
				$editMap = $pluginsEntityDao->selectEditPlugin($pluginId);
				$this->model->pluginName = $editMap->fields['plugin_name'];
				$this->model->displayName = $editMap->fields['display_name'];
				$this->model->state = $editMap->fields['state'];
				$this->model->description = $editMap->fields['description'];

				$urlMap = $pluginUrlsEntityDao->selectUrls($pluginId);
				$this->model->checkUrl = $urlMap[PluginUrlKey::CHECK] ?? Text::EMPTY;
				$this->model->landingUrl = $urlMap[PluginUrlKey::LANDING] ?? Text::EMPTY;
				$this->model->projectUrl = $urlMap[PluginUrlKey::PROJECT] ?? Text::EMPTY;

				$pluginCategoryMappings = $pluginCategoryMappingsEntityDao->selectPluginCategoriesByPluginId($pluginId);
				$this->model->categoryMappings = $pluginCategoryMappings;
			} else {
				$this->model->state = PluginState::DISABLED;
			}

			return;
		}

		$userInfo = $this->requireSession(SessionKey::ACCOUNT);

		$params = [
			'plugin_id' => $this->isRegister
				? Uuid::adjustGuid($this->model->inputPluginId)
				: Uuid::adjustGuid($this->model->routePluginId),
			'plugin_name' => $this->isRegister
				? $this->model->inputPluginName
				: Text::EMPTY,
			'user_id' => $userInfo->userId,
			'display_name' => $this->model->displayName,
			'state' => $this->model->inputState,
			'urls' => [
				PluginUrlKey::CHECK => $this->model->checkUrl,
				PluginUrlKey::LANDING => $this->model->landingUrl,
				PluginUrlKey::PROJECT => $this->model->projectUrl,
			],
			'description' => $this->model->description,
		];

		$database = $this->openDatabase();
		$database->transaction(function (IDatabaseContext $context) use ($params) {
			$pluginsEntityDao = new PluginsEntityDao($context);
			$pluginUrlsEntityDao = new PluginUrlsEntityDao($context);
			$pluginCategoryMappingsEntityDao = new PluginCategoryMappingsEntityDao($context);

			$pluginState = $params['state'];
			if (!$this->isRegister) {
				$currentPlugin = $pluginsEntityDao->selectEditPlugin($params['plugin_id']);
				if (Text::isNullOrEmpty($params['state'])) {
					$pluginState = $currentPlugin->fields['state'];
				}
			}


			//TODO: $this->pluginCategories とごっちゃになっている可能性あり
			// $pluginCategories = [];
			// foreach ($this->pluginCategories as $category) {
			// 	if (TypeUtility::parseBoolean($this->getRequest('plugin_category_' . $category->pluginCategoryId))) {
			// 		$pluginCategories[] = $category->pluginCategoryId;
			// 	}
			// }

			if ($this->isRegister) {
				$pluginsEntityDao->insertPlugin(
					$params['plugin_id'],
					$params['user_id'],
					$params['plugin_name'],
					$params['display_name'],
					$pluginState,
					$params['description'],
					Text::EMPTY
				);
			} else {
				$pluginsEntityDao->updateEditPlugin(
					$params['plugin_id'],
					$params['user_id'],
					$params['display_name'],
					$pluginState,
					$params['description']
				);
			}

			$pluginUrlsEntityDao->deleteByPluginId($params['plugin_id']);
			$urls = $params['urls'];
			foreach ($urls as $k => $v) {
				$pluginUrlsEntityDao->insertUrl($params['plugin_id'], $k, $v);
			}

			$pluginCategoryMappingsEntityDao->deletePluginCategoryMappings($params['plugin_id']);
			foreach ($this->pluginCategories as $pluginCategory) {
				if ($this->model->selectedCategories[$pluginCategory->pluginCategoryId]) {
					$pluginCategoryMappingsEntityDao->insertPluginCategoryMapping($params['plugin_id'], $pluginCategory->pluginCategoryId);
				}
			}

			if ($this->isRegister) {
				$this->writeAuditLogCurrentUser(AuditLog::USER_PLUGIN_REGISTER, ['plugin_id' => $params['plugin_id'], 'plugin_name' => $params['plugin_name']], $context);
			} else {
				$this->writeAuditLogCurrentUser(AuditLog::USER_PLUGIN_UPDATE, ['plugin_id' => $params['plugin_id']], $context);
			}

			return true;
		});

		$this->result['plugin_id'] = $params['plugin_id'];
		if ($this->isRegister) {
			$this->addTemporaryMessage(I18n::message('message/flash/register_plugin'));
		} else {
			$this->addTemporaryMessage(I18n::message('message/flash/update_plugin'));
		}
		$this->dbCache->exportPluginInformation();
	}

	protected function cleanup(LogicCallMode $callMode): void
	{
		if (!$this->modelReady) {
			return;
		}
		$this->model->categories = $this->pluginCategories;
		$this->model->states = $this->isRegister ? PluginState::getEditableItems() : PluginState::getItems();
		$this->model->editableStates = PluginState::getEditableItems();

		$pluginCategoryIds = array_map(function ($i) {
			return $i->pluginCategoryId;
		}, $this->pluginCategories);
		if ($callMode === LogicCallMode::Submit) {
			$pluginCategories = [];
			foreach ($pluginCategoryIds as $pluginCategoryId) {
				if ($this->model->selectedCategories[$pluginCategoryId] ?? false) {
					$pluginCategories[] = $pluginCategoryId;
				}
			}

			$this->model->categoryMappings = $pluginCategories;
		}
	}

	#endregion
}
