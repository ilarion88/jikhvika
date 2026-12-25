-- Ambebi: news-like posts with text and photos, in Georgian and English.
-- Each translatable text has one column per language (title_ka, title_en). An empty one
-- falls back to the other language on the site.

SET NAMES utf8mb4;

CREATE TABLE posts (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title_ka      VARCHAR(200) NOT NULL DEFAULT '',
    title_en      VARCHAR(200) NOT NULL DEFAULT '',
    body_ka       MEDIUMTEXT   NOT NULL,                -- plain text; a blank line starts a new paragraph
    body_en       MEDIUMTEXT   NOT NULL,
    cover_photo   VARCHAR(255) NULL,                    -- stored path, e.g. "uploads/ambebi/3f2a....jpg"
    is_published  TINYINT(1)   NOT NULL DEFAULT 0,
    published_at  DATETIME     NULL,                    -- shown as the post's date; future = scheduled
    is_deleted    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY ix_posts_published (is_published, is_deleted, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- More photos inside a post, shown after the text in sort_order
CREATE TABLE post_photos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id     INT UNSIGNED NOT NULL,
    path        VARCHAR(255) NOT NULL,
    caption_ka  VARCHAR(255) NOT NULL DEFAULT '',
    caption_en  VARCHAR(255) NOT NULL DEFAULT '',
    sort_order  INT          NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_post_photos_post (post_id, sort_order),
    CONSTRAINT fk_post_photos_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
