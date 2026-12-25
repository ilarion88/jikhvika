<?php
/** My Projects. @var callable $t @var callable $e */

// TODO: placeholders until Ilia fills in the real projects
$projects = [
    ['[Project one]', '[What it does and why you made it, in a sentence or two.]', '[languages and tools]', 'https://github.com'],
    ['[Project two]', '[What it does and why you made it, in a sentence or two.]', '[languages and tools]', 'https://github.com'],
    ['[Project three]', '[What it does and why you made it, in a sentence or two.]', '[languages and tools]', 'https://github.com'],
];
?>
      <h1><?= $e($t('nav.projects')) ?></h1>
      <p class="lead"><?= $e($t('projects.lead')) ?></p>
<?php foreach ($projects as [$name, $text, $tools, $link]): ?>

      <article class="entry">
        <div class="frame empty screenshot"><?= $e($t('projects.screenshot')) ?></div>
        <div class="entry-text">
          <h2><?= $e($name) ?></h2>
          <p><?= $e($text) ?></p>
          <p class="meta"><?= $e($t('projects.made_with')) ?> <?= $e($tools) ?></p>
          <a class="more" href="<?= $e($link) ?>"><?= $e($t('projects.github')) ?></a>
        </div>
      </article>
<?php endforeach ?>
