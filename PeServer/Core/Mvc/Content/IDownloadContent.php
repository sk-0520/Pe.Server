<?php

declare(strict_types=1);

namespace PeServer\Core\Mvc\Content;


/**
 * ダウンロード用データ。
 */
interface IDownloadContent
{
	#region function

	/**
	 * ファイル名を取得。
	 *
	 * @return non-empty-string
	 */
	public function getFileName(): string;

	#endregion
}
