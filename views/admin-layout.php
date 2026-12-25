<?php
/**
 * Admin frame, separate from the public site: top bar (brand, view site, language, user, log out),
 * sidebar (Dashboard, Ambebi, Albums) and a wide content area. Styles: public/css/admin.css.
 * Scripts: js/admin/admin.js (global) + the page's own ($scripts).
 * With $bare (the login page) only a centered box is shown.
 * Optional from the controller: $title, $section (active sidebar item), $scripts.
 * js/admin/admin.js fills #admin-user and runs #logout.
 *
 * @var string $lang  @var string $path  @var string $content
 * @var callable $t  @var callable $e  @var callable $url  @var \App\Helpers\Translator $translator
 */

use App\Helpers\LanguageContext;

$menu = [
    'dashboard' => ['/admin', 'admin.dashboard'],
    'ambebi'    => ['/admin/ambebi', 'nav.ambebi'],
    'albums'    => ['/admin/albums', 'nav.albums'],
];
$pageTitle = (isset($title) && $title !== '' ? $title . ' | ' : '') . $t('admin.title') . ' | ' . $t('site.name');
?>
<!doctype html>
<html lang="<?= $e($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $e($pageTitle) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="icon" href="/favicon.ico" sizes="16x16 32x32 48x48">
  <link rel="icon" href="/images/edelweiss.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/css/admin.css">
</head>
<body class="<?= !empty($bare) ? 'adm adm-bare' : 'adm' ?>">
<?php
$langSwitch = function () use ($lang, $path, $url, $e): void {
    echo '<p class="adm-langs">';
    foreach (LanguageContext::NAMES as $code => $name) {
        echo $code === $lang
            ? '<strong>' . $e($name) . '</strong>'
            : '<a href="' . $e($url($path, $code)) . '" lang="' . $e($code) . '" hreflang="' . $e($code) . '">' . $e($name) . '</a>';
    }
    echo '</p>';
};
?>
<?php if (!empty($bare)): ?>
  <div class="adm-bare-top"><?php $langSwitch() ?></div>
  <main class="adm-login">
    <p class="adm-login-brand">
      <img src="/images/edelweiss.svg" alt="" width="36" height="36">
      <span><?= $e($t('admin.title')) ?><small><?= $e($t('site.name')) ?></small></span>
    </p>
    <div class="adm-panel">
<?= $content ?>
    </div>
    <p class="adm-back-to-site"><a href="<?= $e($url('/')) ?>">« <?= $e($t('admin.back_to_site')) ?></a></p>
  </main>
<?php else: ?>
  <header class="adm-top">
    <a class="adm-brand" href="<?= $e($url('/admin')) ?>">
      <img src="/images/edelweiss.svg" alt="" width="26" height="26">
      <span><?= $e($t('admin.title')) ?></span>
      <small><?= $e($t('site.name')) ?></small>
    </a>
    <div class="adm-top-right">
      <a class="adm-view-site" href="<?= $e($url('/')) ?>" target="_blank" rel="noopener"><?= $e($t('admin.view_site')) ?></a>
      <?php $langSwitch() ?>
      <span class="adm-user"><?= $e($t('admin.logged_in_as')) ?> <strong id="admin-user"></strong></span>
      <button class="adm-logout" type="button" id="logout"><?= $e($t('admin.logout')) ?></button>
    </div>
  </header>

  <div class="adm-body">
    <nav class="adm-side" aria-label="<?= $e($t('admin.menu_label')) ?>">
<?php foreach ($menu as $key => [$menuPath, $label]): ?>
      <a href="<?= $e($url($menuPath)) ?>" class="adm-side-<?= $e($key) ?>"<?= ($section ?? '') === $key ? ' aria-current="page"' : '' ?>><?= $e($t($label)) ?></a>
<?php endforeach ?>
    </nav>

    <main class="adm-main">
<?= $content ?>
    </main>
  </div>
<?php endif ?>
  <script id="i18n" type="application/json"><?= json_encode($translator->group('js.'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
  <!-- Admin global script first, then the page's own ($scripts from the controller) -->
  <script src="/js/admin/admin.js"></script>
<?php foreach ($scripts ?? [] as $script): ?>
  <script src="<?= $e($script) ?>"></script>
<?php endforeach ?>
</body>
</html>
