<?php
/** Error page (404 and server errors). @var string $heading @var string $text @var callable $e @var callable $t @var callable $url */
?>
      <h1><?= $e($heading) ?></h1>
      <p class="lead"><?= $e($text) ?></p>
      <p><a class="more" href="<?= $e($url('/')) ?>"><?= $e($t('error.home_link')) ?></a></p>
