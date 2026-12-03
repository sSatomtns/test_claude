<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

start_session();
$members    = $CONFIG['members'];
$categories = $CONFIG['categories'];
$ALL        = '全員';

$tab = $_GET['tab'] ?? 'cand';
if (!in_array($tab, ['cand', 'plan', 'todo'], true)) {
    $tab = 'cand';
}

// ================= POST 処理 =================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    // --- ログイン / ログアウト ---
    if ($action === 'login') {
        $name = (string)($_POST['name'] ?? '');
        if (hash_equals($CONFIG['passcode'], (string)($_POST['passcode'] ?? ''))
            && in_array($name, $members, true)) {
            session_regenerate_id(true);
            $_SESSION['user'] = $name;
            redirect('tab=cand');
        }
        flash('合言葉または名前が違います');
        redirect('');
    }
    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        redirect('');
    }

    $me = current_user();
    if ($me === null) {
        redirect('');
    }
    $id = (int)($_POST['id'] ?? 0);

    switch ($action) {
        // --- 候補 ---
        case 'cand_save':
            $title = post('title', 100);
            if ($title === '') {
                flash('タイトルを入力してください');
                redirect('tab=cand');
            }
            $row = [
                'title'    => $title,
                'url'      => valid_url(post('url', 500)),
                'category' => in_array(post('category'), $categories, true) ? post('category') : end($categories),
                'memo'     => post('memo'),
            ];
            update_data(function ($d) use ($row, $id, $me) {
                $i = $id ? find_index($d['candidates'], $id) : null;
                if ($i !== null) {
                    $d['candidates'][$i] = $row + $d['candidates'][$i];
                } else {
                    $d['candidates'][] = $row + [
                        'id' => new_id($d), 'by' => $me, 'votes' => [],
                        'decided' => false, 'created' => date('c'),
                    ];
                }
                return $d;
            });
            flash($id ? '候補を更新しました' : '候補を追加しました');
            redirect('tab=cand');

        case 'cand_vote':
            update_data(function ($d) use ($id, $me) {
                $i = find_index($d['candidates'], $id);
                if ($i !== null) {
                    $v = $d['candidates'][$i]['votes'];
                    $v = in_array($me, $v, true) ? array_values(array_diff($v, [$me])) : [...$v, $me];
                    $d['candidates'][$i]['votes'] = $v;
                }
                return $d;
            });
            redirect('tab=cand#c' . $id);

        case 'cand_decide':
            update_data(function ($d) use ($id) {
                $i = find_index($d['candidates'], $id);
                if ($i !== null) {
                    $d['candidates'][$i]['decided'] = !$d['candidates'][$i]['decided'];
                }
                return $d;
            });
            redirect('tab=cand#c' . $id);

        case 'cand_delete':
            update_data(function ($d) use ($id) {
                $d['candidates'] = array_values(array_filter($d['candidates'], fn($r) => (int)$r['id'] !== $id));
                return $d;
            });
            flash('候補を削除しました');
            redirect('tab=cand');

        // --- 行程メモ ---
        case 'plan_save':
            $title = post('title', 100);
            $date  = valid_date(post('date'));
            if ($title === '' || $date === '') {
                flash('日付と内容を入力してください');
                redirect('tab=plan');
            }
            $member = post('member');
            $row = [
                'member' => in_array($member, [...$members, $ALL], true) ? $member : $me,
                'date'   => $date,
                'time'   => valid_time(post('time')),
                'title'  => $title,
                'memo'   => post('memo'),
            ];
            update_data(function ($d) use ($row, $id, $me) {
                $i = $id ? find_index($d['plans'], $id) : null;
                if ($i !== null) {
                    $d['plans'][$i] = $row + $d['plans'][$i];
                } else {
                    $d['plans'][] = $row + ['id' => new_id($d), 'by' => $me, 'created' => date('c')];
                }
                return $d;
            });
            flash($id ? '行程を更新しました' : '行程を追加しました');
            redirect('tab=plan&who=' . urlencode($_POST['who'] ?? ''));

        case 'plan_delete':
            update_data(function ($d) use ($id) {
                $d['plans'] = array_values(array_filter($d['plans'], fn($r) => (int)$r['id'] !== $id));
                return $d;
            });
            flash('行程を削除しました');
            redirect('tab=plan&who=' . urlencode($_POST['who'] ?? ''));

        // --- TODO ---
        case 'todo_save':
            $title = post('title', 200);
            if ($title === '') {
                flash('TODOを入力してください');
                redirect('tab=todo');
            }
            $assignee = post('assignee');
            $row = [
                'title'    => $title,
                'assignee' => in_array($assignee, [...$members, $ALL], true) ? $assignee : '',
                'due'      => valid_date(post('due')),
            ];
            update_data(function ($d) use ($row, $id, $me) {
                $i = $id ? find_index($d['todos'], $id) : null;
                if ($i !== null) {
                    $d['todos'][$i] = $row + $d['todos'][$i];
                } else {
                    $d['todos'][] = $row + ['id' => new_id($d), 'done' => false, 'by' => $me, 'created' => date('c')];
                }
                return $d;
            });
            flash($id ? 'TODOを更新しました' : 'TODOを追加しました');
            redirect('tab=todo&f=' . urlencode($_POST['f'] ?? ''));

        case 'todo_toggle':
            update_data(function ($d) use ($id, $me) {
                $i = find_index($d['todos'], $id);
                if ($i !== null) {
                    $done = !$d['todos'][$i]['done'];
                    $d['todos'][$i]['done'] = $done;
                    $d['todos'][$i]['done_by'] = $done ? $me : null;
                }
                return $d;
            });
            redirect('tab=todo&f=' . urlencode($_POST['f'] ?? ''));

        case 'todo_delete':
            update_data(function ($d) use ($id) {
                $d['todos'] = array_values(array_filter($d['todos'], fn($r) => (int)$r['id'] !== $id));
                return $d;
            });
            flash('TODOを削除しました');
            redirect('tab=todo&f=' . urlencode($_POST['f'] ?? ''));
    }
    redirect('tab=' . $tab);
}

