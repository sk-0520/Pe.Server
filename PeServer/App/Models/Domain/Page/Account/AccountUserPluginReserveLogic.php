<?php

declare(strict_types=1);

namespace PeServer\App\Models\Domain\Page\Account;

use PeServer\App\Models\AppDatabaseCache;
use PeServer\App\Models\AuditLog;
use PeServer\App\Models\Dao\Entities\PluginsEntityDao;
use PeServer\App\Models\Domain\Page\PageLogicBase;
use PeServer\App\Models\Domain\PluginState;
use PeServer\App\Models\Domain\PluginValidator;
use PeServer\App\Models\SessionKey;
use PeServer\Core\Database\IDatabaseContext;
use PeServer\Core\I18n;
use PeServer\Core\Mvc\Logic\LogicCallMode;
use PeServer\Core\Mvc\Logic\LogicParameter;
use PeServer\Core\Mvc\Template\TemplateParameter;
use PeServer\Core\Text;
use PeServer\Core\Throws\InvalidOperationException;
use PeServer\Core\Uuid;

/**
 * @extends PageLogicBase<AccountUserPluginReserveModel>
 */
class AccountUserPluginReserveLogic extends PageLogicBase
{
	public function __construct(LogicParameter $parameter, private AppDatabaseCache $dbCache)
	{
		parent::__construct($parameter);
	}

	#region PageLogicBase

	protected ?string $modelClassName = AccountUserPluginReserveModel::class;
	protected array $validateCallModes = [LogicCallMode::Submit];

	protected function startup(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			$this->model->pluginId = '';
			$this->model->pluginName = '';
		}
	}

	/** @return TemplateParameter<AccountUserPluginReserveModel> */
	public function getViewData(): TemplateParameter
	{
		$parameter = parent::getViewData();
		if (!$parameter->model instanceof AccountUserPluginReserveModel) {
			throw new InvalidOperationException();
		}

		return new TemplateParameter($parameter->httpStatus, $parameter->values, $parameter->errors, $parameter->model);
	}

	protected function validateImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			return;
		}

		$pluginValidator = new PluginValidator($this, $this->validator, $this->environment);
		if ($pluginValidator->isPluginId('account_plugin_reserve_plugin_id', $this->model->pluginId)) {
			$database = $this->openDatabase();
			$pluginValidator->isFreePluginId($database, 'account_plugin_reserve_plugin_id', $this->model->pluginId);
		}
		if ($pluginValidator->isPluginName('account_plugin_reserve_plugin_name', $this->model->pluginName)) {
			$database = $this->openDatabase();
			$pluginValidator->isFreePluginName($database, 'account_plugin_reserve_plugin_name', $this->model->pluginName);
		}
	}

	protected function executeImpl(LogicCallMode $callMode): void
	{
		if ($callMode === LogicCallMode::Initialize) {
			return;
		}

		$userInfo = $this->requireSession(SessionKey::ACCOUNT);

		$params = [
			'user_id' => $userInfo->userId,
			'plugin_id' => Uuid::adjustGuid($this->model->pluginId),
			'plugin_name' => $this->model->pluginName,
		];


		$database = $this->openDatabase();
		$database->transaction(function (IDatabaseContext $context) use ($params) {
			$pluginsEntityDao = new PluginsEntityDao($context);

			$pluginsEntityDao->insertPlugin(
				$params['plugin_id'],
				$params['user_id'],
				$params['plugin_name'],
				$params['plugin_name'],
				PluginState::RESERVED,
				'',
				Text::EMPTY
			);


			$this->writeAuditLogCurrentUser(AuditLog::USER_PLUGIN_RESERVED, ['plugin_id' => $params['plugin_id'], 'plugin_name' => $params['plugin_name']], $context);

			return true;
		});

		$this->result['plugin_id'] = $params['plugin_id'];
		$this->addTemporaryMessage(I18n::message('message/flash/reserved_plugin'));

		$this->dbCache->exportPluginInformation();
	}

	#endregion
}
