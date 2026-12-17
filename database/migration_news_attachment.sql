-- News attachments: PDF / document files uploaded from the dashboard news form
-- (admin/news-edit.php) and shown as a download link on the public news pages
-- (news/index.php Latest News cards, news/detail.php hero).
-- Applied to the live database 2026-12-17.
ALTER TABLE news_articles ADD COLUMN attachment VARCHAR(500) NULL AFTER featured_image;
