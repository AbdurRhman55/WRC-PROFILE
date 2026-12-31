<?php
/**
 * WRC Website - Dynamic XML Sitemap
 *
 * Served at /sitemap.xml through the .htaccess rewrite. Includes every
 * indexable static page plus active projects, programmes, published news,
 * blog posts and public partner/project galleries. Redirects, 404s, search
 * results and noindex archives are deliberately left out.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if ( !headers_sent() ) {
    header( 'Content-Type: application/xml; charset=UTF-8' );
    header( 'Cache-Control: public, max-age=3600' );
}

$entries = [];

$add = static function ( string $loc, ?string $lastmod = null, string $changefreq = 'weekly', string $priority = '0.6' ) use ( &$entries ): void {
    if ( $loc === '' || isset( $entries[ $loc ] ) ) {
        return;
    }
    $entries[ $loc ] = [
        'loc'        => $loc,
        'lastmod'    => $lastmod,
        'changefreq' => $changefreq,
        'priority'   => $priority,
    ];
};

$fileDate = static function ( string $relative ): ?string {
    $full = SITE_ROOT . '/' . ltrim( $relative, '/' );
    if ( !is_file( $full ) ) {
        return null;
    }
    $time = @filemtime( $full );
    return $time ? gmdate( 'Y-m-d', $time ) : null;
};

$dbDate = static function ( ?string $value ) use ( $fileDate ): ?string {
    $value = trim( (string) $value );
    if ( $value === '' || strpos( $value, '0000-00-00' ) === 0 ) {
        return null;
    }
    $time = strtotime( $value );
    return $time ? gmdate( 'Y-m-d', $time ) : null;
};

// -----------------------------------------------------------------------------
// Static public pages
// -----------------------------------------------------------------------------
$staticPages = [
    ''                                       => [ 'index.php', 'daily', '1.0' ],
    'about/'                                 => [ 'about/index.php', 'monthly', '0.8' ],
    'about/who-we-are.php'                   => [ 'about/who-we-are.php', 'monthly', '0.7' ],
    'about/vision-mission-values.php'        => [ 'about/vision-mission-values.php', 'monthly', '0.7' ],
    'about/history.php'                      => [ 'about/history.php', 'monthly', '0.7' ],
    'about/leadership.php'                   => [ 'about/leadership.php', 'monthly', '0.7' ],
    'about/organizational-structure.php'     => [ 'about/organizational-structure.php', 'monthly', '0.6' ],
    'about/team.php'                         => [ 'about/team.php', 'monthly', '0.6' ],
    'about/policies-compliance.php'          => [ 'about/policies-compliance.php', 'monthly', '0.6' ],
    'about/annual-reports.php'               => [ 'about/annual-reports.php', 'monthly', '0.7' ],
    'our-work/'                              => [ 'our-work/index.php', 'weekly', '0.9' ],
    'projects/'                              => [ 'projects/index.php', 'weekly', '0.9' ],
    'projects/causes.php'                    => [ 'projects/causes.php', 'weekly', '0.7' ],
    'where-we-work/'                         => [ 'where-we-work/index.php', 'monthly', '0.8' ],
    'impact/'                                => [ 'impact/index.php', 'monthly', '0.8' ],
    'news/'                                  => [ 'news/index.php', 'daily', '0.8' ],
    'news/blog.php'                          => [ 'news/blog.php', 'weekly', '0.8' ],
    'news/gallery.php'                       => [ 'news/gallery.php', 'weekly', '0.7' ],
    'get-involved/'                          => [ 'get-involved/index.php', 'monthly', '0.8' ],
    'get-involved/contribute-with-us.php'    => [ 'get-involved/contribute-with-us.php', 'monthly', '0.8' ],
    'contact/'                               => [ 'contact/index.php', 'monthly', '0.8' ],
    'privacy.php'                            => [ 'privacy.php', 'yearly', '0.3' ],
    'terms.php'                              => [ 'terms.php', 'yearly', '0.3' ],
];

foreach ( $staticPages as $path => $meta ) {
    $add( wrcPageUrl( $path ), $fileDate( $meta[ 0 ] ), $meta[ 1 ], $meta[ 2 ] );
}

// -----------------------------------------------------------------------------
// Dynamic pages from the database (each query fails soft to keep the sitemap
// valid even during a partial deploy).
// -----------------------------------------------------------------------------
$projectLastmod = $fileDate( 'projects/index.php' );
$newsLastmod    = $fileDate( 'news/index.php' );

$fetchRows = static function ( array $queries ) use ( $pdo ): array {
    foreach ( $queries as $sql ) {
        try {
            $rows = $pdo->query( $sql )->fetchAll( PDO::FETCH_ASSOC );
            if ( is_array( $rows ) ) {
                return $rows;
            }
        } catch ( Throwable $e ) {
            // Try the next, simpler query (older live schema without updated_at).
        }
    }
    return [];
};

foreach ( $fetchRows( [
    "SELECT slug, updated_at FROM programs
      WHERE is_active = 1 AND slug IS NOT NULL AND slug <> ''
      ORDER BY sort_order ASC",
    "SELECT slug, updated_at FROM programs
      WHERE is_active = 1 AND slug IS NOT NULL AND slug <> ''
      ORDER BY slug ASC",
    "SELECT slug FROM programs
      WHERE is_active = 1 AND slug IS NOT NULL AND slug <> ''
      ORDER BY slug ASC",
] ) as $row ) {
    $add( wrcPageUrl( 'our-work/program.php', [ 'slug' => $row[ 'slug' ] ] ), $dbDate( $row[ 'updated_at' ] ?? null ), 'monthly', '0.8' );
}

foreach ( $fetchRows( [
    "SELECT slug, updated_at FROM projects
      WHERE is_active = 1 AND slug IS NOT NULL AND slug <> ''
      ORDER BY sort_order ASC",
    "SELECT slug, updated_at FROM projects
      WHERE is_active = 1 AND slug IS NOT NULL AND slug <> ''
      ORDER BY slug ASC",
    "SELECT slug FROM projects
      WHERE is_active = 1 AND slug IS NOT NULL AND slug <> ''
      ORDER BY slug ASC",
] ) as $row ) {
    $lastmod = $dbDate( $row[ 'updated_at' ] ?? null ) ?: $projectLastmod;
    $add( wrcPageUrl( 'projects/project-name.php', [ 'slug' => $row[ 'slug' ] ] ), $lastmod, 'monthly', '0.8' );
}

foreach ( $fetchRows( [
    "SELECT slug, category, published_at, updated_at FROM news_articles
      WHERE is_published = 1 AND slug IS NOT NULL AND slug <> ''
      ORDER BY published_at DESC",
    "SELECT slug, category, published_at FROM news_articles
      WHERE is_published = 1 AND slug IS NOT NULL AND slug <> ''
      ORDER BY published_at DESC",
    "SELECT slug, category FROM news_articles
      WHERE is_published = 1 AND slug IS NOT NULL AND slug <> ''
      ORDER BY slug ASC",
] ) as $row ) {
    $lastmod = $dbDate( $row[ 'updated_at' ] ?? null ) ?: $dbDate( $row[ 'published_at' ] ?? null ) ?: $newsLastmod;
    if ( ( $row[ 'category' ] ?? '' ) === 'blog' ) {
        $add( wrcPageUrl( 'news/blog-detail.php', [ 'slug' => $row[ 'slug' ] ] ), $lastmod, 'monthly', '0.7' );
    } else {
        $add( wrcPageUrl( 'news/detail.php', [ 'slug' => $row[ 'slug' ] ] ), $lastmod, 'monthly', '0.7' );
    }
}

// Public partner galleries (only partners that actually have linked projects).
if ( function_exists( 'wrcGalleryPartners' ) ) {
    try {
        foreach ( wrcGalleryPartners() as $partner ) {
            $slug = trim( (string) ( $partner[ 'slug' ] ?? '' ) );
            if ( $slug === '' ) {
                continue;
            }
            $add( wrcPageUrl( 'news/partner.php', [ 'slug' => $slug ] ), null, 'monthly', '0.5' );
        }
    } catch ( Throwable $e ) {
        // Ignore gallery table issues.
    }
}

// Project photo galleries (projects that have published media).
if ( function_exists( 'wrcTableExists' ) ) {
    try {
        if ( wrcTableExists( 'project_media' ) ) {
            $rows = $pdo->query(
                "SELECT DISTINCT pm.project_slug
                   FROM project_media pm
                   JOIN projects p ON p.slug = pm.project_slug AND p.is_active = 1
                  WHERE pm.is_active = 1 AND pm.project_slug IS NOT NULL AND pm.project_slug <> ''"
            )->fetchAll( PDO::FETCH_COLUMN );
            foreach ( $rows as $slug ) {
                $add( wrcPageUrl( 'news/project-gallery.php', [ 'slug' => $slug ] ), null, 'monthly', '0.5' );
            }
        }
    } catch ( Throwable $e ) {
        // Ignore gallery table issues.
    }
}

$xmlEscape = static function ( string $value ): string {
    return htmlspecialchars( $value, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
};

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ( $entries as $entry ) {
    echo "  <url>\n";
    echo '    <loc>' . $xmlEscape( $entry[ 'loc' ] ) . "</loc>\n";
    if ( !empty( $entry[ 'lastmod' ] ) ) {
        echo '    <lastmod>' . $xmlEscape( (string) $entry[ 'lastmod' ] ) . "</lastmod>\n";
    }
    echo '    <changefreq>' . $xmlEscape( $entry[ 'changefreq' ] ) . "</changefreq>\n";
    echo '    <priority>' . $xmlEscape( $entry[ 'priority' ] ) . "</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
