<?php
declare(strict_types=1);

// 全ページの先頭で読み込む共通の初期化処理。
// ここを通ったあと、各ページでは $config（設定）と $pdo（DB接続）が使える。

$config = require dirname(__DIR__) . '/config/config.php';

date_default_timezone_set($config['timezone']);

// 本番でエラー詳細（ファイルパスやSQL）を利用者に見せないため、debug のときだけ画面表示する。
// 表示しない場合もエラーログには記録される。
ini_set('display_errors', $config['debug'] ? '1' : '0');
error_reporting(E_ALL);

// セッションは CSRF トークンや「保存しました」等のメッセージを、次のリクエストへ引き継ぐために使う。
session_set_cookie_params([
    'httponly' => true,   // JavaScript から Cookie を読めないようにする
    'samesite' => 'Lax',  // 他サイトからの POST に Cookie を付けない（CSRF 対策の補助）
]);
session_start();

require __DIR__ . '/helpers.php';
require __DIR__ . '/database.php';

$pdo = connectDatabase($config['databasePath']);
