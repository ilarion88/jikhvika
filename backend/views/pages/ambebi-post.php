<?php
/** One Ambebi story, filled in by ilia-homepage/ambebi.js from GET /api/ambebi/{id}. @var int $postId @var string $title @var callable $t @var callable $e @var callable $url */
?>
      <p class="back"><a href="<?= $e($url('/ambebi')) ?>"><?= $e($t('ambebi.back')) ?></a></p>

      <article class="story" id="story" data-id="<?= (int)$postId ?>">
        <h1><?= $e($title) ?></h1>
        <p class="meta" id="story-date"></p>
        <div id="story-body"><p class="meta"><?= $e($t('js.loading')) ?></p></div>
        <div class="story-photos" id="story-photos"></div>
      </article>
      <noscript><p><?= $e($t('ambebi.no_js')) ?></p></noscript>
