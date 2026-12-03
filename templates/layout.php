<?php
declare(strict_types=1);

// 全ページ共通の枠（ヘッダー・メッセージ・下部タブ）。
// render() から呼ばれ、$pageTitle, $tripTitle, $currentPage, $contentTemplate を受け取る。

$flashMessage = takeFlashMessage();
// 下部タブ。TODOページを作ったらここに追加する
$tabs = [
    'candidates' => ['url' => 'candidates.php', 'icon' => '📍', 'label' => '候補'],
    'plans'      => ['url' => 'plans.php', 'icon' => '🗓️', 'label' => '行程'],
];
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0f766e">
<title><?= h($pageTitle) ?> | <?= h($tripTitle) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="app-header">
  <h1><?= h($tripTitle) ?></h1>
</header>

<?php if ($flashMessage !== null): ?>
  <div class="flash-message" role="status"><?= h($flashMessage) ?></div>
<?php endif; ?>

<main class="app-main">
  <?php require $contentTemplate; ?>
</main>

<nav class="tab-bar">
  <?php foreach ($tabs as $tabKey => $tab): ?>
    <a href="<?= h($tab['url']) ?>" class="<?= $tabKey === $currentPage ? 'is-current' : '' ?>">
      <span class="tab-icon"><?= $tab['icon'] ?></span><?= h($tab['label']) ?>
    </a>
  <?php endforeach; ?>
</nav>
</body>
</html>
