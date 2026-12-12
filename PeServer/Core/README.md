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

## モデル

`LogicBase` の派生クラスで `$modelClassName` にモデルのクラスを設定し、
`$validateCallModes` に1つ以上のモードを指定すると、
`run()` 時に `startup()` より先にリクエストが解析される。
型引数 `TModel` にはモデルの型を指定する。
`$validateCallModes` の既定値は空配列で、その場合はモデルを解析しない。
モードが指定されているのに `$modelClassName` が `null` の場合は例外となる。
解析済みモデルは派生クラスから `$this->model` で取得でき、未解析時の取得は例外となる。

`$validateCallModes` に指定したモードでは解析時の検証エラーをロジックに転送し、
エラーがあれば `validateImpl()` と `executeImpl()` を呼び出さない。
モードが1つ以上指定されていれば、現在の呼び出しが指定対象外でも解析とモデルの検証自体は実行される。
`startup()` や検証対象外のモードでは、変換失敗などによりモデルのプロパティが未初期化の場合がある。
検証対象モードでも `startup()` はエラー転送より先に呼ばれるため、同様に注意する。

モデルの値は View 用の `values` に自動転送しない。既存の表示用値の設定方法をそのまま利用し、
型変換に失敗した入力や再表示すべきでない値を含め、画面ごとに扱う。

`#[ModelMapping(ignore: true)]` を指定したプロパティは、リクエストからのマッピングと検証の対象外となる。
属性を省略した public プロパティは、プロパティ名をリクエストのキーとしてマッピングされる。

`#[AllowedValues(['encode', 'decode'])]` は値が候補のいずれかと型も含めて厳密に一致するか検証する。
第2引数 `ignoreCase` は既定で `false`。`true` の場合、文字列同士は `strcasecmp` により
ASCII 英字の大小文字を無視して比較し、非 ASCII 文字の大小文字は区別する。
文字列以外や異なる型の比較は引き続き厳密に行う。
`null` は候補に関係なく検証対象外のため、必須項目には `#[Required]` を併用する。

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
