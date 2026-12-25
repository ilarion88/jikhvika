<?php
/** Bar at the top of every logged-in admin page. admin.js fills in the user and runs "Log out". @var callable $t @var callable $e @var callable $url */
?>
      <div class="admin-bar">
        <a href="<?= $e($url('/admin')) ?>"><strong><?= $e($t('admin.title')) ?></strong></a>
        <span class="sep">|</span>
        <a href="<?= $e($url('/admin/ambebi')) ?>"><?= $e($t('nav.ambebi')) ?></a>
        <span class="sep">|</span>
        <a href="<?= $e($url('/admin/albums')) ?>"><?= $e($t('nav.albums')) ?></a>
        <span class="admin-user"><?= $e($t('admin.logged_in_as')) ?> <strong id="admin-user"></strong></span>
        <button class="link-button" type="button" id="logout"><?= $e($t('admin.logout')) ?></button>
      </div>
