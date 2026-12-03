<?php
declare(strict_types=1);

// 複数のページで使う小さな関数をまとめたファイル。

/**
 * HTMLに出力する文字列をエスケープする。
 * 利用者が入力した「<script>」などをタグではなく文字として表示させ、XSSを防ぐため。
 */
function h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * メモ用：エスケープしたうえで、URLをリンクにし、改行を <br> にする。
 * 必ず先にエスケープしてからリンク化する（逆順だと入力されたタグが有効になってしまう）。
 */
function formatMemo(string $text): string
{
    $escaped = h($text);
    $linked = preg_replace(
        '~https?://[^\s<>"\']+~u',
        '<a href="$0" target="_blank" rel="noopener noreferrer">$0</a>',
        $escaped
    );
    return nl2br($linked ?? $escaped);
}

/**
 * 文字数を数える。mbstring 拡張がない環境でも動くよう iconv を使う。
 * 不正なUTF-8の場合は false を返す（呼び出し側で入力エラーにする）。
 * iconv_strlen() は不正な文字で Notice を出すため、先に preg_match の u 修飾子で UTF-8 として正しいか判定する。
 */
function textLength(string $text): int|false
{
    if (preg_match('//u', $text) !== 1) {
        return false;
    }
    return iconv_strlen($text, 'UTF-8');
}

/**
 * CSRFトークンを返す（なければ作ってセッションに保存する）。
 * フォームに埋め込み、POST時に同じ値が送られてきたかを確認することで、
 * 他サイトから勝手に送信された更新リクエストを拒否する。
 */
function csrfToken(): string
{
    if (!isset($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrfToken'];
}

/** POSTで送られたCSRFトークンを検証し、一致しなければ処理を止める */
function verifyCsrfToken(): void
{
    $sentToken = $_POST['csrfToken'] ?? '';
    if (!is_string($sentToken) || !hash_equals(csrfToken(), $sentToken)) {
        http_response_code(400);
        exit('不正なリクエストです。ページを再読み込みしてからやり直してください。');
    }
}

/**
 * 別のURLへ移動させて処理を終える。
 * POST処理のあとにリダイレクトすることで、再読み込みで同じ登録が二重に送信されるのを防ぐ（PRGパターン）。
 */
function redirectTo(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** 次のページ表示で1回だけ出すメッセージ（「保存しました」など）をセッションに預ける */
function setFlashMessage(string $message): void
{
    $_SESSION['flashMessage'] = $message;
}

/** 預けたメッセージを取り出して消す（2回目の表示では出さないため） */
function takeFlashMessage(): ?string
{
    $message = $_SESSION['flashMessage'] ?? null;
    unset($_SESSION['flashMessage']);
    return $message;
}

/**
 * テンプレートを表示する。
 * $variables のキーがテンプレート内の変数名になる（['candidates' => ...] → $candidates）。
 * テンプレートに渡すデータをこの配列だけに限定し、どこから来た値かを分かりやすくするため関数にしている。
 */
function render(string $templateName, array $variables): void
{
    extract($variables);
    $contentTemplate = dirname(__DIR__) . '/templates/' . $templateName . '.php';
    require dirname(__DIR__) . '/templates/layout.php';
}