// ================= 表示 =================
$me    = current_user();
$msg   = flash();
$data  = $me ? load_data() : empty_data();
$edit  = (int)($_GET['edit'] ?? 0);
$today = date('Y-m-d');
$week  = ['日', '月', '火', '水', '木', '金', '土'];
$fmtDate = fn(string $d) => $d === '' ? '' : date('n/j', strtotime($d)) . '(' . $week[(int)date('w', strtotime($d))] . ')';

function delete_button(string $action, int $id, array $extra = []): string
{
    $html = '<form method="post" class="inline" onsubmit="return confirm(\'削除しますか？\')">' . csrf_field()
        . '<input type="hidden" name="action" value="' . h($action) . '">'
        . '<input type="hidden" name="id" value="' . $id . '">';
    foreach ($extra as $k => $v) {
        $html .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    }
    return $html . '<button class="link danger">削除</button></form>';
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0f766e">
<meta name="apple-mobile-web-app-capable" content="yes">
<title><?= h($CONFIG['trip_title']) ?></title>
<link rel="stylesheet" href="assets/style.css?v=1">
</head>
<body>
<?php if ($msg): ?><div class="toast"><?= h($msg) ?></div><?php endif; ?>

<?php if (!$me): ?>
<!-- ============ ログイン ============ -->
<main class="login">
  <h1>✈️ <?= h($CONFIG['trip_title']) ?></h1>
  <form method="post" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="login">
    <label>あなたは？</label>
    <div class="chips pick">
      <?php foreach ($members as $i => $m): ?>
        <label><input type="radio" name="name" value="<?= h($m) ?>" <?= $i === 0 ? 'required' : '' ?>><span><?= h($m) ?></span></label>
      <?php endforeach; ?>
    </div>
    <label for="pc">合言葉</label>
    <input id="pc" type="password" name="passcode" required autocomplete="current-password">
    <button class="primary">はじめる</button>
  </form>
</main>

<?php else: ?>
<header class="top">
  <h1><?= h($CONFIG['trip_title']) ?></h1>
  <form method="post" class="inline">
    <?= csrf_field() ?><input type="hidden" name="action" value="logout">
    <button class="link light" title="ログアウト"><?= h($me) ?> ⎋</button>
  </form>
</header>

<main>
<?php if ($tab === 'cand'):
    // ============ 候補 ============
    $cat = $_GET['cat'] ?? '';
    $list = array_filter($data['candidates'], fn($c) => $cat === '' || $c['category'] === $cat);
    usort($list, fn($a, $b) => [$b['decided'], count($b['votes']), $b['id']] <=> [$a['decided'], count($a['votes']), $a['id']]);
    $editing = $edit ? ($data['candidates'][find_index($data['candidates'], $edit) ?? -1] ?? null) : null;
?>
  <details class="card form" <?= $editing ? 'open' : '' ?>>
    <summary><?= $editing ? '✏️ 候補を編集' : '＋ 候補を追加' ?></summary>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="cand_save">
      <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
      <input name="title" placeholder="例：〇〇温泉 / △△ラーメン" required maxlength="100" value="<?= h($editing['title'] ?? '') ?>">
      <select name="category">
        <?php foreach ($categories as $c): ?>
          <option <?= ($editing['category'] ?? '') === $c ? 'selected' : '' ?>><?= h($c) ?></option>
        <?php endforeach; ?>
      </select>
      <input name="url" type="url" inputmode="url" placeholder="URL（任意）" value="<?= h($editing['url'] ?? '') ?>">
      <textarea name="memo" rows="3" placeholder="メモ（料金・営業時間・おすすめポイントなど）"><?= h($editing['memo'] ?? '') ?></textarea>
      <div class="row">
        <button class="primary"><?= $editing ? '更新' : '追加' ?></button>
        <?php if ($editing): ?><a class="btn" href="?tab=cand">キャンセル</a><?php endif; ?>
      </div>
    </form>
  </details>

  <nav class="chips filter">
    <a href="?tab=cand" class="<?= $cat === '' ? 'on' : '' ?>">すべて</a>
    <?php foreach ($categories as $c): ?>
      <a href="?tab=cand&cat=<?= urlencode($c) ?>" class="<?= $cat === $c ? 'on' : '' ?>"><?= h($c) ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if (!$list): ?><p class="empty">まだ候補がありません。行きたい場所を追加しよう！</p><?php endif; ?>
  <?php foreach ($list as $c): $voted = in_array($me, $c['votes'], true); ?>
    <article class="card item <?= $c['decided'] ? 'decided' : '' ?>" id="c<?= (int)$c['id'] ?>">
      <div class="meta">
        <span class="tag"><?= h($c['category']) ?></span>
        <?php if ($c['decided']): ?><span class="tag ok">決定</span><?php endif; ?>
        <span class="by"><?= h($c['by']) ?></span>
      </div>
      <h2>
        <?php if ($c['url']): ?><a href="<?= h($c['url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($c['title']) ?> ↗</a>
        <?php else: ?><?= h($c['title']) ?><?php endif; ?>
      </h2>
      <?php if ($c['memo'] !== ''): ?><p class="memo"><?= linkify($c['memo']) ?></p><?php endif; ?>
      <div class="actions">
        <form method="post" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="cand_vote"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="vote <?= $voted ? 'on' : '' ?>">👍 <?= count($c['votes']) ?></button>
        </form>
        <span class="voters"><?= h(implode('・', $c['votes'])) ?></span>
      </div>
      <div class="actions sub">
        <form method="post" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="cand_decide"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="link"><?= $c['decided'] ? '決定を取消' : '決定にする' ?></button>
        </form>
        <a class="link" href="?tab=cand&edit=<?= (int)$c['id'] ?>">編集</a>
        <?= delete_button('cand_delete', (int)$c['id']) ?>
      </div>
    </article>
  <?php endforeach; ?>

<?php elseif ($tab === 'plan'):
    // ============ 行程メモ ============
    $who = $_GET['who'] ?? '';
    if ($who !== '' && !in_array($who, [...$members, $ALL], true)) {
        $who = '';
    }
    // 個人で絞り込んだときも「全員」の予定は表示する
    $list = array_filter($data['plans'], fn($p) => $who === '' || $p['member'] === $who || $p['member'] === $ALL);
    usort($list, fn($a, $b) => [$a['date'], $a['time'] === '' ? '99' : $a['time'], $a['id']] <=> [$b['date'], $b['time'] === '' ? '99' : $b['time'], $b['id']]);
    $byDate = [];
    foreach ($list as $p) {
        $byDate[$p['date']][] = $p;
    }
    $editing = $edit ? ($data['plans'][find_index($data['plans'], $edit) ?? -1] ?? null) : null;
    $lastDate = $list ? end($list)['date'] : $today;
?>
  <details class="card form" <?= $editing ? 'open' : '' ?>>
    <summary><?= $editing ? '✏️ 行程を編集' : '＋ 行程を追加' ?></summary>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="plan_save">
      <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
      <input type="hidden" name="who" value="<?= h($who) ?>">
      <div class="row">
        <input type="date" name="date" required value="<?= h($editing['date'] ?? $lastDate) ?>">
        <input type="time" name="time" value="<?= h($editing['time'] ?? '') ?>">
      </div>
      <select name="member">
        <?php $sel = $editing['member'] ?? $me; foreach ([...$members, $ALL] as $m): ?>
          <option <?= $sel === $m ? 'selected' : '' ?>><?= h($m) ?></option>
        <?php endforeach; ?>
      </select>
      <input name="title" placeholder="例：新幹線で移動 / 自由行動でカフェ" required maxlength="100" value="<?= h($editing['title'] ?? '') ?>">
      <textarea name="memo" rows="3" placeholder="メモ（便名・集合場所・予約番号など）"><?= h($editing['memo'] ?? '') ?></textarea>
      <div class="row">
        <button class="primary"><?= $editing ? '更新' : '追加' ?></button>
        <?php if ($editing): ?><a class="btn" href="?tab=plan&who=<?= urlencode($who) ?>">キャンセル</a><?php endif; ?>
      </div>
    </form>
  </details>

  <nav class="chips filter">
    <a href="?tab=plan" class="<?= $who === '' ? 'on' : '' ?>">みんな</a>
    <?php foreach ($members as $m): ?>
      <a href="?tab=plan&who=<?= urlencode($m) ?>" class="<?= $who === $m ? 'on' : '' ?>"><?= h($m) ?><?= $m === $me ? '(自分)' : '' ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if (!$byDate): ?><p class="empty">行程はまだありません。</p><?php endif; ?>
  <?php foreach ($byDate as $date => $plans): ?>
    <h3 class="day <?= $date === $today ? 'today' : '' ?>"><?= h($fmtDate($date)) ?></h3>
    <?php foreach ($plans as $p): ?>
      <article class="card plan m<?= (int)array_search($p['member'], $members, true) ?> <?= $p['member'] === $ALL ? 'all' : '' ?>">
        <div class="time"><?= h($p['time'] ?: '—') ?></div>
        <div class="body">
          <div class="meta"><span class="tag who"><?= h($p['member']) ?></span></div>
          <h2><?= h($p['title']) ?></h2>
          <?php if ($p['memo'] !== ''): ?><p class="memo"><?= linkify($p['memo']) ?></p><?php endif; ?>
          <div class="actions sub">
            <a class="link" href="?tab=plan&who=<?= urlencode($who) ?>&edit=<?= (int)$p['id'] ?>">編集</a>
            <?= delete_button('plan_delete', (int)$p['id'], ['who' => $who]) ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  <?php endforeach; ?>

<?php else:
    // ============ TODO ============
    $f = $_GET['f'] ?? 'open';
    if (!in_array($f, ['open', 'mine', 'all'], true)) {
        $f = 'open';
    }
    $list = array_filter($data['todos'], fn($t) => match ($f) {
        'open' => !$t['done'],
        'mine' => !$t['done'] && in_array($t['assignee'], [$me, $ALL], true),
        default => true,
    });
    usort($list, fn($a, $b) => [$a['done'], $a['due'] === '' ? '9999' : $a['due'], $a['id']] <=> [$b['done'], $b['due'] === '' ? '9999' : $b['due'], $b['id']]);
    $openCount = count(array_filter($data['todos'], fn($t) => !$t['done']));
    $editing = $edit ? ($data['todos'][find_index($data['todos'], $edit) ?? -1] ?? null) : null;
?>
  <details class="card form" <?= $editing ? 'open' : '' ?>>
    <summary><?= $editing ? '✏️ TODOを編集' : '＋ TODOを追加' ?></summary>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="todo_save">
      <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
      <input type="hidden" name="f" value="<?= h($f) ?>">
      <input name="title" placeholder="例：宿を予約する / レンタカー比較" required maxlength="200" value="<?= h($editing['title'] ?? '') ?>">
      <div class="row">
        <select name="assignee">
          <option value="">担当なし</option>
          <?php $sel = $editing['assignee'] ?? ''; foreach ([...$members, $ALL] as $m): ?>
            <option <?= $sel === $m ? 'selected' : '' ?>><?= h($m) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="date" name="due" value="<?= h($editing['due'] ?? '') ?>" aria-label="期限">
      </div>
      <div class="row">
        <button class="primary"><?= $editing ? '更新' : '追加' ?></button>
        <?php if ($editing): ?><a class="btn" href="?tab=todo&f=<?= h($f) ?>">キャンセル</a><?php endif; ?>
      </div>
    </form>
  </details>

  <nav class="chips filter">
    <a href="?tab=todo&f=open" class="<?= $f === 'open' ? 'on' : '' ?>">未完了 <?= $openCount ?></a>
    <a href="?tab=todo&f=mine" class="<?= $f === 'mine' ? 'on' : '' ?>">自分の担当</a>
    <a href="?tab=todo&f=all" class="<?= $f === 'all' ? 'on' : '' ?>">すべて</a>
  </nav>

  <?php if (!$list): ?><p class="empty">TODOはありません 🎉</p><?php endif; ?>
  <?php foreach ($list as $t): $overdue = !$t['done'] && $t['due'] !== '' && $t['due'] < $today; ?>
    <article class="card todo <?= $t['done'] ? 'done' : '' ?>">
      <form method="post" class="inline">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="todo_toggle"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
        <input type="hidden" name="f" value="<?= h($f) ?>">
        <button class="check" aria-label="完了切替"><?= $t['done'] ? '✔' : '' ?></button>
      </form>
      <div class="body">
        <h2><?= h($t['title']) ?></h2>
        <div class="meta">
          <?php if ($t['assignee'] !== ''): ?><span class="tag who"><?= h($t['assignee']) ?></span><?php endif; ?>
          <?php if ($t['due'] !== ''): ?><span class="tag <?= $overdue ? 'ng' : '' ?>">〆 <?= h($fmtDate($t['due'])) ?></span><?php endif; ?>
          <?php if ($t['done'] && !empty($t['done_by'])): ?><span class="by"><?= h($t['done_by']) ?>が完了</span><?php endif; ?>
        </div>
        <div class="actions sub">
          <a class="link" href="?tab=todo&f=<?= h($f) ?>&edit=<?= (int)$t['id'] ?>">編集</a>
          <?= delete_button('todo_delete', (int)$t['id'], ['f' => $f]) ?>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
<?php endif; ?>
</main>

<nav class="tabs">
  <a href="?tab=cand" class="<?= $tab === 'cand' ? 'on' : '' ?>"><span>📍</span>候補</a>
  <a href="?tab=plan" class="<?= $tab === 'plan' ? 'on' : '' ?>"><span>🗓️</span>行程</a>
  <a href="?tab=todo" class="<?= $tab === 'todo' ? 'on' : '' ?>"><span>✅</span>TODO</a>
</nav>
<?php endif; ?>
</body>
</html>
