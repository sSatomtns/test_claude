<?php
declare(strict_types=1);

// 行程メモページ。流れは candidates.php と同じ：
// リクエストを受け取る → 入力を検証する → PlanRepository でDBを操作する → テンプレートで表示する。

require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/PlanRepository.php';

$planRepository = new PlanRepository($pdo);
$members = $config['members'];

/**
 * フォーム入力を検証する。
 *
 * @return array{0: array{memberName:string, planDate:string, planTime:string, title:string, memo:string}, 1: array<string,string>}
 *         [整えた入力値, エラーメッセージ（項目名 => メッセージ）]
 */
function validatePlanInput(array $post, array $members): array
{
    $readString = fn(string $key): string => is_string($post[$key] ?? null) ? trim($post[$key]) : '';
    $input = [
        'memberName' => $readString('memberName'),
        'planDate'   => $readString('planDate'),
        'planTime'   => $readString('planTime'),
        'title'      => $readString('title'),
        'memo'       => $readString('memo'),
    ];
    $errors = [];

    if (!in_array($input['memberName'], $members, true)) {
        $errors['memberName'] = 'メンバーを選んでください';
    }

    if ($input['planDate'] === '') {
        $errors['planDate'] = '日付を入力してください';
    } elseif (!isValidDate($input['planDate'])) {
        $errors['planDate'] = '日付の形式が正しくありません';
    }

    // 時刻は任意。入力された場合だけ形式を確認する
    if ($input['planTime'] !== '' && !isValidTime($input['planTime'])) {
        $errors['planTime'] = '時刻の形式が正しくありません';
    }

    $titleLength = textLength($input['title']);
    if ($input['title'] === '') {
        $errors['title'] = '予定を入力してください';
    } elseif ($titleLength === false) {
        $errors['title'] = '使用できない文字が含まれています';
    } elseif ($titleLength > 100) {
        $errors['title'] = '予定は100文字以内で入力してください';
    }

    $memoLength = textLength($input['memo']);
    if ($memoLength === false) {
        $errors['memo'] = '使用できない文字が含まれています';
    } elseif ($memoLength > 2000) {
        $errors['memo'] = 'メモは2000文字以内で入力してください';
    }

    return [$input, $errors];
}

/**
 * メンバー絞り込みの値を取り出す。メンバー以外の値は「全員表示（空文字）」にする。
 * 保存後に同じ絞り込み状態の一覧へ戻すため、GET と POST の両方で使う。
 */
function readMemberFilter(mixed $value, array $members): string
{
    return is_string($value) && in_array($value, $members, true) ? $value : '';
}

/** 絞り込み状態を保った一覧ページのURL */
function plansUrl(string $memberFilter): string
{
    return 'plans.php' . ($memberFilter === '' ? '' : '?member=' . urlencode($memberFilter));
}

$memberFilter = readMemberFilter($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['memberFilter'] ?? '') : ($_GET['member'] ?? ''), $members);

// 新規追加フォームの初期値。絞り込み中ならそのメンバーを選んだ状態にする
$formInput = [
    'memberName' => $memberFilter !== '' ? $memberFilter : $members[0],
    'planDate'   => '',
    'planTime'   => '',
    'title'      => '',
    'memo'       => '',
];
$formErrors = [];
$editingId = null;

// ---------- 更新系（POST） ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        [$formInput, $formErrors] = validatePlanInput($_POST, $members);
        $editingId = $action === 'update' ? readId($_POST['id'] ?? null) : null;

        if ($action === 'update' && $editingId === null) {
            setFlashMessage('編集対象が見つかりません');
            redirectTo(plansUrl($memberFilter));
        }

        if ($formErrors === []) {
            if ($action === 'create') {
                $planRepository->create(
                    $formInput['memberName'], $formInput['planDate'], $formInput['planTime'],
                    $formInput['title'], $formInput['memo']
                );
                setFlashMessage('行程を追加しました');
            } elseif ($planRepository->update(
                $editingId, $formInput['memberName'], $formInput['planDate'], $formInput['planTime'],
                $formInput['title'], $formInput['memo']
            )) {
                setFlashMessage('行程を更新しました');
            } else {
                setFlashMessage('編集対象が見つかりません（削除された可能性があります）');
            }
            redirectTo(plansUrl($memberFilter));
        }
    } elseif ($action === 'delete') {
        $id = readId($_POST['id'] ?? null);
        $deleted = $id !== null && $planRepository->delete($id);
        setFlashMessage($deleted ? '行程を削除しました' : '削除対象が見つかりません');
        redirectTo(plansUrl($memberFilter));
    } else {
        http_response_code(400);
        exit('不明な操作です');
    }
}

// ---------- 表示（GET、または入力エラー時のPOST） ----------

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $editingId = readId($_GET['edit']);
    $plan = $editingId === null ? null : $planRepository->findById($editingId);
    if ($plan === null) {
        setFlashMessage('編集対象が見つかりません');
        redirectTo(plansUrl($memberFilter));
    }
    // DBのカラム名（snake_case）をフォームの項目名（camelCase）に詰め替える
    $formInput = [
        'memberName' => $plan['member_name'],
        'planDate'   => $plan['plan_date'],
        'planTime'   => $plan['plan_time'],
        'title'      => $plan['title'],
        'memo'       => $plan['memo'],
    ];
}

render('plans', [
    'pageTitle'    => '行程',
    'currentPage'  => 'plans',
    'tripTitle'    => $config['tripTitle'],
    'members'      => $members,
    'memberFilter' => $memberFilter,
    'plans'        => $planRepository->findAll($memberFilter),
    'formInput'    => $formInput,
    'formErrors'   => $formErrors,
    'editingId'    => $editingId,
    'today'        => date('Y-m-d'),
]);
