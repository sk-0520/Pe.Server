<?php

declare(strict_types=1);

namespace PeServerUT\Dev;

use PeServerTest\TestClass;

class AllowedValuesCoverageTest extends TestClass
{
	public function test_phpstan_detects_unhandled_and_unresolvable_candidates(): void
	{
		$root = dirname(__DIR__, 3);
		$phpstan = $root . '/dev/phpstan.phar';
		if (!is_file($phpstan)) {
			$this->markTestSkipped('PHPStan PHAR がありません。');
		}

		$fixture = __DIR__ . '/data/AllowedValuesCases.php';
		$process = proc_open([
			PHP_BINARY,
			$phpstan,
			'analyse',
			'--configuration',
			__DIR__ . '/phpstan.neon',
			'--no-progress',
			'--no-ansi',
			'--error-format=json',
			$fixture,
		], [
			0 => ['pipe', 'r'],
			1 => ['pipe', 'w'],
			2 => ['pipe', 'w'],
		], $pipes, $root);
		$this->assertIsResource($process);
		fclose($pipes[0]);
		$output = stream_get_contents($pipes[1]);
		$errors = stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);
		$status = proc_close($process);

		$this->assertSame(1, $status, $errors . $output);
		$this->assertJson($output, $errors . $output);
		$result = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
		$this->assertSame([], $result['errors']);
		$messages = $result['files'][$fixture]['messages'] ?? [];
		$actual = [];
		foreach ($messages as $message) {
			$actual[] = [$message['line'], $message['identifier'], $message['message']];
		}

		$lines = file($fixture);
		$line = function (string $marker) use ($lines): int {
			foreach ($lines as $index => $text) {
				if (str_contains($text, '// ' . $marker)) {
					return $index + 1;
				}
			}
			$this->fail('テスト対象が見つかりません: ' . $marker);
		};

		$this->assertSame([
			[$line('invalid default'), 'allowedValues.assignment', "AllowedValues の候補外の代入値: ''"],
			[$line('missing switch'), 'allowedValues.missing', "AllowedValues の未処理の候補: 'decode'"],
			[$line('all candidates missing'), 'allowedValues.missing', "AllowedValues の未処理の候補: 'encode', 'decode'"],
			[$line('missing match'), 'allowedValues.missing', "AllowedValues の未処理の候補: 'decode'"],
			[$line('ignore case does not normalize input'), 'allowedValues.missing', "AllowedValues の未処理の候補: 'encode'"],
			[$line('match is strict'), 'allowedValues.missing', 'AllowedValues の未処理の候補: 1'],
			[$line('unknown branch'), 'allowedValues.unresolved', '分岐条件を静的に確定できないため、AllowedValues の網羅性を確認できません。'],
			[$line('unsupported candidate'), 'allowedValues.unresolved', 'AllowedValues の候補を静的に確定できません。'],
			[$line('ambiguous model'), 'allowedValues.unresolved', '対象プロパティのクラスを一意に確定できないため、AllowedValues の網羅性を確認できません。'],
			[$line('single if'), 'allowedValues.missing', "AllowedValues の未処理の候補: 'decode'"],
			[$line('else is not a candidate'), 'allowedValues.missing', "AllowedValues の未処理の候補: 'decode'"],
			[$line('not equal'), 'allowedValues.missing', "AllowedValues の未処理の候補: 'encode'"],
			[$line('unknown guard'), 'allowedValues.unresolved', '分岐条件を静的に確定できないため、AllowedValues の網羅性を確認できません。'],
			[$line('unknown alternative'), 'allowedValues.unresolved', '分岐条件を静的に確定できないため、AllowedValues の網羅性を確認できません。'],
			[$line('unsupported condition'), 'allowedValues.unresolved', '分岐条件を静的に確定できないため、AllowedValues の網羅性を確認できません。'],
			[$line('strict if'), 'allowedValues.missing', 'AllowedValues の未処理の候補: 1'],
			[$line('static if'), 'allowedValues.missing', "AllowedValues の未処理の候補: 'decode'"],
			[$line('invalid assignment'), 'allowedValues.assignment', "AllowedValues の候補外の代入値: 'invalid'"],
			[$line('unknown assignment'), 'allowedValues.unresolved', '代入値を静的に確定できないため、AllowedValues を確認できません。'],
			[$line('partly invalid assignment'), 'allowedValues.assignment', "AllowedValues の候補外の代入値: 'invalid'"],
			[$line('strict assignment'), 'allowedValues.assignment', "AllowedValues の候補外の代入値: '1'"],
			[$line('destructuring assignment'), 'allowedValues.assignment', "AllowedValues の候補外の代入値: 'invalid'"],
			[$line('compound assignment'), 'allowedValues.unresolved', '代入値を静的に確定できないため、AllowedValues を確認できません。'],
			[$line('offset assignment'), 'allowedValues.unresolved', '代入値を静的に確定できないため、AllowedValues を確認できません。'],
			[$line('static assignment'), 'allowedValues.assignment', "AllowedValues の候補外の代入値: 'invalid'"],
			[$line('known compound assignment'), 'allowedValues.assignment', "AllowedValues の候補外の代入値: 'encodex'"],
			[$line('promoted default'), 'allowedValues.assignment', "AllowedValues の候補外の代入値: 'invalid'"],
			[$line('promoted default'), 'allowedValues.unresolved', '代入値を静的に確定できないため、AllowedValues を確認できません。'],
			[$line('model property'), 'allowedValues.missing', "AllowedValues の未処理の候補: 'decode'"],
		], $actual);
	}
}
