<?php
/**
 * One-off content pass: publish the New Year 2027 message on the News page.
 *
 * Runs once, guarded by a site_settings marker and slug check, so later edits
 * or deletions made in the admin dashboard are never overwritten by a deploy.
 *
 * Standalone:  php database/seed_new_year_2027.php
 * Re-run:      DELETE FROM site_settings WHERE setting_key = 'news_new_year_2027_v1';
 */

if ( !isset( $pdo ) || !( $pdo instanceof PDO ) ) {
    require_once dirname( __DIR__ ) . '/includes/config.php';
}

const WRC_NEW_YEAR_2027_MARKER = 'news_new_year_2027_v1';

try {
    $marker = $pdo->prepare( 'SELECT setting_value FROM site_settings WHERE setting_key = ?' );
    $marker->execute( [ WRC_NEW_YEAR_2027_MARKER ] );
    if ( $marker->fetchColumn() === 'done' ) {
        echo "New Year 2027 news post already applied; left untouched.\n";
        return;
    }
} catch ( Throwable $error ) {
    // Older database without site_settings: continue and rely on slug check.
}

$slug          = 'welcoming-2027-renewed-hope-humanity';
$title         = 'Welcoming 2027 with Renewed Hope and a Stronger Commitment to Humanity';
$category      = 'press_release';
$author        = 'Welfare & Relief Committee (WRC)';
$publishedAt   = '2026-12-31';
$featuredImage = 'assets/images/news/happy-new-year-2027.jpg';
$excerpt       = 'Welcoming 2027 with renewed hope and a stronger commitment to humanity. Join WRC in turning hope into action and building a brighter future for communities.';

$content = <<<'HTML'
<p>&#x2728; Welcoming 2027 with renewed hope and a stronger commitment to humanity!</p>

<figure style="margin: 2rem auto; max-width: 640px;">
  <img src="/assets/images/news/happy-new-year-2027.jpg" alt="Happy New Year 2027 – Welfare &amp; Relief Committee (WRC): New Year, Renewed Hope, Stronger Humanity" style="display: block; width: 100%; height: auto; border-radius: 18px; border: 1px solid #e2e8f0; box-shadow: 0 22px 46px -30px rgba(15, 23, 42, 0.7);" loading="lazy" decoding="async">
  <figcaption style="margin-top: 0.7rem; font-size: 0.78rem; line-height: 1.6; letter-spacing: 0.04em; text-transform: uppercase; color: #94a3b8; text-align: center;">Wishing peace, happiness and prosperity in 2027!</figcaption>
</figure>

<p>May this New Year bring opportunities to serve, inspire, and create positive change among communities.</p>

<p>Join WRC in making a difference. Your support, compassion, and participation can help us reach more people, strengthen communities, and build a brighter future. Together, let's turn hope into action!</p>

<h2>Our Focus for 2027</h2>

<ul>
  <li><strong>Education for a Brighter Future</strong></li>
  <li><strong>Humanitarian Aid for Those in Need</strong></li>
  <li><strong>Community Development for a Stronger Society</strong></li>
  <li><strong>Relief Support in Times of Crisis</strong></li>
</ul>

<blockquote>&#x1F91D; Be Part of the Change. Stand with Humanity. Support WRC.</blockquote>

<p><strong>WRC – Together for Humanity.</strong></p>

<p>Learn more about how you can stand with communities across Pakistan by visiting <a href="/get-involved/contribute-with-us.php">Partner With WRC</a>.</p>
HTML;

try {
    $exists = $pdo->prepare( 'SELECT COUNT(*) FROM news_articles WHERE slug = ?' );
    $exists->execute( [ $slug ] );

    if ( (int) $exists->fetchColumn() === 0 ) {
        $insert = $pdo->prepare(
            'INSERT INTO news_articles
                (slug, title, excerpt, content, category, featured_image, author, published_at, is_published)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $insert->execute( [
            $slug,
            $title,
            $excerpt,
            $content,
            $category,
            $featuredImage,
            $author,
            $publishedAt,
        ] );
        echo "New Year 2027 news post published ({$slug}).\n";
    } else {
        echo "New Year 2027 news post already exists ({$slug}); left untouched.\n";
    }

    try {
        $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value, setting_group)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        )->execute( [ WRC_NEW_YEAR_2027_MARKER, 'done', 'news' ] );
    } catch ( Throwable $error ) {
        // Marker storage is optional if site_settings is missing.
    }
} catch ( Throwable $error ) {
    fwrite( STDERR, 'WARNING: could not publish New Year 2027 news post: ' . $error->getMessage() . "\n" );
}
