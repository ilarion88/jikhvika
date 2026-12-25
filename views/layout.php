<?php
/**
 * Shared page frame: head, banner with language switch, tabs, footer.
 * Page content arrives in $content. Optional from the controller:
 *   $title (page name), $description, $nav (active tab), $scripts (the page's own scripts,
 *   loaded after the global js/site.js),
 *   $noindex (true = keep search engines out, for admin pages)
 *
 * @var string $lang  @var string $path  @var string $content  @var array $site
 * @var callable $t  @var callable $e  @var callable $url  @var \App\Helpers\Translator $translator
 */

use App\Helpers\LanguageContext;

$tabs = [
    'home'     => ['/', 'nav.home'],
    'projects' => ['/projects', 'nav.projects'],
    'albums'   => ['/albums', 'nav.albums'],
    'ambebi'   => ['/ambebi', 'nav.ambebi'],
];
$pageTitle = isset($title) && $title !== '' ? $title . ' | ' . $t('site.name') : $t('site.name');
?>
<!doctype html>
<html lang="<?= $e($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $e($pageTitle) ?></title>
  <meta name="description" content="<?= $e($description ?? $t('site.description')) ?>">
<?php if (!empty($noindex)): ?>
  <meta name="robots" content="noindex, nofollow">
<?php endif ?>
<?php foreach (LanguageContext::SUPPORTED as $other): ?>
  <link rel="alternate" hreflang="<?= $e($other) ?>" href="<?= $e($url($path, $other)) ?>">
<?php endforeach ?>
  <link rel="icon" href="/favicon.ico" sizes="16x16 32x32 48x48">
  <link rel="icon" href="/images/edelweiss.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/css/site.css">
</head>
<body>
  <div class="page">
    <header>
      <div class="banner">
        <a class="site-name" href="<?= $e($url('/')) ?>"><?= $e($t('site.name')) ?> <img src="/images/edelweiss.svg" alt="" width="44" height="44"></a>
        <p class="langs">
<?php foreach (LanguageContext::NAMES as $code => $name): ?>
<?php if ($code === $lang): ?>
          <strong><?= $e($name) ?></strong>
<?php else: ?>
          <a href="<?= $e($url($path, $code)) ?>" lang="<?= $e($code) ?>" hreflang="<?= $e($code) ?>"><?= $e($name) ?></a>
<?php endif ?>
<?php endforeach ?>
        </p>
      </div>
      <nav aria-label="<?= $e($t('nav.label')) ?>">
<?php foreach ($tabs as $key => [$tabPath, $label]): ?>
        <a href="<?= $e($url($tabPath)) ?>"<?= ($nav ?? '') === $key ? ' aria-current="page"' : '' ?>><?= $e($t($label)) ?></a>
<?php endforeach ?>
      </nav>
    </header>

    <main>
<?= $content ?>
    </main>

    <footer>
      <div class="foot-info">
        <span><?= $e($t('footer.copyright', ['year' => date('Y')])) ?> · <a href="mailto:<?= $e($site['email']) ?>"><?= $e($t('footer.email')) ?></a></span>
        <span><?= $e($t('footer.updated', ['date' => $translator->date($site['updated'])])) ?></span>
      </div>
      <div class="badges">
<?php foreach ($site['badges'] as $badge): ?>
<?php $img = '<img src="/images/badges/' . $e($badge['src']) . '" alt="' . $e($badge['alt']) . '" width="88" height="31">'; ?>
<?php if (isset($badge['href'])): ?>
        <a href="<?= $e($url($badge['href'])) ?>"<?= isset($badge['title']) ? ' title="' . $e($badge['title']) . '"' : '' ?>><?= $img ?></a>
<?php else: ?>
        <?= $img ?>

<?php endif ?>
<?php endforeach ?>
      </div>
    </footer>
  </div>
  <script id="i18n" type="application/json"><?= json_encode($translator->group('js.'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
  <!-- Global script first, then the page's own ($scripts from the controller) -->
  <script src="/js/site.js"></script>
<?php foreach ($scripts ?? [] as $script): ?>
  <script src="<?= $e($script) ?>"></script>
<?php endforeach ?>
</body>
</html>
