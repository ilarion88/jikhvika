<?php
/** Photo Albums: covers, filled in by ilia-homepage/albums.js from GET /api/albums. @var callable $t @var callable $e */
?>
      <h1><?= $e($t('nav.albums')) ?></h1>
      <p class="lead"><?= $e($t('albums.lead')) ?></p>

      <div class="albums" id="albums" aria-live="polite"><p class="meta"><?= $e($t('js.loading')) ?></p></div>
      <noscript><p><?= $e($t('albums.no_js')) ?></p></noscript>
