<?php
/** Admin home: what to manage. @var callable $t @var callable $e @var callable $url */
?>
<?php require __DIR__ . '/../partials/admin-bar.php' ?>
      <h1><?= $e($t('admin.title')) ?></h1>

      <p class="meta" id="admin-loading"><?= $e($t('js.loading')) ?></p>
      <div id="admin-page" hidden>
        <p class="error" id="error" role="alert" hidden></p>
        <p class="lead"><?= $e($t('admin.home_lead')) ?></p>

        <div class="cards admin-cards">
          <section class="card">
            <h2><?= $e($t('nav.ambebi')) ?></h2>
            <div class="card-body">
              <p><?= $e($t('admin.ambebi_desc')) ?></p>
              <a class="more" href="<?= $e($url('/admin/ambebi')) ?>"><?= $e($t('admin.ambebi_title')) ?> »</a>
            </div>
          </section>
          <section class="card">
            <h2><?= $e($t('nav.albums')) ?></h2>
            <div class="card-body">
              <p><?= $e($t('admin.albums_desc')) ?></p>
              <a class="more" href="<?= $e($url('/admin/albums')) ?>"><?= $e($t('admin.albums_title')) ?> »</a>
            </div>
          </section>
        </div>
      </div>
      <noscript><p><?= $e($t('admin.no_js')) ?></p></noscript>
