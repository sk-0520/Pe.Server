# 作業メモ

作業の引き継ぎ事項を記録する。設計方針は[テンプレート移植](./TEMPLATE-MIGRATION.md)、入口と記録方針は[AGENT.md](./AGENT.md)を参照する。記録より現在のコードを優先する。

## 現状（2026-11-06）

* Web画面・HTMLエラー画面は NodeTemplate、メール本文8種類は Node 側の生成へ移行済み。Smarty 本体、アダプター、旧テンプレートは撤去済み。
* `TemplateFactory` は NodeTemplate を生成し、`ViewActionResult` は拡張子を付けずにコンポーネント名を渡す。
* 移行済み画面は正式 URL に一本化済み。移行用の `2` 付き URL・アクションと、右上の識別表示は撤去済み。現行経路は[テンプレート移植](./TEMPLATE-MIGRATION.md#現行ルート)を参照。
* ローカル SMTP トラップでメール8種類を受信確認済み。HTML6種類は HTML4.01 Strict の DOCTYPE、タグの大文字化、空要素の形式を確認した。メールクライアント全般の互換性を保証するものではない。

## 直近の検証

2026-12-21: JSON ツールを React / Monaco に移行し、整形・圧縮はブラウザー内で実行する。PHP の変換処理・Model・POST ルートは撤去。詳細と CDN 依存の残作業は[テンプレート移植](./TEMPLATE-MIGRATION.md#json-ツールの-react-移行2026-12-21)を参照。型チェック、対象 Biome、画面操作の Jest 9件、開発ビルドを確認。ブラウザでは画面・Monaco の読み込みまで確認し、編集操作はブラウザツールのページ参照エラーで未確認。PHP 統合テストはサンドボックスによる Docker 接続拒否で未実行。

2026-12-15: 登録時の認証画像から正解のハッシュを含む `data-hash` を削除し、一時データの欠損・空値とトークン不一致を拒否するよう修正。UT・IT と実 HTTP／Mailpit で不正な回答・再送の拒否と正常送信を確認した。別途、実画像を目視で読み取り、登録メール受信から登録完了・ログイン状態・完了メール受信まで確認した。4桁の画像認証は OCR や総当たりへの十分な対策を保証しない。

2026-12-15: Account 画面の入力・表示データを Model に移行。動的なプラグインカテゴリー項目は Logic で読み取り Model に格納する。Account 統合テスト、関連単体テスト、Tool の回帰テストと PHPStan を実行済み。登録フローは HTTP と Mailpit を使い、登録メール受信から URL 遷移、登録完了・ログイン画面表示、完了メール受信まで確認済み。認証画像の値はローカル一時ストアから取得したため、画像の読み取り自体は未検証。

2026-12-15: 実 HTTP と Mailpit で Account の登録・ログイン／ログアウト、プロフィール・パスワード・メール変更、API キー、プラグイン予約／登録／編集、監査ログを確認。入力エラー再表示とメール変更の旧・新アドレスへの通知も確認し、監査ログは49件の JSON と50件の ZIP を検証した。認証画像の値は上記同様に取得した。

2026-11-05 の Smarty 撤去後、単体テスト31件・106 assertions、Home・Management・AccountSignup・AccountFamily・Password の統合テスト114件・776 assertions、PHPStan 全体が成功した。

## 未解決・確認時の注意

* 2026-12-15: CSRF 不正時の応答・防御を後日確認する。開発環境でログイン済みのプロフィール編集 POST から CSRF トークンを除いたところ、更新は拒否され名前も変更されなかったが、HTTP 500 の Whoops 画面が返った。[CsrfMiddleware](../PeServer/Core/Mvc/Middleware/CsrfMiddleware.php) は HTTP 421 を指定し、[MiddlewareResult](../PeServer/Core/Mvc/Middleware/MiddlewareResult.php) が例外を送出する。開発環境では [HttpErrorHandler](../PeServer/Core/Errors/HttpErrorHandler.php) が Whoops を登録する。本番環境の応答・実効性や他の不正トークン条件は未検証。後日、拒否と更新処理の非実行を各環境で確認し、意図する HTTP ステータスやエラー処理を検討・修正する。
* 2026-12-13: PHP 8.5 対応時、継承プロパティに `#[Override]` を追加する。プロパティへの適用は [PHP 8.5 以降](https://www.php.net/manual/en/class.override.php)で可能。
* 2026-12-01: Dev Container の Xdebug は、コンテナー再ビルド後の Apache 経由を含め、VS Code UI でのブレークポイント停止まで確認済み。設定と利用手順は [README](../README.md#dev-container-での-xdebug) を参照。
* 初回ログイン時に一度発生した匿名セッションの前提条件エラーは原因未確定。URL整理で解消したとは扱わない。
* Streaming の実ブラウザ動作は未確認。画面・API の統合テストも、統合基盤がミドルウェアを省略するため、認証・CSRF の実効性確認とは区別する。
* テンプレートの型設計と再調査条件は[テンプレート移植](./TEMPLATE-MIGRATION.md#属性型の判断)を参照。
* 2026-12-15: Issue #34 の調査で、GHAビルド時およびサーバー側のPHAR生成は採用しない。viでの変数変更や小規模修正を優先するため、デプロイ処理だけを外部 `executeUpdate.php` に分離する案を候補として保留。実装時は相対パスではなく `__DIR__ . '/executeUpdate.php'` を固定し、デプロイ依存クラスの事前ロードを検討する。AST単独の依存網羅は動的ロードやDIを拾えないため補助に留める。
