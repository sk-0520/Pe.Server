# PeServer\Core

Webアプリのコア部分。

## 指針

* PHPの関数とかをラップして再利用する
  * PHP関数がエラー戻り値(false)を返すようなものは例外をぶん投げる
  * 同じような処理でもラップするのです
* Webアプリ簡易ライブラリとして位置するつくり
  * composer は使用しない
    * お勉強もかねている
  * `PeServer\App` は `PeServer\Core` に依存しており、その逆はない

## リクエストモデル

`LogicBase` の派生クラスは `getModelClass()` でモデルクラスを返すと、
`run()` 時に `startup()` より先にリクエストが解析される。既定の `null` では解析しない。
`getModel(モデルクラス::class)` で解析済みモデルを取得できる。

`$validateCallModes` に指定したモードでは解析時の検証エラーをロジックに転送し、
エラーがあれば `validateImpl()` と `executeImpl()` を呼び出さない。既定値は空配列で、
エラーを転送しないモードでも解析とモデルの検証自体は実行される。
`startup()` や検証対象外のモードでは、変換失敗などによりモデルのプロパティが未初期化の場合がある。
検証対象モードでも `startup()` はエラー転送より先に呼ばれるため、同様に注意する。

モデルの値は View 用の `values` に自動転送しない。既存の表示用値の設定方法をそのまま利用し、
型変換に失敗した入力や再表示すべきでない値を含め、画面ごとに扱う。
## ライセンス

### Core

* WTFPL

### 依存ライブラリ

* PHP
  * `highlight.php`
    * BSD 3-Clause License
    * https://github.com/scrivo/highlight.php
  * `PHPMailer`
    * LGPL 2.1
    * https://github.com/PHPMailer/PHPMailer/
  * `php-markdown`
    * https://michelf.ca/projects/php-markdown/
  * `whoops`
    * MIT
    * https://github.com/filp/whoops
* font
  * `migmix`
    * IPAフォントライセンスv1.0
    * https://mix-mplus-ipa.osdn.jp/migmix/
