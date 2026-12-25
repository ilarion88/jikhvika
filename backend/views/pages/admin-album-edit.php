<?php
/**
 * Admin: new album (/admin/albums/new) or edit one (/admin/albums/{id}), run by js/admin/albums/edit.js.
 * @var ?int $albumId @var string $title @var callable $t @var callable $e @var callable $url
 */

use App\Helpers\LanguageContext;
?>
      <div class="adm-head">
        <div>
          <p class="back"><a href="<?= $e($url('/admin/albums')) ?>"><?= $e($t('admin.back_albums')) ?></a></p>
          <h1><?= $e($title) ?></h1>
        </div>
      </div>

      <p class="meta" id="admin-loading"><?= $e($t('js.loading')) ?></p>
      <div id="admin-page" hidden>
        <p class="notice" id="notice" role="status" hidden></p>
        <p class="error" id="error" role="alert" hidden></p>

        <form class="form admin-form" id="album-form" data-id="<?= $albumId ? (int)$albumId : '' ?>" novalidate>
          <div class="lang-columns">
<?php foreach (LanguageContext::NAMES as $code => $name): ?>
            <fieldset lang="<?= $e($code) ?>">
              <legend><?= $e($name) ?></legend>
              <label for="title_<?= $code ?>"><?= $e($t('admin.field_title')) ?></label>
              <input id="title_<?= $code ?>" name="title_<?= $code ?>" maxlength="200">
              <label for="place_<?= $code ?>"><?= $e($t('admin.field_place')) ?></label>
              <input id="place_<?= $code ?>" name="place_<?= $code ?>" maxlength="200">
            </fieldset>
<?php endforeach ?>
          </div>
          <p class="meta"><?= $e($t('admin.lang_hint')) ?></p>

          <label class="check"><input type="checkbox" id="is_published" name="is_published"> <?= $e($t('admin.album_published')) ?></label>

          <div class="form-actions">
            <button class="button" type="submit"><?= $e($t('admin.save')) ?></button>
            <a id="view-link" href="#" hidden><?= $e($t('admin.view_on_site')) ?></a>
          </div>
        </form>

        <p class="meta save-first" id="save-first" hidden><?= $e($t('admin.save_first')) ?></p>

        <section class="admin-section" id="photos-section" hidden>
          <h2><?= $e($t('admin.photos')) ?></h2>
          <p class="meta"><?= $e($t('admin.album_photos_hint')) ?></p>
          <label for="photos-input"><?= $e($t('admin.add_photos')) ?></label>
          <input type="file" id="photos-input" accept="image/jpeg,image/png,image/webp" multiple>
          <p class="meta"><?= $e($t('admin.photo_rules')) ?></p>
          <p class="meta" id="photos-progress" aria-live="polite"></p>
          <div class="admin-photos" id="photos-grid"></div>
        </section>

        <section class="admin-section danger-zone" id="delete-section" hidden>
          <button class="button button-danger" type="button" id="delete-album"><?= $e($t('admin.delete_album')) ?></button>
        </section>
      </div>
      <noscript><p><?= $e($t('admin.no_js')) ?></p></noscript>
