<?php
/** Home: portrait, intro and three cards. @var callable $t @var callable $e @var callable $url */

$cards = [
    ['nav.projects', '/projects', '/images/card-projects.jpg', 'home.projects_text', 'home.projects_link'],
    ['nav.albums', '/albums', '/images/card-albums.jpg', 'home.albums_text', 'home.albums_link'],
    ['nav.ambebi', '/ambebi', '/images/card-hiking.jpg', 'home.ambebi_text', 'home.ambebi_link'],
];
?>
      <div class="intro">
        <img class="frame portrait" src="/images/my-photo.jpg" alt="<?= $e($t('home.photo_alt')) ?>">
        <div class="intro-text">
          <h1><?= $e($t('home.greeting')) ?></h1>
          <p><?= $e($t('home.intro')) ?></p>
        </div>
      </div>

      <div class="cards">
<?php foreach ($cards as [$heading, $href, $image, $text, $link]): ?>
        <section class="card">
          <h2><?= $e($t($heading)) ?></h2>
          <div class="card-body">
            <a href="<?= $e($url($href)) ?>" tabindex="-1" aria-hidden="true"><img class="frame" src="<?= $e($image) ?>" alt=""></a>
            <p><?= $e($t($text)) ?></p>
            <a class="more" href="<?= $e($url($href)) ?>"><?= $e($t($link)) ?></a>
          </div>
        </section>
<?php endforeach ?>
      </div>
