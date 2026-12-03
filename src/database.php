<?php
declare(strict_types=1);

/**
 * SQLite に接続し、テーブルがなければ作成して PDO を返す。
 *
 * マイグレーションツールを使わない小規模アプリなので、接続のたびに schema.sql
 * （CREATE TABLE IF NOT EXISTS のみ）を実行して「初回アクセス時に自動でテーブルができる」ようにしている。
 */
function connectDatabase(string $databasePath): PDO
{
    // 初回は data/ ディレクトリがない（Gitに含めていない）ので作る
    $directory = dirname($databasePath);
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }

    $pdo = new PDO('sqlite:' . $databasePath, null, null, [
        // SQLエラーを例外にする。戻り値チェックの漏れでエラーを見逃さないため
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // 取得結果を ['カラム名' => 値] の連想配列にする（番号付きの重複を含めない）
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
    $pdo->exec($schema);

    return $pdo;
}
