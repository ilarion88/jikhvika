<?php

declare(strict_types=1);

// Site-wide settings used by every page (views/layout.php).
return [
    // The date the site last changed ("YYYY-MM-DD"). Change it whenever you change the site.
    // Every footer shows it as "Last updated".
    'updated' => '2026-12-26',

    'email' => 'ilia.tatarashvili@mail.com',

    // 88x31 footer badges, left to right. Images are in ilia-homepage/images/badges/.
    // 'href' is optional: a badge with one becomes a link (a page path, made language-aware).
    'badges' => [
        ['src' => 'edelweiss-powered.svg', 'alt' => 'Edelweiss powered'],
        // ['src' => 'hiking-boots.svg', 'alt' => 'Best viewed in hiking boots'],
        ['src' => 'no-cookies.svg', 'alt' => 'No cookies, no trackers'],
        ['src' => 'link-to-me.svg', 'alt' => 'Ilia: link to me!', 'href' => '/', 'title' => 'Link to my site with this button'],
    ],
];
