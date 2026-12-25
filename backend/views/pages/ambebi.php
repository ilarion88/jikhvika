<?php
/** Ambebi list, filled in by ilia-homepage/ambebi.js from GET /api/ambebi. @var callable $t @var callable $e */
?>
      <h1><?= $e($t('nav.ambebi')) ?></h1>
      <p class="lead"><?= $e($t('ambebi.lead')) ?></p>

      <div id="stories" aria-live="polite"><p class="meta"><?= $e($t('js.loading')) ?></p></div>
      <div class="pager" id="pager" hidden></div>
      <noscript><p><?= $e($t('ambebi.no_js')) ?></p></noscript>
