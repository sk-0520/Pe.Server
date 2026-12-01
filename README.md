![license](https://img.shields.io/github/license/sk-0520/Pe.Server?style=flat)
![GitHub code size in bytes](https://img.shields.io/github/languages/code-size/sk-0520/Pe.Server)

[![Quality Gate Status](https://sonarcloud.io/api/project_badges/measure?project=sk-0520_Pe.Server&metric=alert_status)
![Bugs](https://sonarcloud.io/api/project_badges/measure?project=sk-0520_Pe.Server&metric=bugs)
![Code Smells](https://sonarcloud.io/api/project_badges/measure?project=sk-0520_Pe.Server&metric=code_smells)
![Duplicated Lines (%)](https://sonarcloud.io/api/project_badges/measure?project=sk-0520_Pe.Server&metric=duplicated_lines_density)
](https://sonarcloud.io/summary/new_code?id=sk-0520_Pe.Server)

# Pe サーバー処理系

https://pe.content-type-text.net

可能な限り GAS でやってたけどもう無理なんや。

## PHPStan 抑制メモ

PHPStan 検出を抑制する場合はなるべくコメントを書くように。

説明が面倒 + 頻出するものは以下で記述で抑制する  
※目を慣らすため全て `[...]` で囲う

| コメント | 理由 |
|:-:|:--|
| `TIME` | 対処するには手間がかかる。時間は大事 |
| `INJECT` | DI コンテナ経由で初期化される変数 |
| `DOCTYPE` | ドキュメント的には 0 以上しか受け付けないけど型が int なのでチェックはいるよね系。実際問題コメント指定したデータ以外が入ってくるようなもの(配列とか顕著)。可能な限り UT で通過しておきたいところ |
| `PHP_VERSION` | PHPバージョンとかでなんか挙動が変わった系とかの別に残しててもいいじゃん的な |
| `TYPE_INTERFACE` | 外部の型と合わせるための互換記述 |
| `CODE_READONLY` | 読み取り専用と言いつつあくまでコード上だけの規則 |
| `DEBUG` | デバッグ目的で定数などを変更する可能性がある |

## 開発

### バックエンド

PHP は DevContainer で実行する。

Docker Compose で PHP を実行することは可能だが、開発は DevContainer を想定している。

### Dev Container での Xdebug

`.devcontainer` の構成で VS Code からコンテナーを開き、PHP Debug 拡張機能をコンテナー側で有効にする。`Listen for Xdebug` を開始し、PHP ファイルにブレークポイントを設定してからブラウザーでアクセスする。PHP とデバッグアダプターは同じ `www` コンテナー内で動き、Xdebug は `127.0.0.1:9003` に接続するため、9003 の公開・転送は不要。

php.ini の変更はイメージに組み込まれるため、変更後は **Dev Containers: Rebuild Container** を実行する。接続できない場合は VS Code の拡張機能画面で PHP Debug がコンテナー側で有効か、9003 を他のプロセスが使用していないか確認し、`php --ini` と `php --ri xdebug` で CLI の設定を調べる。Web の設定は Apache の PHP 側でも確認する。VS Code の拡張機能の実行場所を変更した場合は、接続先もデバッグアダプターの実行場所に合わせる。

以下の `dev/compose.yml` を直接起動する経路は別構成で、デバッグアダプターがホストで動く場合は `dev/images/www/fs/usr/local/etc/php/php.ini` の `host.docker.internal` を使用する。ホスト名の解決・接続可否は Docker 環境に依存する。

### Docker Compose でのアプリ起動

devContainer 前提なのであんまり気にする必要なし

* アプリ起動
  * `docker compose up`
  * Web:
    * http://localhost
  * Email
    * http://localhost:8025
    * smtp:1025

### フロントエンド

フロントはローカル端末で実行される。
