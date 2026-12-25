<?php
/** Admin: list of albums, filled in by admin-albums.js. @var callable $t @var callable $e @var callable $url */
?>
<?php require __DIR__ . '/../partials/admin-bar.php' ?>
      <h1><?= $e($t('admin.albums_title')) ?></h1>

      <p class="meta" id="admin-loading"><?= $e($t('js.loading')) ?></p>
      <div id="admin-page" hidden>
        <p class="notice" id="notice" role="status" hidden></p>
        <p class="error" id="error" role="alert" hidden></p>
        <p><a class="button" href="<?= $e($url('/admin/albums/new')) ?>"><?= $e($t('admin.add_album')) ?></a></p>

        <table class="admin-table" id="albums-table" hidden>
          <thead>
            <tr>
              <th scope="col" class="col-thumb"></th>
              <th scope="col"><?= $e($t('admin.col_title')) ?></th>
              <th scope="col"><?= $e($t('admin.col_status')) ?></th>
              <th scope="col"><?= $e($t('admin.col_photos')) ?></th>
              <th scope="col"></th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
        <p class="meta" id="albums-empty" hidden><?= $e($t('js.admin_no_albums')) ?></p>
      </div>
      <noscript><p><?= $e($t('admin.no_js')) ?></p></noscript>
