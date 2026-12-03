<?php
declare(strict_types=1);

// 行程メモページの本体。表示だけを行う。
// 受け取る変数：$members, $memberFilter, $plans（日付・時刻順）, $formInput, $formErrors, $editingId, $today

$isEditing = $editingId !== null;
$isFormOpen = $isEditing || $formErrors !== [];
// メンバーごとの色分け用に、名前 → 番号（0〜3）の対応表を作る
$memberNumbers = array_flip($members);
// 絞り込み状態を保ったまま一覧に戻るためのURL
$listUrl = 'plans.php' . ($memberFilter === '' ? '' : '?member=' . urlencode($memberFilter));
?>
<details class="card form-card" <?= $isFormOpen ? 'open' : '' ?>>
  <summary><?= $isEditing ? '✏️ 行程を編集' : '＋ 行程を追加' ?></summary>

  <form method="post" action="plans.php" class="entry-form">
    <input type="hidden" name="csrfToken" value="<?= h(csrfToken()) ?>">
    <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create' ?>">
    <input type="hidden" name="memberFilter" value="<?= h($memberFilter) ?>">
    <?php if ($isEditing): ?>
      <input type="hidden" name="id" value="<?= (int)$editingId ?>">
    <?php endif; ?>

    <label for="memberName">だれの予定</label>
    <select id="memberName" name="memberName">
      <?php foreach ($members as $member): ?>
        <option value="<?= h($member) ?>" <?= $member === $formInput['memberName'] ? 'selected' : '' ?>><?= h($member) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($formErrors['memberName'])): ?><p class="field-error"><?= h($formErrors['memberName']) ?></p><?php endif; ?>

    <div class="form-row">
      <div>
        <label for="planDate">日付</label>
        <input id="planDate" type="date" name="planDate" required value="<?= h($formInput['planDate']) ?>">
      </div>
      <div>
        <label for="planTime">時刻（任意）</label>
        <input id="planTime" type="time" name="planTime" value="<?= h($formInput['planTime']) ?>">
      </div>
    </div>
    <?php if (isset($formErrors['planDate'])): ?><p class="field-error"><?= h($formErrors['planDate']) ?></p><?php endif; ?>
    <?php if (isset($formErrors['planTime'])): ?><p class="field-error"><?= h($formErrors['planTime']) ?></p><?php endif; ?>

    <label for="title">予定</label>
    <input id="title" name="title" required maxlength="100"
           placeholder="例：新幹線で京都へ / 自由行動でカフェ巡り" value="<?= h($formInput['title']) ?>">
    <?php if (isset($formErrors['title'])): ?><p class="field-error"><?= h($formErrors['title']) ?></p><?php endif; ?>

    <label for="memo">メモ</label>
    <textarea id="memo" name="memo" rows="3" maxlength="2000"
              placeholder="集合場所・乗る便・持ち物など"><?= h($formInput['memo']) ?></textarea>
    <?php if (isset($formErrors['memo'])): ?><p class="field-error"><?= h($formErrors['memo']) ?></p><?php endif; ?>

    <div class="form-buttons">
      <button type="submit" class="button-primary"><?= $isEditing ? '更新する' : '追加する' ?></button>
      <?php if ($isEditing): ?><a href="<?= h($listUrl) ?>" class="button">キャンセル</a><?php endif; ?>
    </div>
  </form>
</details>

<nav class="filter-chips" aria-label="メンバーで絞り込み">
  <a href="plans.php" class="<?= $memberFilter === '' ? 'is-current' : '' ?>">全員</a>
  <?php foreach ($members as $member): ?>
    <a href="plans.php?member=<?= urlencode($member) ?>"
       class="<?= $memberFilter === $member ? 'is-current' : '' ?>"><?= h($member) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($plans === []): ?>
  <p class="empty-message">行程はまだありません。</p>
<?php endif; ?>

<?php
// $plans は日付順に並んでいるので、日付が変わったところで見出しを出す
$previousDate = null;
foreach ($plans as $plan):
    if ($plan['plan_date'] !== $previousDate):
        $previousDate = $plan['plan_date'];
?>
  <h2 class="date-heading <?= $plan['plan_date'] === $today ? 'is-today' : '' ?>">
    <?= h(formatShortDate($plan['plan_date'])) ?><?= $plan['plan_date'] === $today ? '（今日）' : '' ?>
  </h2>
<?php endif; ?>
  <?php
  // config のメンバーから外れた名前が残っていても表示が崩れないよう、番号がなければ色なしにする
  $memberClass = isset($memberNumbers[$plan['member_name']]) ? 'member-' . $memberNumbers[$plan['member_name']] : '';
  $editUrl = 'plans.php?' . http_build_query(array_filter(['member' => $memberFilter, 'edit' => $plan['id']]));
  ?>
  <article class="card plan-card <?= $memberClass ?>">
    <div class="plan-time"><?= $plan['plan_time'] === '' ? '—' : h($plan['plan_time']) ?></div>
    <div class="plan-body">
      <div class="card-meta"><span class="tag member-tag"><?= h($plan['member_name']) ?></span></div>
      <h3 class="card-title"><?= h($plan['title']) ?></h3>
      <?php if ($plan['memo'] !== ''): ?>
        <p class="card-memo"><?= formatMemo($plan['memo']) ?></p>
      <?php endif; ?>
      <div class="card-actions">
        <a href="<?= h($editUrl) ?>" class="text-button">編集</a>
        <form method="post" action="plans.php" onsubmit="return confirm('この行程を削除しますか？');">
          <input type="hidden" name="csrfToken" value="<?= h(csrfToken()) ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="memberFilter" value="<?= h($memberFilter) ?>">
          <input type="hidden" name="id" value="<?= (int)$plan['id'] ?>">
          <button type="submit" class="text-button is-danger">削除</button>
        </form>
      </div>
    </div>
  </article>
<?php endforeach; ?>
