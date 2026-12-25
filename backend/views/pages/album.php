<?php
/** One album's photo viewer, filled in by ilia-homepage/albums.js from GET /api/albums/{id}. @var int $albumId @var string $title @var callable $t @var callable $e @var callable $url */
?>
      <p class="back"><a href="<?= $e($url('/albums')) ?>"><?= $e($t('albums.back')) ?></a></p>
      <h1 id="album-title"><?= $e($title) ?></h1>
      <p class="meta" id="album-place"></p>

      <div class="viewer" id="viewer" data-album="<?= (int)$albumId ?>" hidden>
        <div class="photo-nav">
          <a id="prev" rel="prev"><?= $e($t('js.previous')) ?></a>
          <span id="counter" aria-live="polite"></span>
          <a id="next" rel="next"><?= $e($t('js.next')) ?></a>
        </div>
        <figure>
          <img class="frame" id="photo" src="" alt="">
          <figcaption id="caption"></figcaption>
        </figure>
        <p class="meta hint"><?= $e($t('js.arrow_tip')) ?></p>
      </div>

      <p id="not-found" hidden><?= $e($t('js.album_not_found')) ?> <a href="<?= $e($url('/albums')) ?>"><?= $e($t('albums.back')) ?></a></p>
      <noscript><p><?= $e($t('albums.no_js')) ?></p></noscript>
