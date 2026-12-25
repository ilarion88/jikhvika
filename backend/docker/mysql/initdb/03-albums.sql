-- Photo albums: title and place in Georgian and English, photos with captions.
-- An empty translation falls back to the other language on the site.

SET NAMES utf8mb4;

CREATE TABLE albums (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title_ka        VARCHAR(200) NOT NULL DEFAULT '',
    title_en        VARCHAR(200) NOT NULL DEFAULT '',
    place_ka        VARCHAR(200) NOT NULL DEFAULT '',   -- e.g. "ყაზბეგი, 2025"
    place_en        VARCHAR(200) NOT NULL DEFAULT '',
    cover_photo_id  INT UNSIGNED NULL,                  -- empty = the first photo is the cover
    is_published    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY ix_albums_published (is_published, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE album_photos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    album_id    INT UNSIGNED NOT NULL,
    path        VARCHAR(255) NOT NULL,                  -- "uploads/albums/<random>.jpg"; thumbnail: "<random>_t.jpg"
    caption_ka  VARCHAR(255) NOT NULL DEFAULT '',
    caption_en  VARCHAR(255) NOT NULL DEFAULT '',
    sort_order  INT          NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_album_photos_album (album_id, sort_order),
    CONSTRAINT fk_album_photos_album FOREIGN KEY (album_id) REFERENCES albums (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Deleting the cover photo makes the first photo the cover again
ALTER TABLE albums
    ADD CONSTRAINT fk_albums_cover FOREIGN KEY (cover_photo_id) REFERENCES album_photos (id) ON DELETE SET NULL;
