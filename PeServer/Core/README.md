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

モデルの値は `getViewData()` 時点で View 用の `values`へ合成する。
既存の `values` に同名キーがある場合はモデル値を優先し、モデルに存在しないキーは既存値を維持する。
モデル合成は `registerParameterKeys()` のキー制限を対象外とし、`#[ModelMapping(ignore: true)]` は合成しない。
未初期化プロパティや型変換に失敗した入力は合成せず、再表示値は既存の `setValue` または `registerParameterKeys`で扱う。

`setValue` は低レベル処理向けに残し、未登録キーの検証と既存の直接設定動作を維持する。
`TemplateParameter::$model` はモデル未対応Logicでは `null` となり、モデル対応処理では解析済みモデルを返す。

`#[ModelMapping(ignore: true)]` を指定したプロパティは、リクエストからのマッピングと検証の対象外となる。
属性を省略した public プロパティは、プロパティ名をリクエストのキーとしてマッピングされる。

`#[AllowedValues(['encode', 'decode'])]` は値が候補のいずれかと型も含めて厳密に一致するか検証する。
第2引数 `ignoreCase` は既定で `false`。`true` の場合、文字列同士は `strcasecmp` により
ASCII 英字の大小文字を無視して比較し、非 ASCII 文字の大小文字は区別する。
文字列以外や異なる型の比較は引き続き厳密に行う。
`null` は候補に関係なく検証対象外のため、必須項目には `#[Required]` を併用する。

PHPStan は `AllowedValues` が付いたプロパティを参照する `switch`・`match`・`if` / `elseif` について、
候補に対応する分岐があるか検査する。単独の `if` も対象とし、`default` や `else` は候補を処理したものとみなさない。
対象クラス・候補や必要な分岐条件を静的に確定できない場合も報告する。`switch` は緩やかに、
`match` は厳密に、`if` は比較演算子に応じて比較する。`ignoreCase: true` でも宣言された候補そのものを照合し、
大小文字の異なる入力や `null` など、実行時に取り得る全値の網羅性は保証しない。
`if` では比較演算、否定、`&&`・`||` などの論理演算を評価し、判定できない条件は未確定として扱う。
意図的に一部だけ分岐する場合は PHPStan の `allowedValues.missing` を抑制できる。

プロパティ宣言の初期値と、コンストラクターのプロパティ昇格を含む代入も検査する。候補外の値は `allowedValues.assignment`、
値を静的に確定できない場合は `allowedValues.unresolved` を報告する。比較には実行時の検証と同じ
厳密比較と `ignoreCase` を適用し、`null` は候補外でも許容する。検証前の初期値など、
意図的に候補外の値を設定する箇所は個別に抑制する。対象はプロパティ名を直接指定した式で、
動的なプロパティ名やリフレクション、リクエストの自動マッピング経由の変更は検査しない。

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
