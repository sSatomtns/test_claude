<?php
declare(strict_types=1);

// 候補ページの本体。表示だけを行い、DB操作や入力検証はしない。
// 受け取る変数：$categories, $selectedCategory, $candidates, $formInput, $formErrors, $editingId

$isEditing = $editingId !== null;
// 編集中・入力エラー時はフォームを開いた状態で表示する
$isFormOpen = $isEditing || $formErrors !== [];
?>
<details class="card form-card" <?= $isFormOpen ? 'open' : '' ?>>
  <summary><?= $isEditing ? '✏️ 候補を編集' : '＋ 候補を追加' ?></summary>

  <form method="post" action="candidates.php" class="entry-form">
    <input type="hidden" name="csrfToken" value="<?= h(csrfToken()) ?>">
    <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create' ?>">
    <?php if ($isEditing): ?>
      <input type="hidden" name="id" value="<?= (int)$editingId ?>">
    <?php endif; ?>

    <label for="title">名前</label>
    <input id="title" name="title" required maxlength="100"
           placeholder="例：清水寺 / 〇〇旅館 / △△ラーメン" value="<?= h($formInput['title']) ?>">
    <?php if (isset($formErrors['title'])): ?><p class="field-error"><?= h($formErrors['title']) ?></p><?php endif; ?>

    <label for="category">カテゴリ</label>
    <select id="category" name="category">
      <?php foreach ($categories as $category): ?>
        <option value="<?= h($category) ?>" <?= $category === $formInput['category'] ? 'selected' : '' ?>><?= h($category) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (isset($formErrors['category'])): ?><p class="field-error"><?= h($formErrors['category']) ?></p><?php endif; ?>

    <label for="memo">メモ</label>
    <textarea id="memo" name="memo" rows="4" maxlength="2000"
              placeholder="料金・営業時間・おすすめポイント・参考URLなど"><?= h($formInput['memo']) ?></textarea>
    <?php if (isset($formErrors['memo'])): ?><p class="field-error"><?= h($formErrors['memo']) ?></p><?php endif; ?>

    <div class="form-buttons">
      <button type="submit" class="button-primary"><?= $isEditing ? '更新する' : '追加する' ?></button>
      <?php if ($isEditing): ?><a href="candidates.php" class="button">キャンセル</a><?php endif; ?>
    </div>
  </form>
</details>

<nav class="filter-chips" aria-label="カテゴリで絞り込み">
  <a href="candidates.php" class="<?= $selectedCategory === '' ? 'is-current' : '' ?>">すべて</a>
  <?php foreach ($categories as $category): ?>
    <a href="candidates.php?category=<?= urlencode($category) ?>"
       class="<?= $selectedCategory === $category ? 'is-current' : '' ?>"><?= h($category) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($candidates === []): ?>
  <p class="empty-message">まだ候補がありません。行きたい場所を追加しましょう。</p>
<?php endif; ?>

<?php foreach ($candidates as $candidate): ?>
  <article class="card">
    <div class="card-meta">
      <span class="tag"><?= h($candidate['category']) ?></span>
    </div>
    <h2 class="card-title"><?= h($candidate['title']) ?></h2>
    <?php if ($candidate['memo'] !== ''): ?>
      <p class="card-memo"><?= formatMemo($candidate['memo']) ?></p>
    <?php endif; ?>
    <div class="card-actions">
      <a href="candidates.php?edit=<?= (int)$candidate['id'] ?>" class="text-button">編集</a>
      <form method="post" action="candidates.php" onsubmit="return confirm('この候補を削除しますか？');">
        <input type="hidden" name="csrfToken" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int)$candidate['id'] ?>">
        <button type="submit" class="text-button is-danger">削除</button>
      </form>
    </div>
  </article>
<?php endforeach; ?>
