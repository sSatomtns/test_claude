<?php
declare(strict_types=1);

// 候補ページ。
// 役割：リクエストを受け取る → 入力を検証する → Repository でDBを操作する → テンプレートで表示する。
// SQL は CandidateRepository に、HTML は templates/candidates.php に書く。

require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/CandidateRepository.php';

$candidateRepository = new CandidateRepository($pdo);
$categories = $config['categories'];

/**
 * フォーム入力を検証する。
 * ブラウザ側の required や maxlength は利用者が簡単に外せるため、サーバー側で必ず確認する。
 *
 * @return array{0: array{title:string, category:string, memo:string}, 1: array<string,string>}
 *         [整えた入力値, エラーメッセージ（項目名 => メッセージ）]
 */
function validateCandidateInput(array $post, array $categories): array
{
    // 配列が送られてきた場合などに備え、文字列以外は空として扱う
    $input = [
        'title'    => is_string($post['title'] ?? null) ? trim($post['title']) : '',
        'category' => is_string($post['category'] ?? null) ? $post['category'] : '',
        'memo'     => is_string($post['memo'] ?? null) ? trim($post['memo']) : '',
    ];
    $errors = [];

    $titleLength = textLength($input['title']);
    if ($input['title'] === '') {
        $errors['title'] = '名前を入力してください';
    } elseif ($titleLength === false) {
        $errors['title'] = '使用できない文字が含まれています';
    } elseif ($titleLength > 100) {
        $errors['title'] = '名前は100文字以内で入力してください';
    }

    if (!in_array($input['category'], $categories, true)) {
        $errors['category'] = 'カテゴリを選んでください';
    }

    $memoLength = textLength($input['memo']);
    if ($memoLength === false) {
        $errors['memo'] = '使用できない文字が含まれています';
    } elseif ($memoLength > 2000) {
        $errors['memo'] = 'メモは2000文字以内で入力してください';
    }

    return [$input, $errors];
}

/** POST/GET で送られた id を正の整数として取り出す。不正なら null */
function readId(mixed $value): ?int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

// 表示用の初期値（GETで開いたとき、または入力エラーで再表示するときに使う）
$formInput = ['title' => '', 'category' => $categories[0], 'memo' => ''];
$formErrors = [];
$editingId = null;

// ---------- 更新系（POST） ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        [$formInput, $formErrors] = validateCandidateInput($_POST, $categories);
        $editingId = $action === 'update' ? readId($_POST['id'] ?? null) : null;

        if ($action === 'update' && $editingId === null) {
            setFlashMessage('編集対象が見つかりません');
            redirectTo('candidates.php');
        }

        // エラーがなければ保存してリダイレクト。エラーがあれば下の表示処理で入力内容ごと再表示する
        if ($formErrors === []) {
            if ($action === 'create') {
                $candidateRepository->create($formInput['title'], $formInput['category'], $formInput['memo']);
                setFlashMessage('候補を追加しました');
            } elseif ($candidateRepository->update($editingId, $formInput['title'], $formInput['category'], $formInput['memo'])) {
                setFlashMessage('候補を更新しました');
            } else {
                setFlashMessage('編集対象が見つかりません（削除された可能性があります）');
            }
            redirectTo('candidates.php');
        }
    } elseif ($action === 'delete') {
        $id = readId($_POST['id'] ?? null);
        $deleted = $id !== null && $candidateRepository->delete($id);
        setFlashMessage($deleted ? '候補を削除しました' : '削除対象が見つかりません');
        redirectTo('candidates.php');
    } else {
        http_response_code(400);
        exit('不明な操作です');
    }
}

// ---------- 表示（GET、または入力エラー時のPOST） ----------

// 編集リンク（?edit=3）から開いた場合は、その候補の内容をフォームに入れる
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $editingId = readId($_GET['edit']);
    $candidate = $editingId === null ? null : $candidateRepository->findById($editingId);
    if ($candidate === null) {
        setFlashMessage('編集対象が見つかりません');
        redirectTo('candidates.php');
    }
    $formInput = [
        'title'    => $candidate['title'],
        'category' => $candidate['category'],
        'memo'     => $candidate['memo'],
    ];
}

// カテゴリ絞り込み（一覧にないカテゴリが指定されたら全件表示にする）
$selectedCategory = is_string($_GET['category'] ?? null) && in_array($_GET['category'], $categories, true)
    ? $_GET['category']
    : '';

render('candidates', [
    'pageTitle'        => '候補',
    'currentPage'      => 'candidates',
    'tripTitle'        => $config['tripTitle'],
    'categories'       => $categories,
    'selectedCategory' => $selectedCategory,
    'candidates'       => $candidateRepository->findAll($selectedCategory),
    'formInput'        => $formInput,
    'formErrors'       => $formErrors,
    'editingId'        => $editingId,
]);
