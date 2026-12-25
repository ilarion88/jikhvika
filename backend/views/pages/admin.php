<?php
/** Admin dashboard: counts (from GET /api/admin/stats, by js/admin/dashboard.js) and quick actions. @var callable $t @var callable $e @var callable $url */
?>
      <div class="adm-head">
        <h1><?= $e($t('admin.dashboard')) ?></h1>
      </div>

      <p class="meta" id="admin-loading"><?= $e($t('js.loading')) ?></p>
      <div id="admin-page" hidden>
        <p class="error" id="error" role="alert" hidden></p>

        <div class="adm-stats">
          <a class="adm-stat" href="<?= $e($url('/admin/ambebi')) ?>">
            <span class="adm-stat-number" id="stat-published">–</span>
            <span class="adm-stat-label"><?= $e($t('admin.stat_published')) ?></span>
            <span class="adm-stat-sub"><span id="stat-draft">–</span> <?= $e($t('admin.stat_drafts')) ?> · <span id="stat-scheduled">–</span> <?= $e($t('admin.stat_scheduled')) ?></span>
          </a>
          <a class="adm-stat" href="<?= $e($url('/admin/albums')) ?>">
            <span class="adm-stat-number" id="stat-albums">–</span>
            <span class="adm-stat-label"><?= $e($t('admin.stat_albums')) ?></span>
            <span class="adm-stat-sub"><span id="stat-visible">–</span> <?= $e($t('admin.stat_visible')) ?></span>
          </a>
          <div class="adm-stat">
            <span class="adm-stat-number" id="stat-photos">–</span>
            <span class="adm-stat-label"><?= $e($t('admin.stat_photos')) ?></span>
            <span class="adm-stat-sub"><?= $e($t('nav.albums')) ?>: <span id="stat-photos-albums">–</span> · <?= $e($t('nav.ambebi')) ?>: <span id="stat-photos-ambebi">–</span></span>
          </div>
        </div>

        <section class="admin-section">
          <h2><?= $e($t('admin.quick_actions')) ?></h2>
          <div class="adm-actions">
            <div class="adm-action">
              <a class="button" href="<?= $e($url('/admin/ambebi/new')) ?>"><?= $e($t('admin.add_post')) ?></a>
              <p class="meta"><?= $e($t('admin.ambebi_desc')) ?></p>
            </div>
            <div class="adm-action">
              <a class="button" href="<?= $e($url('/admin/albums/new')) ?>"><?= $e($t('admin.add_album')) ?></a>
              <p class="meta"><?= $e($t('admin.albums_desc')) ?></p>
            </div>
          </div>
        </section>
      </div>
      <noscript><p><?= $e($t('admin.no_js')) ?></p></noscript>
