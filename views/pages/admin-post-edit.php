<?php
/**
 * Admin: new story (/admin/ambebi/new) or edit one (/admin/ambebi/{id}), run by js/admin/ambebi/edit.js.
 * @var ?int $postId @var string $title @var callable $t @var callable $e @var callable $url
 */

use App\Helpers\LanguageContext;
?>
      <div class="adm-head">
        <div>
          <p class="back"><a href="<?= $e($url('/admin/ambebi')) ?>"><?= $e($t('admin.back_posts')) ?></a></p>
          <h1><?= $e($title) ?></h1>
        </div>
      </div>

      <p class="meta" id="admin-loading"><?= $e($t('js.loading')) ?></p>
      <div id="admin-page" hidden>
        <p class="notice" id="notice" role="status" hidden></p>
        <p class="error" id="error" role="alert" hidden></p>

        <form class="form admin-form" id="post-form" data-id="<?= $postId ? (int)$postId : '' ?>" novalidate>
          <div class="lang-columns">
<?php foreach (LanguageContext::NAMES as $code => $name): ?>
            <fieldset lang="<?= $e($code) ?>">
              <legend><?= $e($name) ?></legend>
              <label for="title_<?= $code ?>"><?= $e($t('admin.field_title')) ?></label>
              <input id="title_<?= $code ?>" name="title_<?= $code ?>" maxlength="200">
              <label for="body_<?= $code ?>"><?= $e($t('admin.field_body')) ?></label>
              <textarea id="body_<?= $code ?>" name="body_<?= $code ?>" rows="12"></textarea>
            </fieldset>
<?php endforeach ?>
          </div>
          <p class="meta"><?= $e($t('admin.body_hint')) ?> <?= $e($t('admin.lang_hint')) ?></p>

          <label class="check"><input type="checkbox" id="is_published" name="is_published"> <?= $e($t('admin.published')) ?></label>

          <label for="published_at"><?= $e($t('admin.field_date')) ?></label>
          <input type="datetime-local" id="published_at" name="published_at" class="short">
          <p class="meta"><?= $e($t('admin.date_hint')) ?></p>

          <div class="form-actions">
            <button class="button" type="submit"><?= $e($t('admin.save')) ?></button>
            <a id="view-link" href="#" hidden><?= $e($t('admin.view_on_site')) ?></a>
          </div>
        </form>

        <p class="meta save-first" id="save-first" hidden><?= $e($t('admin.save_first')) ?></p>

        <section class="admin-section" id="cover-section" hidden>
          <h2><?= $e($t('admin.cover')) ?></h2>
          <p class="meta"><?= $e($t('admin.cover_hint')) ?></p>
          <div id="cover-preview"></div>
          <label for="cover-input"><?= $e($t('admin.upload_cover')) ?></label>
          <input type="file" id="cover-input" accept="image/jpeg,image/png,image/webp">
          <p class="meta"><?= $e($t('admin.photo_rules')) ?></p>
          <p class="meta" id="cover-progress" aria-live="polite"></p>
          <button class="button button-small" type="button" id="remove-cover" hidden><?= $e($t('admin.remove_cover')) ?></button>
        </section>

        <section class="admin-section" id="photos-section" hidden>
          <h2><?= $e($t('admin.photos')) ?></h2>
          <p class="meta"><?= $e($t('admin.post_photos_hint')) ?></p>
          <label for="photos-input"><?= $e($t('admin.add_photos')) ?></label>
          <input type="file" id="photos-input" accept="image/jpeg,image/png,image/webp" multiple>
          <p class="meta"><?= $e($t('admin.photo_rules')) ?></p>
          <p class="meta" id="photos-progress" aria-live="polite"></p>
          <div class="admin-photos" id="photos-grid"></div>
        </section>

        <section class="admin-section danger-zone" id="delete-section" hidden>
          <button class="button button-danger" type="button" id="delete-post"><?= $e($t('admin.delete_post')) ?></button>
        </section>
      </div>
      <noscript><p><?= $e($t('admin.no_js')) ?></p></noscript>
