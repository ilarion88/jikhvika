<?php
/**
 * One album: every photo as a thumbnail; a click opens it large in a lightbox.
 * Filled in by ilia-homepage/albums.js from GET /api/albums/{id}.
 * @var int $albumId @var string $title @var callable $t @var callable $e @var callable $url
 */
?>
      <p class="back"><a href="<?= $e($url('/albums')) ?>"><?= $e($t('albums.back')) ?></a></p>
      <h1 id="album-title"><?= $e($title) ?></h1>
      <p class="meta" id="album-place"></p>

      <div class="photo-grid" id="photo-grid" data-album="<?= (int)$albumId ?>" aria-live="polite"><p class="meta"><?= $e($t('js.loading')) ?></p></div>

      <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-labelledby="album-title" hidden>
        <div class="lightbox-box">
          <div class="photo-nav">
            <a id="prev" rel="prev"><?= $e($t('js.previous')) ?></a>
            <span id="counter" aria-live="polite"></span>
            <a id="next" rel="next"><?= $e($t('js.next')) ?></a>
          </div>
          <button class="lightbox-close" type="button" id="lightbox-close" aria-label="<?= $e($t('js.close')) ?>" title="<?= $e($t('js.close')) ?>">×</button>
          <figure>
            <img class="frame" id="photo" src="" alt="">
            <figcaption id="caption"></figcaption>
          </figure>
          <p class="meta hint"><?= $e($t('js.arrow_tip')) ?></p>
        </div>
      </div>

      <p id="not-found" hidden><?= $e($t('js.album_not_found')) ?> <a href="<?= $e($url('/albums')) ?>"><?= $e($t('albums.back')) ?></a></p>
      <noscript><p><?= $e($t('albums.no_js')) ?></p></noscript>
