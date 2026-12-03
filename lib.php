<?php
declare(strict_types=1);

$CONFIG = require __DIR__ . '/config.php';
date_default_timezone_set($CONFIG['timezone'] ?? 'Asia/Tokyo');

// ---------- セッション ----------
function start_session(): void
{
    $lifetime = 60 * 60 * 24 * 30; // スマホで毎回ログインしなくて済むよう30日
    ini_set('session.gc_maxlifetime', (string)$lifetime);
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(): ?string
{
    global $CONFIG;
    $u = $_SESSION['user'] ?? null;
    return in_array($u, $CONFIG['members'], true) ? $u : null;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('不正なリクエストです。ページを再読み込みしてください。');
    }
}

// ---------- 出力ヘルパー ----------
function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** メモ内のURLをリンク化し、改行を<br>に */
function linkify(string $text): string
{
    $escaped = h($text);
    $escaped = preg_replace(
        '~https?://[^\s<>"\']+~u',
        '<a href="$0" target="_blank" rel="noopener noreferrer">$0</a>',
        $escaped
    );
    return nl2br($escaped);
}

function redirect(string $query): never
{
    header('Location: ?' . $query);
    exit;
}

function flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'] = $msg;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function post(string $key, int $max = 2000): string
{
    $v = trim((string)($_POST[$key] ?? ''));
    // mbstring 拡張がないサーバーでも動くよう正規表現で文字数を制限（不正なUTF-8は空にする）
    return preg_match('/^.{0,' . $max . '}/us', $v, $m) ? $m[0] : '';
}

function valid_date(string $d): string
{
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : '';
}

function valid_time(string $t): string
{
    return preg_match('/^\d{2}:\d{2}$/', $t) ? $t : '';
}

function valid_url(string $u): string
{
    return preg_match('~^https?://~i', $u) && filter_var($u, FILTER_VALIDATE_URL) ? $u : '';
}

// ---------- データ保存（JSON + ファイルロック） ----------
function empty_data(): array
{
    return ['next_id' => 1, 'candidates' => [], 'plans' => [], 'todos' => []];
}

function load_data(): array
{
    global $CONFIG;
    $file = $CONFIG['data_file'];
    if (!is_file($file)) {
        return empty_data();
    }
    $fp = fopen($file, 'r');
    flock($fp, LOCK_SH);
    $json = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    $data = json_decode($json ?: '', true);
    return is_array($data) ? $data + empty_data() : empty_data();
}

/**
 * 排他ロックしたままデータを読み込み → $fn で変更 → 書き戻す。
 * 4人が同時に操作しても更新が失われない。
 */
function update_data(callable $fn): void
{
    global $CONFIG;
    $file = $CONFIG['data_file'];
    $dir = dirname($file);
    if (!is_dir($dir)) {
        mkdir($dir, 0770, true);
    }
    $fp = fopen($file, 'c+');
    if (!$fp || !flock($fp, LOCK_EX)) {
        http_response_code(500);
        exit('データファイルを開けません。data/ の書き込み権限を確認してください。');
    }
    $json = stream_get_contents($fp);
    $data = json_decode($json ?: '', true);
    $data = is_array($data) ? $data + empty_data() : empty_data();

    $data = $fn($data);

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function new_id(array &$data): int
{
    return $data['next_id']++;
}

function find_index(array $list, int $id): ?int
{
    foreach ($list as $i => $row) {
        if ((int)$row['id'] === $id) {
            return $i;
        }
    }
    return null;
}
