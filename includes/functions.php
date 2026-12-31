<?php
/**
* WRC Website - Helper Functions
* Utility functions for data handling, sanitization, and rendering
*/

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// SANITIZATION
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

function sanitize( ?string $input ): string {
    if ( $input === null ) return '';
    return htmlspecialchars( trim( $input ), ENT_QUOTES, 'UTF-8' );
}

function sanitizeArray( array $input ): array {
    return array_map( 'sanitize', $input );
}

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// DATABASE HELPERS
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

/**
* Return the web path of this project, regardless of whether it is deployed
* at the domain root or inside a subdirectory.
*/

function siteBaseUrl(): string {
    static $baseUrl = null;

    if ( $baseUrl !== null ) {
        return $baseUrl;
    }

    $scriptFilename = realpath( $_SERVER[ 'SCRIPT_FILENAME' ] ?? '' );
    $siteRoot = realpath( SITE_ROOT );
    $scriptName = str_replace( '\\', '/', $_SERVER[ 'SCRIPT_NAME' ] ?? '' );

    if ( $scriptFilename !== false && $siteRoot !== false && $scriptName !== '' ) {
        $scriptFilename = rtrim( str_replace( '\\', '/', $scriptFilename ), '/' );
        $siteRoot = rtrim( str_replace( '\\', '/', $siteRoot ), '/' );
        $relativeScript = ltrim( substr( $scriptFilename, strlen( $siteRoot ) ), '/' );

        if ( $relativeScript !== '' && strpos( $scriptFilename, $siteRoot . '/' ) === 0 ) {
            $scriptDirectory = rtrim( str_replace( '\\', '/', dirname( $scriptName ) ), '/' );
            $relativeDirectory = dirname( $relativeScript );
            $relativeDirectory = $relativeDirectory === '.' ? '' : str_replace( '\\', '/', $relativeDirectory );

            if ( $relativeDirectory !== '' && substr( $scriptDirectory, -strlen( '/' . $relativeDirectory ) ) === '/' . $relativeDirectory ) {
                $scriptDirectory = substr( $scriptDirectory, 0, -strlen( '/' . $relativeDirectory ) );
            }

            $baseUrl = rtrim( $scriptDirectory, '/' ) . '/';
            return $baseUrl === '/' ? '/' : $baseUrl;
        }
    }

    $baseUrl = '/';
    return $baseUrl;
}

/** Build an app-root-relative URL from a stored project-relative path. */

function siteUrl( string $path = '' ): string {
    $path = trim( $path );
    if ( $path === '' ) {
        return siteBaseUrl();
    }

    if ( preg_match( '~^(?:https?:)?//|^(?:data|blob):~i', $path ) ) {
        return $path;
    }

    return siteBaseUrl() . ltrim( $path, '/' );
}

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// SEO / CANONICAL URLS
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

/**
 * Canonical public origin.
 *
 * Production is always https://wrc.org.pk so http://, www. and the Hostinger
 * preview hostname all collapse onto one host. Local development keeps the
 * host/scheme the request actually arrived on.
 */
function siteOrigin(): string {
    static $origin = null;
    if ( $origin !== null ) {
        return $origin;
    }

    $host = strtolower( trim( (string) ( $_SERVER[ 'HTTP_HOST' ] ?? '' ) ) );
    $hostName = (string) preg_replace( '/:\d+$/', '', $host );

    if ( $hostName === 'wrc.org.pk' || $hostName === 'www.wrc.org.pk' ) {
        return $origin = 'https://wrc.org.pk';
    }

    $isHttps = ( !empty( $_SERVER[ 'HTTPS' ] ) && strtolower( (string) $_SERVER[ 'HTTPS' ] ) !== 'off' )
        || strtolower( (string) ( $_SERVER[ 'HTTP_X_FORWARDED_PROTO' ] ?? '' ) ) === 'https';
    $scheme = $isHttps ? 'https' : 'http';

    return $origin = $scheme . '://' . ( $host !== '' ? $host : 'localhost' );
}

/**
 * Build a canonical absolute URL for this installation.
 *
 * @param string               $path  App-relative path, e.g. "news/blog.php".
 * @param array<string,scalar> $query Query parameters for dynamic pages.
 */
function wrcPageUrl( string $path = '', array $query = [] ): string {
    $url = siteOrigin() . siteBaseUrl() . ltrim( $path, '/' );

    if ( $query ) {
        $query = array_filter( $query, static function ( $value ): bool {
            return $value !== null && $value !== '';
        } );
        if ( $query ) {
            $url .= '?' . http_build_query( $query );
        }
    }

    return $url;
}

/**
 * Turn a stored/site-relative image path into an absolute URL for og:image
 * and JSON-LD. External URLs are left untouched.
 */
function wrcAbsoluteUrl( string $path ): string {
    $path = trim( $path );
    // Drop an optional admin focal-point suffix ("photo.jpg#35-70").
    $path = (string) preg_replace( '/#\d{1,3}-\d{1,3}$/', '', $path );

    if ( $path === '' ) {
        return siteOrigin() . '/assets/images/hero.jpg';
    }
    if ( preg_match( '~^(?:https?:)?//~i', $path ) ) {
        return strpos( $path, '//' ) === 0 ? 'https:' . $path : $path;
    }
    if ( preg_match( '~^(?:data|blob):~i', $path ) ) {
        return $path;
    }

    return siteOrigin() . '/' . ltrim( $path, '/' );
}

/**
 * Canonical URL for the current request when a page has not overridden it.
 * `/index.php` collapses to the directory URL, query strings are dropped and
 * the production host is forced through siteOrigin().
 */
function wrcCurrentCanonicalUrl(): string {
    $path = (string) ( parse_url( (string) ( $_SERVER[ 'REQUEST_URI' ] ?? '/' ), PHP_URL_PATH ) ?: '/' );
    $path = (string) preg_replace( '~/index\.php$~i', '/', $path );
    if ( $path === '' ) {
        $path = '/';
    }
    if ( $path[ 0 ] !== '/' ) {
        $path = '/' . $path;
    }

    return siteOrigin() . $path;
}

/**
 * Render the branded 404 page with a real 404 status and noindex header.
 * Never returns.
 */
function wrcNotFound(): void {
    if ( !headers_sent() ) {
        http_response_code( 404 );
        header( 'X-Robots-Tag: noindex, follow', true );
    }
    require SITE_ROOT . '/404.php';
    exit;
}

/**
 * Legacy public paths that used to exist before the PHP migration, mapped to
 * their current canonical URLs. Keep this list in sync with the 301 rules in
 * the root .htaccess (CMS fields sometimes still store the old links).
 *
 * @return array<string,string> path without leading slash => canonical path
 */
function wrcLegacyRedirectMap(): array {
    static $map = null;
    if ( $map !== null ) {
        return $map;
    }

    $map = [
        'about.html'                           => '/about/',
        'contact.html'                         => '/contact/',
        'get-involved.html'                    => '/get-involved/',
        'impact.html'                          => '/impact/',
        'news.html'                            => '/news/',
        'our-work.html'                        => '/our-work/',
        'projects.html'                        => '/projects/',
        'where-we-work.html'                   => '/where-we-work/',
        'donate.html'                          => '/get-involved/contribute-with-us.php',
        'contribute-with-us.html'              => '/get-involved/contribute-with-us.php',
        'causes.html'                          => '/projects/causes.php',
        'procurement.html'                     => '/about/policies-compliance.php',
        'resources'                            => '/about/annual-reports.php',
        'resources/'                           => '/about/annual-reports.php',
        'resources.html'                       => '/about/annual-reports.php',
        'resources/index.php'                  => '/about/annual-reports.php',
        'privacy.html'                         => '/privacy.php',
        'terms.html'                           => '/terms.php',
        'about/annual-reports.html'            => '/about/annual-reports.php',
        'about/history.html'                   => '/about/history.php',
        'about/leadership.html'                => '/about/leadership.php',
        'about/organizational-structure.html'  => '/about/organizational-structure.php',
        'about/policies-compliance.html'       => '/about/policies-compliance.php',
        'about/team.html'                      => '/about/team.php',
        'about/vision-mission-values.html'     => '/about/vision-mission-values.php',
        'about/who-we-are.html'                => '/about/who-we-are.php',
        'our-work/climate-resilience.html'     => '/our-work/program.php?slug=climate-resilience',
        'our-work/disaster-risk-reduction.html'=> '/our-work/program.php?slug=disaster-risk-reduction',
        'our-work/education.html'              => '/our-work/program.php?slug=education',
        'our-work/emergency-response.html'     => '/our-work/program.php?slug=emergency-response',
        'our-work/food-security.html'          => '/our-work/program.php?slug=food-security',
        'our-work/health.html'                 => '/our-work/program.php?slug=health',
        'our-work/livelihood.html'             => '/our-work/program.php?slug=livelihood',
        'our-work/nutrition.html'              => '/our-work/program.php?slug=nutrition',
        'our-work/wash.html'                   => '/our-work/program.php?slug=wash',
        'projects/causes.html'                 => '/projects/causes.php',
        'projects/project-name.html'           => '/projects/',
        'get-involved/contribute-with-us.html' => '/get-involved/contribute-with-us.php',
    ];

    return $map;
}

/**
 * Normalise one internal URL to its canonical form. Returns null when the URL
 * is external, an anchor/scheme link, or already canonical.
 */
function wrcNormalizeInternalHref( string $href ): ?string {
    $original = trim( $href );
    if ( $original === '' || $original[0] === '#' ) {
        return null;
    }
    if ( preg_match( '~^(?:mailto|tel|javascript|data|blob|sms|whatsapp):~i', $original ) ) {
        return null;
    }

    $url      = $original;
    $fragment = '';
    $hashPos  = strpos( $url, '#' );
    if ( $hashPos !== false ) {
        $fragment = substr( $url, $hashPos );
        $url      = substr( $url, 0, $hashPos );
    }
    $query   = '';
    $queryPos = strpos( $url, '?' );
    if ( $queryPos !== false ) {
        $query = substr( $url, $queryPos );
        $url   = substr( $url, 0, $queryPos );
    }

    $prefix = '';
    if ( preg_match( '~^https?://(?:www\.)?wrc\.org\.pk(?=/|$)~i', $url, $m ) ) {
        $prefix = 'https://wrc.org.pk';
        $url    = substr( $url, strlen( $m[0] ) );
        if ( $url === '' ) {
            $url = '/';
        }
    } elseif ( str_starts_with( $url, '//' ) || preg_match( '~^[a-z][a-z0-9+.-]*:~i', $url ) ) {
        // Protocol-relative or another host/scheme: leave untouched.
        return null;
    }

    if ( $url === '' || $url === '.' || $url === './' ) {
        return null;
    }

    $path = $url;
    if ( str_contains( $path, '..' ) ) {
        return null;
    }
    if ( $path[0] !== '/' ) {
        $path = '/' . $path;
    }
    $lookupKey = strtolower( ltrim( $path, '/' ) );

    $map     = wrcLegacyRedirectMap();
    $newPath = null;
    if ( isset( $map[ $lookupKey ] ) ) {
        $newPath = $map[ $lookupKey ];
    } elseif ( preg_match( '~^/(?:(.+)/)?index\.(?:php|html)$~i', $path, $idx ) ) {
        $dir     = trim( (string) ( $idx[1] ?? '' ), '/' );
        $newPath = $dir === '' ? '/' : '/' . $dir . '/';
    }

    if ( $newPath === null ) {
        return null;
    }

    // Keep a query string only when the target does not already define one.
    $targetQuery = '';
    $qPos        = strpos( $newPath, '?' );
    if ( $qPos !== false ) {
        $targetQuery = substr( $newPath, $qPos );
        $newPath     = substr( $newPath, 0, $qPos );
    }
    if ( $targetQuery !== '' && $query !== '' ) {
        $finalQuery = $targetQuery . '&' . ltrim( $query, '?' );
    } else {
        $finalQuery = $targetQuery !== '' ? $targetQuery : $query;
    }

    return $prefix . $newPath . $finalQuery . $fragment;
}

/**
 * Rewrite legacy internal hrefs in rendered public HTML (CMS-managed buttons
 * and older content still point at /about/index.php or /contact/index.html).
 */
function wrcNormalizeHtmlLinks( string $html ): string {
    if ( $html === '' || stripos( $html, 'href' ) === false ) {
        return $html;
    }

    $out = preg_replace_callback(
        '/\bhref\s*=\s*(["\'])(.*?)\1/is',
        static function ( array $m ): string {
            $raw     = $m[2];
            $decoded = html_entity_decode( $raw, ENT_QUOTES, 'UTF-8' );
            $fixed   = wrcNormalizeInternalHref( $decoded );
            if ( $fixed === null ) {
                return $m[0];
            }
            return 'href=' . $m[1] . htmlspecialchars( $fixed, ENT_QUOTES, 'UTF-8' ) . $m[1];
        },
        $html
    );

    return $out !== null ? $out : $html;
}

/**
* Get a single setting value from site_settings
*/

function getSetting( string $key, string $default = '' ): string {
    global $pdo;
    static $cache = [];

    if ( isset( $cache[ $key ] ) ) {
        return $cache[ $key ];
    }

    $stmt = $pdo->prepare( 'SELECT setting_value FROM site_settings WHERE setting_key = ?' );
    $stmt->execute( [ $key ] );
    $result = $stmt->fetch();

    $cache[ $key ] = $result ? $result[ 'setting_value' ] : $default;
    return $cache[ $key ];
}

/**
* Get all settings for a specific group
*/

function getSettingsByGroup( string $group ): array {
    global $pdo;
    $stmt = $pdo->prepare( 'SELECT setting_key, setting_value FROM site_settings WHERE setting_group = ?' );
    $stmt->execute( [ $group ] );
    $results = $stmt->fetchAll();

    $settings = [];
    foreach ( $results as $row ) {
        $settings[ $row[ 'setting_key' ] ] = $row[ 'setting_value' ];
    }
    return $settings;
}

/**
* Fetch a single row by ID
*/

function getById( string $table, int $id ): ?array {
    global $pdo;
    $allowed = [
        'programs', 'projects', 'news_articles', 'resources', 'team_members',
        'partners', 'provinces', 'campaigns', 'contact_submissions',
        'newsletter_subscribers', 'donation_tiers', 'bank_accounts', 'job_listings',
        'sdg_goals', 'sdg_contributions', 'impact_stats', 'organizational_structure',
        'hero_sliders', 'homepage_sections', 'site_settings',
        'photo_gallery', 'video_gallery', 'success_stories', 'events',
        'project_donors', 'get_involved_hero', 'get_involved_cta',
        'get_involved_volunteer', 'get_involved_partner', 'get_involved_membership',
        'contact_hero', 'contact_content',
        'our_work_dashboard', 'our_work_dashboard_metrics', 'our_work_dashboard_sectors',
    ];

    if ( !in_array( $table, $allowed ) ) {
        return null;
    }

    $stmt = $pdo->prepare( "SELECT * FROM `{$table}` WHERE id = ?" );
    $stmt->execute( [ $id ] );
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
* Fetch multiple rows with optional conditions
* $conditions can be:
*   - associative array: [ 'is_active' => 1 ] → WHERE `is_active` = 1
*   - raw string: 'is_active = 1 ORDER BY sort_order ASC LIMIT 3' → WHERE is_active = 1 ORDER BY sort_order ASC LIMIT 3
*/

function getRows( string $table, $conditions = [], string $orderBy = 'sort_order ASC', int $limit = 0 ): array {
    global $pdo;
    $allowed = [
        'programs', 'projects', 'news_articles', 'resources', 'team_members',
        'partners', 'provinces', 'campaigns', 'contact_submissions',
        'newsletter_subscribers', 'donation_tiers', 'bank_accounts', 'job_listings',
        'sdg_goals', 'sdg_contributions', 'impact_stats', 'organizational_structure',
        'hero_sliders', 'homepage_sections', 'site_settings', 'program_interventions',
        'program_focus_areas', 'program_impact_stats', 'project_donors', 'province_programs',
        'project_organizations', 'project_categories', 'project_subcategories',
        'process_steps', 'success_stories', 'events', 'photo_gallery', 'video_gallery',
        'about_hero', 'about_mission', 'about_mission_items',
        'about_governance', 'about_governance_items',
        'about_transparency', 'about_transparency_stats', 'about_cta',
        'chairman_message', 'geographic_presence', 'geographic_presence_stats', 'cta_banner',
        'our_work_hero', 'our_work_editorial', 'our_work_editorial_features',
        'our_work_process', 'our_work_process_steps',
        'our_work_pillars', 'our_work_pillars_items',
        'our_work_featured_projects', 'our_work_cta',
        'our_work_dashboard', 'our_work_dashboard_metrics', 'our_work_dashboard_sectors',
        'projects_hero', 'projects_dashboard', 'projects_dashboard_metrics', 'projects_dashboard_sectors',
        'projects_cta', 'causes_hero', 'causes_impact', 'causes_impact_stats',
        'who_we_are_hero', 'who_we_are_impact', 'who_we_are_impact_items',
        'why_we_exist', 'why_we_exist_items',
        'history_hero', 'history_stats', 'history_stats_items', 'history_cta',
        'vision_mission_hero', 'vision_mission_content',
        'org_structure_hero', 'org_structure_content',
        'policies_hero', 'policies_content',
        'annual_reports_hero', 'annual_reports_content',
        'contact_hero', 'contact_content',
        'impact_hero', 'impact_content',
        'where_we_work_hero', 'where_we_work_content', 'where_we_work_districts',
        'district_coordinates',
        'news_hero', 'resources_hero',
        'get_involved_hero', 'get_involved_cta',
        'get_involved_volunteer', 'get_involved_partner', 'get_involved_membership',
        'contribute_hero', 'contribute_impact', 'contribute_impact_items',
        'contribute_transparency', 'contribute_transparency_items',
        'contribute_why', 'contribute_why_stats',
    ];

    if ( !in_array( $table, $allowed ) ) {
        return [];
    }

    $sql = "SELECT * FROM `{$table}`";
    $params = [];

    if ( is_string( $conditions ) && !empty( $conditions ) ) {
        // String conditions are used only by internal hardcoded calls ( safe )
        $sql .= " WHERE {$conditions}";
    } elseif ( is_array( $conditions ) && !empty( $conditions ) ) {
        $where = [];
        foreach ( $conditions as $key => $value ) {
            $where[] = "`{$key}` = ?";
            $params[] = $value;
        }
        $sql .= ' WHERE ' . implode( ' AND ', $where );
        if ( !empty( $orderBy ) ) {
            $sql .= " ORDER BY {$orderBy}";
        }
        if ( $limit > 0 ) {
            $sql .= " LIMIT {$limit}";
        }
    } else {
        if ( !empty( $orderBy ) ) {
            $sql .= " ORDER BY {$orderBy}";
        }
        if ( $limit > 0 ) {
            $sql .= " LIMIT {$limit}";
        }
    }

    $stmt = $pdo->prepare( $sql );
    $stmt->execute( $params );
    return $stmt->fetchAll();
}

/**
* Fetch a single row by conditions
*/

function getRow( string $table, array $conditions = [] ): ?array {
    $rows = getRows( $table, $conditions, '', 1 );
    return !empty( $rows ) ? $rows[ 0 ] : null;
}

/**
* Whether a column exists on a table.
*
* Used before writing optional columns so an editor never throws ( or worse,
* silently drops a value ) while a migration is still landing on the server.
* Results are memoised per request; schema does not change mid-request.
*/

function tableHasColumn( string $table, string $column ): bool {
    global $pdo;
    static $cache = [];
    $key = $table . '.' . $column;
    if ( isset( $cache[ $key ] ) ) {
        return $cache[ $key ];
    }
    try {
        $stmt = $pdo->prepare( 'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?' );
        $stmt->execute( [ $table, $column ] );
        $cache[ $key ] = ( bool ) $stmt->fetchColumn();
    } catch ( Throwable $e ) {
        $cache[ $key ] = false;
    }
    return $cache[ $key ];
}

/**
* Fetch active programs
*/

function getActivePrograms(): array {
    return getRows( 'programs', [ 'is_active' => 1 ], 'sort_order ASC' );
}

/**
* Fetch a program by slug
*/

function getProgramBySlug( string $slug ): ?array {
    global $pdo;
    $stmt = $pdo->prepare( 'SELECT * FROM programs WHERE slug = ? AND is_active = 1' );
    $stmt->execute( [ $slug ] );
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
* Fetch interventions for a program
*/

function getProgramInterventions( int $programId ): array {
    return getRows( 'program_interventions', [ 'program_id' => $programId ], 'sort_order ASC' );
}

/**
* Fetch focus areas for a program
*/

function getProgramFocusAreas( int $programId ): array {
    return getRows( 'program_focus_areas', [ 'program_id' => $programId ], 'sort_order ASC' );
}

/**
* Fetch active projects
*/

function getActiveProjects(): array {
    return getRows( 'projects', [ 'is_active' => 1, 'status' => 'active' ], 'sort_order ASC' );
}

/**
* Fetch all active projects ( active + completed )
*/

function getAllProjects(): array {
    return getRows( 'projects', [ 'is_active' => 1 ], 'sort_order ASC' );
}

/**
* Fetch a project by slug
*/

function getProjectBySlug( string $slug ): ?array {
    global $pdo;
    $stmt = $pdo->prepare( 'SELECT * FROM projects WHERE slug = ? AND is_active = 1' );
    $stmt->execute( [ $slug ] );
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
* Fetch published news articles
*/

function getPublishedNews( int $limit = 0 ): array {
    return getRows( 'news_articles', [ 'is_published' => 1 ], 'published_at DESC', $limit );
}

/**
* Fetch news by category
*/

function getNewsByCategory( string $category, int $limit = 0 ): array {
    return getRows( 'news_articles', [ 'is_published' => 1, 'category' => $category ], 'published_at DESC', $limit );
}

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// BLOG
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

/**
* Blog landing-page copy managed from the dashboard.
*
* A missing table (first deploy before the migration has run) must not break
* the public site, so the defaults below are always a complete, usable page.
*
* @return array<string,mixed>
*/
function getBlogSettings(): array {
    static $settings = null;
    if ( $settings !== null ) {
        return $settings;
    }

    $defaults = [
        'hero_badge'     => 'Insights & Field Notes',
        'hero_title'     => 'Stories and ideas from the field',
        'hero_subtitle'  => 'Practical lessons, programme insight and human stories from WRC teams working across Pakistan.',
        'hero_image'     => 'assets/images/hero/news-hero.jpg',
        'intro_eyebrow'  => 'The WRC Blog',
        'intro_title'    => 'What we are learning, as we learn it',
        'intro_text'     => 'Long-form reflections from our programme, monitoring and emergency teams. Written for partners, practitioners and anyone who wants to understand how lasting change is built.',
        'cta_text'       => 'Partner with WRC',
        'cta_link'       => 'get-involved/contribute-with-us.php',
        'posts_per_page' => 6,
    ];

    $settings = $defaults;

    if ( isset( $GLOBALS[ 'pdo' ] ) && $GLOBALS[ 'pdo' ] instanceof PDO ) {
        try {
            $row = $GLOBALS[ 'pdo' ]->query( 'SELECT * FROM blog_settings ORDER BY id ASC LIMIT 1' )->fetch( PDO::FETCH_ASSOC );
            if ( $row ) {
                // Keep every stored value, including an intentionally empty one,
                // so clearing a dashboard field is honoured on the public page.
                $settings = array_merge( $defaults, $row );
            }
        } catch ( Throwable $error ) {
            $settings = $defaults;
        }
    }

    return $settings;
}

/**
* Split a stored comma-separated tag list into clean, unique labels.
*
* @return list<string>
*/
function getBlogTagList( ?string $tags ): array {
    $clean = [];
    foreach ( explode( ',', (string) $tags ) as $tag ) {
        $tag = trim( preg_replace( '/\s+/', ' ', $tag ) );
        if ( $tag === '' ) {
            continue;
        }
        $key = strtolower( $tag );
        if ( !isset( $clean[ $key ] ) ) {
            $clean[ $key ] = $tag;
        }
    }
    return array_values( $clean );
}

/**
* Estimated reading time in minutes (220 words per minute, minimum 1).
*/
function getBlogReadingTime( string $content ): int {
    $text  = trim( strip_tags( $content ) );
    $words = $text === '' ? [] : preg_split( '/\s+/', $text );
    return max( 1, (int) ceil( count( $words ) / 220 ) );
}

/**
* A safe fallback summary when an editor leaves the excerpt blank.
*/
function getBlogExcerpt( array $post, int $limit = 180 ): string {
    $excerpt = trim( (string) ( $post[ 'excerpt' ] ?? '' ) );
    if ( $excerpt === '' ) {
        $excerpt = trim( strip_tags( (string) ( $post[ 'content' ] ?? '' ) ) );
    }
    if ( mb_strlen( $excerpt ) > $limit ) {
        $excerpt = mb_substr( $excerpt, 0, $limit );
        $excerpt = rtrim( $excerpt, " \t\n\r.,;:" ) . '…';
    }
    return $excerpt;
}

/**
* Fetch published blog posts with optional topic/search filters and paging.
*
* @return list<array<string,mixed>>
*/
function getBlogPosts( int $limit = 0, int $offset = 0, string $tag = '', string $search = '', int $excludeId = 0 ): array {
    global $pdo;

    $where  = [ "category = 'blog'", 'is_published = 1', 'slug IS NOT NULL', "slug <> ''" ];
    $params = [];

    if ( $tag !== '' ) {
        $where[]  = 'FIND_IN_SET(?, tags)';
        $params[] = $tag;
    }
    if ( $search !== '' ) {
        $where[]  = '(title LIKE ? OR excerpt LIKE ? OR content LIKE ? OR author LIKE ?)';
        $needle   = '%' . $search . '%';
        $params[] = $needle;
        $params[] = $needle;
        $params[] = $needle;
        $params[] = $needle;
    }
    if ( $excludeId > 0 ) {
        $where[]  = 'id <> ?';
        $params[] = $excludeId;
    }

    $sql = 'SELECT * FROM news_articles WHERE ' . implode( ' AND ', $where )
         . ' ORDER BY is_featured DESC, published_at DESC, id DESC';

    if ( $limit > 0 ) {
        $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . max( 0, $offset );
    }

    $stmt = $pdo->prepare( $sql );
    $stmt->execute( $params );
    return $stmt->fetchAll( PDO::FETCH_ASSOC );
}

/**
* Count published blog posts for the same filters used by getBlogPosts().
*/
function countBlogPosts( string $tag = '', string $search = '', int $excludeId = 0 ): int {
    global $pdo;

    $where  = [ "category = 'blog'", 'is_published = 1', 'slug IS NOT NULL', "slug <> ''" ];
    $params = [];

    if ( $tag !== '' ) {
        $where[]  = 'FIND_IN_SET(?, tags)';
        $params[] = $tag;
    }
    if ( $search !== '' ) {
        $where[]  = '(title LIKE ? OR excerpt LIKE ? OR content LIKE ? OR author LIKE ?)';
        $needle   = '%' . $search . '%';
        $params[] = $needle;
        $params[] = $needle;
        $params[] = $needle;
        $params[] = $needle;
    }
    if ( $excludeId > 0 ) {
        $where[]  = 'id <> ?';
        $params[] = $excludeId;
    }

    $stmt = $pdo->prepare( 'SELECT COUNT(*) FROM news_articles WHERE ' . implode( ' AND ', $where ) );
    $stmt->execute( $params );
    return (int) $stmt->fetchColumn();
}

/**
* The post pinned to the top of the blog. Falls back to the newest post when
* no editor has marked one as featured yet.
*/
function getFeaturedBlogPost(): ?array {
    global $pdo;

    try {
        $stmt = $pdo->query(
            "SELECT * FROM news_articles
              WHERE category = 'blog' AND is_published = 1
                AND slug IS NOT NULL AND slug <> ''
              ORDER BY is_featured DESC, published_at DESC, id DESC
              LIMIT 1"
        );
        $post = $stmt ? $stmt->fetch( PDO::FETCH_ASSOC ) : false;
        return $post ?: null;
    } catch ( Throwable $error ) {
        return null;
    }
}

/**
* Topic counts across all published blog posts, ordered by popularity.
*
* @return array<string,int>
*/
function getBlogTags(): array {
    $counts = [];
    foreach ( getBlogPosts() as $post ) {
        foreach ( getBlogTagList( $post[ 'tags' ] ?? '' ) as $tag ) {
            $counts[ $tag ] = ( $counts[ $tag ] ?? 0 ) + 1;
        }
    }

    uksort( $counts, static function ( $a, $b ) use ( $counts ) {
        if ( $counts[ $a ] !== $counts[ $b ] ) {
            return $counts[ $b ] <=> $counts[ $a ];
        }
        return strcasecmp( $a, $b );
    } );

    return $counts;
}

/**
* Fetch one published blog post by slug.
*/
function getBlogPostBySlug( string $slug ): ?array {
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT * FROM news_articles
          WHERE slug = ? AND category = 'blog' AND is_published = 1
          LIMIT 1"
    );
    $stmt->execute( [ $slug ] );
    $post = $stmt->fetch( PDO::FETCH_ASSOC );
    return $post ?: null;
}

/**
* Related posts for the blog detail page.
*
* @return list<array<string,mixed>>
*/
function getRelatedBlogPosts( int $excludeId, int $limit = 3 ): array {
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT * FROM news_articles
          WHERE category = 'blog' AND is_published = 1 AND id <> ?
            AND slug IS NOT NULL AND slug <> ''
          ORDER BY is_featured DESC, published_at DESC, id DESC
          LIMIT " . max( 1, $limit )
    );
    $stmt->execute( [ $excludeId ] );
    return $stmt->fetchAll( PDO::FETCH_ASSOC );
}

/**
* Canonical URL for a blog post.
*/
function getBlogPostUrl( array $post ): string {
    return siteBaseUrl() . 'news/blog-detail.php?slug=' . rawurlencode( (string) ( $post[ 'slug' ] ?? '' ) );
}

/**
* Fetch active campaigns
*/

function getActiveCampaigns(): array {
    return getRows( 'campaigns', [ 'is_active' => 1, 'status' => 'active' ], 'sort_order ASC' );
}

/**
* Fetch team members by role type
*/

function getTeamByRole( string $roleType ): array {
    return getRows( 'team_members', [ 'is_active' => 1, 'role_type' => $roleType ], 'sort_order ASC' );
}

/**
* Fetch active partners
*/

function getActivePartners(): array {
    return getRows( 'partners', [ 'is_active' => 1 ], 'sort_order ASC' );
}

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// PARTNER-DRIVEN PROJECT GALLERIES
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

/**
 * Partner categories used by the public gallery and the dashboard. Adding a
 * new type here makes it available in the partner editor automatically.
 *
 * @return array<string,array<string,string>>
 */
function wrcPartnerTypeMap(): array {
    return [
        'funding' => [
            'label' => 'Funding Partners',
            'short' => 'Funding',
            'icon'  => 'fa-hand-holding-dollar',
            'blurb' => 'Donors, foundations and development agencies that finance WRC programmes.',
        ],
        'government' => [
            'label' => 'Government Partners',
            'short' => 'Government',
            'icon'  => 'fa-building-columns',
            'blurb' => 'Federal, provincial and district institutions that co-deliver public services.',
        ],
        'implementation' => [
            'label' => 'Implementation Partners',
            'short' => 'Implementation',
            'icon'  => 'fa-people-carry-box',
            'blurb' => 'Local and international organisations that deliver projects alongside WRC teams.',
        ],
        'collaborator' => [
            'label' => 'Collaborators',
            'short' => 'Collaborator',
            'icon'  => 'fa-handshake',
            'blurb' => 'Civil society, academic and community partners supporting our mission.',
        ],
    ];
}

function wrcPartnerTypeInfo( string $type ): array {
    $types = wrcPartnerTypeMap();

    return $types[ $type ] ?? [
        'label' => ucfirst( str_replace( '_', ' ', $type ) ),
        'short' => ucfirst( $type ),
        'icon'  => 'fa-handshake',
        'blurb' => 'Organisations working with WRC to serve communities.',
    ];
}

/** Two-letter monogram used when a partner has no usable logo or cover. */
function wrcPartnerInitials( string $name ): string {
    $words = preg_split( '/\s+/', trim( preg_replace( '/[^\p{L}\p{N}\s]/u', ' ', $name ) ) );
    $words = array_values( array_filter( (array) $words ) );

    if ( !$words ) {
        return 'WR';
    }

    $first = mb_substr( $words[ 0 ], 0, 1 );
    $last  = count( $words ) > 1 ? mb_substr( $words[ count( $words ) - 1 ], 0, 1 ) : mb_substr( $words[ 0 ], 1, 1 );

    return mb_strtoupper( $first . $last );
}

/** Cached SHOW TABLES check so a half-deployed database never fatals a page. */
function wrcTableExists( string $table ): bool {
    global $pdo;
    static $cache = [];

    if ( array_key_exists( $table, $cache ) ) {
        return $cache[ $table ];
    }

    try {
        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $statement->execute( [ $table ] );
        return $cache[ $table ] = (int) $statement->fetchColumn() > 0;
    } catch ( Throwable $error ) {
        return $cache[ $table ] = false;
    }
}

/**
 * Resolve a gallery image path to a URL. Bare filenames are treated as admin
 * uploads, while assets/ and uploads/ paths are passed through unchanged.
 */
function wrcMediaUrl( string $path, string $fallback = 'assets/images/hero/hero-slider-1.jpg' ): string {
    $path = trim( $path );

    if ( $path !== '' && !preg_match( '~^(?:https?:)?//|^(?:data|blob):|^(?:assets|uploads)/~i', $path ) ) {
        $path = 'uploads/images/' . ltrim( $path, '/' );
    }

    return getImageUrl( $path, $fallback );
}

/**
 * Comparison key that folds spelling variants of the same organisation.
 * Punctuation, casing and a few known legacy names are normalised away.
 */
function wrcPartnerAliasKey( string $name ): string {
    $key = strtolower( trim( $name ) );
    $key = preg_replace( '/&(?:amp;)?/i', 'and', $key );
    $key = preg_replace( '/[^a-z0-9]+/', '', (string) $key );

    $aliases = [
        'healthdepartment' => 'departmentofhealth',
        'thefederallyadministeredtribalareasdevelopmentauthority' => 'fatadevelopmentauthority',
        'fatada' => 'fatadevelopmentauthority',
        'zakatfoundationofamericazfa' => 'zakatfoundationofamerica',
    ];

    return $aliases[ $key ] ?? (string) $key;
}

/**
 * All public partner cards, with the counts the gallery landing page needs.
 * A partner is only listed when it leads to at least one project or
 * photograph; logo-only records would render empty "0 projects / 0 photos"
 * cards on the public gallery.
 */
function wrcGalleryPartners(): array {
    global $pdo;

    if ( !wrcTableExists( 'partners' ) ) {
        return [];
    }

    $hasLinks = wrcTableExists( 'partner_projects' );
    $hasMedia = wrcTableExists( 'project_media' );

    if ( $hasLinks ) {
        $projectCount = '(SELECT COUNT(*) FROM partner_projects pp JOIN projects pr ON pr.slug = pp.project_slug AND pr.is_active = 1 WHERE pp.partner_id = p.id)';
        $photoCount   = $hasMedia
            ? '(SELECT COUNT(*) FROM project_media pm WHERE pm.is_active = 1 AND pm.project_slug IN (SELECT pp2.project_slug FROM partner_projects pp2 WHERE pp2.partner_id = p.id))'
            : '0';
        $sql = "SELECT p.*, {$projectCount} AS project_count, {$photoCount} AS photo_count
                  FROM partners p
                 WHERE p.is_active = 1
                 ORDER BY project_count DESC, p.sort_order ASC, p.name ASC";
    } else {
        $sql = 'SELECT p.*, 0 AS project_count, 0 AS photo_count
                  FROM partners p
                 WHERE p.is_active = 1
                 ORDER BY p.sort_order ASC, p.name ASC';
    }

    $partners = $pdo->query( $sql )->fetchAll( PDO::FETCH_ASSOC );

    if ( $hasLinks ) {
        $coverStatement = $pdo->prepare(
            "SELECT pr.hero_image
               FROM partner_projects pp
               JOIN projects pr ON pr.slug = pp.project_slug
              WHERE pp.partner_id = ? AND pr.is_active = 1 AND pr.hero_image IS NOT NULL AND pr.hero_image <> ''
              ORDER BY pp.sort_order ASC, pr.sort_order ASC
              LIMIT 1"
        );
    }

    $visible = [];
    foreach ( $partners as $partner ) {
        $projectCount = (int) $partner['project_count'];
        $photoCount   = (int) $partner['photo_count'];

        // Hide partners that would show an empty card. This is evaluated from
        // the live counts, so deactivating a project removes its partner card
        // automatically without any extra dashboard work.
        if ( $projectCount === 0 && $photoCount === 0 ) {
            continue;
        }

        $cover = trim( (string) ( $partner['cover_image'] ?? '' ) );
        if ( $cover === '' && $hasLinks && isset( $coverStatement ) ) {
            $coverStatement->execute( [ (int) $partner['id'] ] );
            $cover = (string) ( $coverStatement->fetchColumn() ?: '' );
        }

        $partner['cover_path']  = $cover;
        $partner['type_info']   = wrcPartnerTypeInfo( (string) ( $partner['partner_type'] ?? 'collaborator' ) );
        $partner['initials']    = wrcPartnerInitials( (string) $partner['name'] );
        $visible[] = $partner;
    }

    // Older deployments accumulated the same organisation more than once
    // (for example a logo-only "Health Department" beside the donor-linked
    // record, or "Smart Aid" beside "SmartAID"). Fold those into the record
    // that actually has a gallery so visitors never see duplicate cards.
    $unique = [];
    foreach ( $visible as $partner ) {
        $key = wrcPartnerAliasKey( (string) $partner['name'] );

        if ( !isset( $unique[ $key ] ) ) {
            $unique[ $key ] = $partner;
            continue;
        }

        $score = static function ( array $row ): array {
            return [
                (int) $row['project_count'],
                (int) $row['photo_count'],
                trim( (string) ( $row['cover_image'] ?? '' ) ) !== '' ? 1 : 0,
                trim( (string) ( $row['logo_path'] ?? '' ) ) !== '' ? 1 : 0,
                -(int) $row['id'],
            ];
        };

        if ( $score( $partner ) > $score( $unique[ $key ] ) ) {
            $unique[ $key ] = $partner;
        }
    }

    return array_values( $unique );
}

/** One active partner with project/photo counts. */
function wrcPartnerBySlug( string $slug ): ?array {
    global $pdo;

    if ( $slug === '' || !wrcTableExists( 'partners' ) ) {
        return null;
    }

    $statement = $pdo->prepare( 'SELECT * FROM partners WHERE slug = ? AND is_active = 1 LIMIT 1' );
    $statement->execute( [ $slug ] );
    $partner = $statement->fetch( PDO::FETCH_ASSOC );

    if ( !$partner ) {
        return null;
    }

    $hasLinks = wrcTableExists( 'partner_projects' );
    $hasMedia = wrcTableExists( 'project_media' );

    $projectCount = 0;
    $photoCount   = 0;

    if ( $hasLinks ) {
        $count = $pdo->prepare(
            'SELECT COUNT(*) FROM partner_projects pp JOIN projects pr ON pr.slug = pp.project_slug AND pr.is_active = 1 WHERE pp.partner_id = ?'
        );
        $count->execute( [ (int) $partner['id'] ] );
        $projectCount = (int) $count->fetchColumn();

        if ( $hasMedia ) {
            $count = $pdo->prepare(
                'SELECT COUNT(*) FROM project_media pm
                  WHERE pm.is_active = 1 AND pm.project_slug IN (
                        SELECT pp2.project_slug FROM partner_projects pp2 WHERE pp2.partner_id = ?
                  )'
            );
            $count->execute( [ (int) $partner['id'] ] );
            $photoCount = (int) $count->fetchColumn();
        }
    }

    $partner['project_count'] = $projectCount;
    $partner['photo_count']   = $photoCount;
    $partner['type_info']     = wrcPartnerTypeInfo( (string) ( $partner['partner_type'] ?? 'collaborator' ) );
    $partner['initials']      = wrcPartnerInitials( (string) $partner['name'] );

    return $partner;
}

/** Projects linked to one partner, ready to render as gallery cards. */
function wrcPartnerProjects( int $partnerId ): array {
    global $pdo;

    if ( $partnerId < 1 || !wrcTableExists( 'partner_projects' ) ) {
        return [];
    }

    $hasMedia = wrcTableExists( 'project_media' );
    $mediaSql = $hasMedia
        ? '(SELECT COUNT(*) FROM project_media pm WHERE pm.project_slug = pr.slug AND pm.is_active = 1)'
        : '0';

    $statement = $pdo->prepare(
        "SELECT pr.*, {$mediaSql} AS media_count
           FROM partner_projects pp
           JOIN projects pr ON pr.slug = pp.project_slug
          WHERE pp.partner_id = ? AND pr.is_active = 1
          ORDER BY pp.sort_order ASC, pr.sort_order ASC, pr.id ASC"
    );
    $statement->execute( [ $partnerId ] );

    return $statement->fetchAll( PDO::FETCH_ASSOC );
}

/**
 * Partner records for a project. Falls back to the donor sub-table so a project
 * imported without partner links still shows who supported it.
 */
function wrcProjectPartners( string $projectSlug ): array {
    global $pdo;

    if ( $projectSlug === '' ) {
        return [];
    }

    if ( wrcTableExists( 'partner_projects' ) ) {
        $statement = $pdo->prepare(
            'SELECT p.*
               FROM partner_projects pp
               JOIN partners p ON p.id = pp.partner_id
              WHERE pp.project_slug = ? AND p.is_active = 1
              ORDER BY p.sort_order ASC, p.name ASC'
        );
        $statement->execute( [ $projectSlug ] );
        $rows = $statement->fetchAll( PDO::FETCH_ASSOC );

        if ( $rows ) {
            foreach ( $rows as &$row ) {
                $row['type_info'] = wrcPartnerTypeInfo( (string) ( $row['partner_type'] ?? 'collaborator' ) );
                $row['initials']  = wrcPartnerInitials( (string) $row['name'] );
            }
            unset( $row );

            return $rows;
        }
    }

    if ( !wrcTableExists( 'project_donors' ) ) {
        return [];
    }

    $statement = $pdo->prepare(
        'SELECT DISTINCT pd.donor_name
           FROM project_donors pd
           JOIN projects pr ON pr.id = pd.project_id
          WHERE pr.slug = ?
          ORDER BY pd.sort_order ASC, pd.donor_name ASC'
    );
    $statement->execute( [ $projectSlug ] );

    $fallback = [];
    foreach ( $statement->fetchAll( PDO::FETCH_COLUMN ) as $name ) {
        $name = trim( (string) $name );
        if ( $name === '' ) {
            continue;
        }
        $fallback[] = [
            'id'           => 0,
            'name'         => $name,
            'slug'         => '',
            'partner_type' => 'funding',
            'cover_image'  => '',
            'logo_path'    => '',
            'initials'     => wrcPartnerInitials( $name ),
            'type_info'    => wrcPartnerTypeInfo( 'funding' ),
        ];
    }

    return $fallback;
}

/** Active gallery rows for a project, newest ordering preserved. */
function wrcProjectMedia( string $projectSlug ): array {
    global $pdo;

    if ( $projectSlug === '' || !wrcTableExists( 'project_media' ) ) {
        return [];
    }

    $statement = $pdo->prepare(
        'SELECT * FROM project_media
          WHERE project_slug = ? AND is_active = 1
          ORDER BY sort_order ASC, id ASC'
    );
    $statement->execute( [ $projectSlug ] );

    $media = [];
    foreach ( $statement->fetchAll( PDO::FETCH_ASSOC ) as $row ) {
        $path = trim( (string) ( $row['image_path'] ?? '' ) );
        if ( $path === '' || !imageExists( $path ) ) {
            continue;
        }
        $row['image_path'] = $path;
        $media[] = $row;
    }

    return $media;
}

/** Best available cover: uploaded cover, first project photo, then logo. */
function wrcPartnerCoverPath( array $partner, array $projects = [] ): string {
    $cover = trim( (string) ( $partner['cover_image'] ?? '' ) );
    if ( $cover !== '' && imageExists( $cover ) ) {
        return $cover;
    }

    foreach ( $projects as $project ) {
        $hero = trim( (string) ( $project['hero_image'] ?? '' ) );
        if ( $hero !== '' && imageExists( $hero ) ) {
            return $hero;
        }
    }

    return '';
}

/** Human year label from a project row: "2023" or "2021–2023". */
function wrcProjectYearLabel( array $project ): string {
    $start = !empty( $project['start_date'] ) ? (int) substr( (string) $project['start_date'], 0, 4 ) : 0;
    $end   = !empty( $project['end_date'] ) ? (int) substr( (string) $project['end_date'], 0, 4 ) : 0;

    if ( $start && $end ) {
        return $start === $end ? (string) $start : $start . '–' . $end;
    }

    return (string) ( $start ?: $end );
}

/** Status badge metadata shared by the partner and project gallery pages. */
function wrcProjectStatusMeta( string $status ): array {
    $map = [
        'active'    => [ 'label' => 'Ongoing', 'classes' => 'bg-blue-50 text-blue-700 border-blue-200', 'dot' => 'bg-blue-500' ],
        'completed' => [ 'label' => 'Completed', 'classes' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500' ],
        'upcoming'  => [ 'label' => 'Upcoming', 'classes' => 'bg-amber-50 text-amber-700 border-amber-200', 'dot' => 'bg-amber-500' ],
    ];

    return $map[ $status ] ?? [ 'label' => ucfirst( $status ), 'classes' => 'bg-slate-50 text-slate-600 border-slate-200', 'dot' => 'bg-slate-400' ];
}


/**
* Fetch impact stats by page
*/

function getImpactStatsByPage( string $page ): array {
    return getRows( 'impact_stats', [ 'display_page' => $page ], 'sort_order ASC' );
}

/**
 * Maps a project category (projects.category) onto the four published
 * programme sectors. Keys are lowercase so stored categories match regardless
 * of capitalisation.
 *
 * Health  = Health + Emergency Response
 * Skills  = Education + Livelihood
 * Food    = Food Security
 * WASH    = WASH / Water
 *
 * @return array<string,string>
 */
function wrcBeneficiarySectorMap(): array {
    return [
        'health'              => 'health',
        'emergency response'  => 'health',
        'emergency'           => 'health',
        'education'           => 'skills',
        'livelihood'          => 'skills',
        'livelihoods'         => 'skills',
        'skills'              => 'skills',
        'food security'       => 'food',
        'food'                => 'food',
        'wash'                => 'wash',
        'water'               => 'wash',
        'water & sanitation'  => 'wash',
        // Facility solarization (clean energy for hospital wards) is reported
        // under the health programme, not as a separate headline sector.
        'climate resilience'  => 'health',
    ];
}

/**
 * Canonical beneficiary figures published across the website.
 *
 * The `projects` table is the single source of truth: every active project
 * carries its own beneficiaries_count, and adding or editing a project in the
 * dashboard changes these figures automatically. Sector totals follow the
 * approved programme mapping; the total is every active project combined.
 *
 * Results are cached for the rest of the request. Pass $refresh = true after
 * changing projects (the sync below does this).
 *
 * @return array{health:int,skills:int,food:int,wash:int,total:int}
 */
function wrcBeneficiaryFigures( bool $refresh = false ): array {
    static $cached = null;

    if ( is_array( $cached ) && !$refresh ) {
        return $cached;
    }

    // Safety net for a fresh install whose projects have not been imported yet.
    $known = [
        'health' => 1035831,
        'skills' => 2778,
        'food'   => 5100,
        'wash'   => 2500,
        'total'  => 1046209,
    ];

    $figures = [ 'health' => 0, 'skills' => 0, 'food' => 0, 'wash' => 0, 'total' => 0 ];

    try {
        $pdo = $GLOBALS['pdo'] ?? null;
        if ( !( $pdo instanceof PDO ) ) {
            return $cached = $known;
        }

        $projectCount = (int) $pdo->query( 'SELECT COUNT(*) FROM projects WHERE is_active = 1' )->fetchColumn();
        if ( $projectCount === 0 ) {
            return $cached = $known;
        }

        $rows = $pdo->query(
            'SELECT category, SUM(beneficiaries_count) AS total
               FROM projects
              WHERE is_active = 1 AND beneficiaries_count > 0
              GROUP BY category'
        )->fetchAll( PDO::FETCH_ASSOC );

        $sectorMap = wrcBeneficiarySectorMap();

        foreach ( $rows as $row ) {
            $count = (int) ( $row['total'] ?? 0 );
            if ( $count <= 0 ) {
                continue;
            }

            $figures['total'] += $count;

            $category = strtolower( trim( (string) ( $row['category'] ?? '' ) ) );
            if ( isset( $sectorMap[ $category ] ) ) {
                $figures[ $sectorMap[ $category ] ] += $count;
            }
        }
    } catch ( Throwable $error ) {
        return $cached = $known;
    }

    return $cached = $figures;
}

/** The published headline number of beneficiaries reached. */
function wrcBeneficiaryTotal(): int {
    return wrcBeneficiaryFigures()[ 'total' ];
}

/**
 * Fold the dashboard's project categories into WRC's four programme sectors.
 *
 * The portfolio is reported under Health, WASH, Food & Relief Distribution and
 * Skill Development. Everything else (emergency kits, food packs, trainings,
 * facility solarization) belongs to one of those four.
 */
function wrcProgrammeSector( string $category ): string {
    $key = strtolower( trim( $category ) );

    $map = [
        'health'             => 'Health',
        'climate resilience' => 'Health', // facility solarization at a hospital
        'wash'               => 'WASH',
        'water'              => 'WASH',
        'water & sanitation' => 'WASH',
        'food security'      => 'Food & Relief Distribution',
        'food'               => 'Food & Relief Distribution',
        'emergency response' => 'Food & Relief Distribution',
        'emergency'          => 'Food & Relief Distribution',
        'education'          => 'Skill Development',
        'livelihood'         => 'Skill Development',
        'livelihoods'        => 'Skill Development',
        'skills'             => 'Skill Development',
    ];

    return $map[ $key ] ?? trim( $category );
}

/**
 * Canonical district coverage for the portfolio's free-text project areas.
 *
 * "NMD" is reported as the six merged districts WRC works in (Bajaur, Mohmand,
 * Khyber, Kurram, North Waziristan, South Waziristan), so it expands into those
 * names instead of counting as a single place. Every other area is split on
 * commas, ampersands and "and"; the result is keyed by a lower-case name so a
 * district that appears in two projects ("Khyber" inside NMD and as its own
 * area, "Swabi" alone and inside "Buner, Swabi & Nowshera") is counted once.
 *
 * @return array<string,string> lower-case district key => display name
 */
function wrcPortfolioAreaDistricts( string $area ): array {
    static $nmdDistricts = [
        'Bajaur',
        'Mohmand',
        'Khyber',
        'Kurram',
        'North Waziristan',
        'South Waziristan',
    ];

    $aliases = [
        'nmd'                    => null, // expands to the merged districts
        'nmds'                   => null,
        'newly merged districts' => null,
        'di khan'                => 'D.I. Khan',
        'd.i. khan'              => 'D.I. Khan',
        'dera ismail khan'       => 'D.I. Khan',
    ];

    $parts = preg_split( '/\s*(?:,|&|\band\b|\/)\s*/i', trim( $area ) );
    $districts = [];

    foreach ( (array) $parts as $part ) {
        // Labels may carry a parenthetical explanation, e.g.
        // "NMD (Newly Merged Districts)"; the alias check below wants "nmd".
        $part = trim( (string) preg_replace( '/\s*\([^)]*\)\s*/', ' ', $part ) );
        $part = trim( (string) preg_replace( '/\s+/', ' ', $part ) );
        if ( $part === '' ) {
            continue;
        }

        $key = strtolower( $part );
        if ( array_key_exists( $key, $aliases ) ) {
            if ( $aliases[ $key ] === null ) {
                foreach ( $nmdDistricts as $nmdDistrict ) {
                    $districts[ strtolower( $nmdDistrict ) ] = $nmdDistrict;
                }
                continue;
            }
            $districts[ strtolower( $aliases[ $key ] ) ] = $aliases[ $key ];
            continue;
        }

        $districts[ $key ] = $part;
    }

    return $districts;
}

/**
 * Project-derived headline figures for the homepage hero strip.
 *
 * Every number is calculated from the live portfolio, so publishing,
 * completing or deactivating a project updates the homepage automatically.
 * Beneficiaries come from the canonical figures so the whole site agrees,
 * and partners follow the public partner wall rule so every dashboard on
 * the site shows the same organisations visitors can actually see.
 *
 * @return array{projects:int,active_projects:int,beneficiaries:int,districts:int,partners:int,sectors:int,provinces:int}
 */
function wrcProjectImpactSummary( bool $refresh = false ): array {
    static $cached = null;

    if ( is_array( $cached ) && !$refresh ) {
        return $cached;
    }

    $figures = wrcBeneficiaryFigures( $refresh );

    $summary = [
        'projects'        => 0,
        'active_projects' => 0,
        'beneficiaries'   => (int) $figures[ 'total' ],
        'districts'       => 0,
        'partners'        => 0,
        'sectors'         => 0,
        'provinces'       => 0,
    ];

    $pdo = $GLOBALS[ 'pdo' ] ?? null;
    if ( !( $pdo instanceof PDO ) ) {
        return $cached = $summary;
    }

    try {
        $row = $pdo->query(
            "SELECT COUNT(*) AS projects,
                    COUNT(CASE WHEN status = 'active' THEN 1 END) AS active_projects,
                    COUNT(DISTINCT NULLIF(province_id, 0)) AS provinces
               FROM projects
              WHERE is_active = 1"
        )->fetch( PDO::FETCH_ASSOC );

        $summary[ 'projects' ]        = (int) ( $row[ 'projects' ] ?? 0 );
        $summary[ 'active_projects' ] = (int) ( $row[ 'active_projects' ] ?? 0 );
        $summary[ 'provinces' ]       = (int) ( $row[ 'provinces' ] ?? 0 );

        // Sector count folds categories into the four programme sectors the
        // organisation reports against.
        $categoryRows = $pdo->query(
            "SELECT COUNT(*) AS projects, category
               FROM projects
              WHERE is_active = 1 AND category IS NOT NULL AND category <> ''
              GROUP BY category"
        )->fetchAll( PDO::FETCH_ASSOC );
        $sectorNames = [];
        foreach ( $categoryRows as $categoryRow ) {
            if ( (int) $categoryRow[ 'projects' ] > 0 ) {
                $sectorNames[ wrcProgrammeSector( (string) $categoryRow[ 'category' ] ) ] = true;
            }
        }
        $summary[ 'sectors' ] = count( $sectorNames );

        // A single district field can hold several places, e.g.
        // "Buner, Swabi & Nowshera", and "NMD" covers the six merged
        // districts. Expand and de-duplicate before counting.
        $locations = $pdo->query(
            "SELECT district FROM projects
              WHERE is_active = 1 AND district IS NOT NULL AND district <> ''"
        )->fetchAll( PDO::FETCH_COLUMN );

        $districts = [];
        foreach ( $locations as $location ) {
            foreach ( wrcPortfolioAreaDistricts( (string) $location ) as $districtKey => $districtName ) {
                $districts[ $districtKey ] = $districtName;
            }
        }
        $summary[ 'districts' ] = count( $districts );

        // Partners follow the exact rule the public partner wall renders by:
        // active funding and government organisations that have a logo, with
        // spelling variants folded. This is the single source every dashboard
        // reads, so the headline count always matches the logos visitors see.
        $partnerRows = $pdo->query(
            "SELECT name, partner_type, logo_path
               FROM partners
              WHERE is_active = 1
                AND partner_type IN ('funding', 'government')
              ORDER BY sort_order ASC"
        )->fetchAll( PDO::FETCH_ASSOC );

        $partnerKeys = [];
        foreach ( $partnerRows as $partnerRow ) {
            if ( !imageExists( (string) ( $partnerRow[ 'logo_path' ] ?? '' ) ) ) {
                continue;
            }
            $partnerKey = wrcPartnerAliasKey( (string) $partnerRow[ 'name' ] );
            if ( $partnerKey === '' || isset( $partnerKeys[ $partnerKey ] ) ) {
                continue;
            }
            $partnerKeys[ $partnerKey ] = true;
        }
        $summary[ 'partners' ] = count( $partnerKeys );
    } catch ( Throwable $error ) {
        return $cached = $summary;
    }

    return $cached = $summary;
}

/** Format a beneficiary count consistently: 1,046,208. */
function wrcFormatBeneficiaries( int $number ): string {
    return number_format( $number );
}

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// PROJECT TAXONOMY  (Organisation -> Category -> Sub-category)
//
// A project always belongs to one organisation (ZFA, Turkiye Diyanet, KP-TEVTA,
// Islamic Relief, ...). Each organisation owns its own category list ("Ramadan
// Food Packs", "Paramedic Training", ...), and each category can hold any
// number of sub-categories.
//
// projects.category deliberately keeps the public programme sector ("Health",
// "Food Security", ...) so the public filters, sector counters and the
// related-project logic never change; the taxonomy columns carry the detailed
// classification used by the admin.
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

/**
 * Programme sectors a category can be mapped to.
 *
 * These are the same nine programme titles the public site already groups by,
 * so mapping a category to a sector never invents a filter that visitors
 * cannot navigate to.
 *
 * @return string[]
 */
function wrcProjectSectorOptions(): array {
    global $pdo;

    static $options = null;
    if ( $options !== null ) {
        return $options;
    }

    $options = [];

    try {
        if ( $pdo instanceof PDO ) {
            $options = $pdo->query(
                'SELECT title FROM programs WHERE is_active = 1 ORDER BY sort_order ASC, title ASC'
            )->fetchAll( PDO::FETCH_COLUMN );
        }
    } catch ( Throwable $error ) {
        $options = [];
    }

    $fallback = [
        'Health',
        'Education',
        'WASH',
        'Food Security',
        'Nutrition',
        'Livelihood',
        'Emergency Response',
        'Disaster Risk Reduction',
        'Climate Resilience',
    ];

    foreach ( $fallback as $sector ) {
        if ( !in_array( $sector, $options, true ) ) {
            $options[] = $sector;
        }
    }

    $options = array_values( array_filter( array_map( 'trim', $options ), 'strlen' ) );

    return $options;
}

/**
 * Creates the taxonomy tables and the projects.* columns when they are missing.
 *
 * Safe to call on every request: the schema is checked first and nothing is
 * written when it already matches. Returns false when the database refused the
 * change (for example a read-only user), so callers can degrade gracefully.
 */
function wrcEnsureProjectTaxonomy( bool $seed = true ): bool {
    global $pdo;

    static $ready = false;
    if ( $ready ) {
        return true;
    }

    if ( ! ( $pdo instanceof PDO ) ) {
        return false;
    }

    try {
        $pdo->exec( <<<'SQL'
CREATE TABLE IF NOT EXISTS project_organizations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(191) NOT NULL,
    slug VARCHAR(191) NOT NULL,
    contact_email VARCHAR(191) NULL,
    website_url VARCHAR(500) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_project_organizations_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );

        $pdo->exec( <<<'SQL'
CREATE TABLE IF NOT EXISTS project_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    organization_id INT UNSIGNED NOT NULL,
    name VARCHAR(191) NOT NULL,
    slug VARCHAR(191) NOT NULL,
    sector VARCHAR(100) NOT NULL DEFAULT 'General',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_project_categories_slug (organization_id, slug),
    KEY idx_project_categories_org (organization_id),
    CONSTRAINT fk_project_categories_org FOREIGN KEY (organization_id)
        REFERENCES project_organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );

        $pdo->exec( <<<'SQL'
CREATE TABLE IF NOT EXISTS project_subcategories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(191) NOT NULL,
    slug VARCHAR(191) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_project_subcategories_slug (category_id, slug),
    KEY idx_project_subcategories_category (category_id),
    CONSTRAINT fk_project_subcategories_category FOREIGN KEY (category_id)
        REFERENCES project_categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL
        );

        $projectColumns = $pdo->query( 'SHOW COLUMNS FROM projects' )->fetchAll( PDO::FETCH_COLUMN );

        $addColumns = [];
        if ( !in_array( 'organization_id', $projectColumns, true ) ) {
            $addColumns[] = 'ADD COLUMN organization_id INT UNSIGNED NULL AFTER category';
        }
        if ( !in_array( 'category_id', $projectColumns, true ) ) {
            $addColumns[] = 'ADD COLUMN category_id INT UNSIGNED NULL AFTER organization_id';
        }
        if ( !in_array( 'subcategory_id', $projectColumns, true ) ) {
            $addColumns[] = 'ADD COLUMN subcategory_id INT UNSIGNED NULL AFTER category_id';
        }
        if ( $addColumns ) {
            $pdo->exec( 'ALTER TABLE projects ' . implode( ', ', $addColumns ) );
        }

        $projectIndexes = $pdo->query( 'SHOW INDEX FROM projects' )->fetchAll( PDO::FETCH_ASSOC );
        $indexNames     = array_column( $projectIndexes, 'Key_name' );

        $addIndexes = [];
        if ( !in_array( 'idx_projects_organization', $indexNames, true ) ) {
            $addIndexes[] = 'ADD KEY idx_projects_organization (organization_id)';
        }
        if ( !in_array( 'idx_projects_category', $indexNames, true ) ) {
            $addIndexes[] = 'ADD KEY idx_projects_category (category_id)';
        }
        if ( !in_array( 'idx_projects_subcategory', $indexNames, true ) ) {
            $addIndexes[] = 'ADD KEY idx_projects_subcategory (subcategory_id)';
        }
        if ( $addIndexes ) {
            $pdo->exec( 'ALTER TABLE projects ' . implode( ', ', $addIndexes ) );
        }
    } catch ( Throwable $error ) {
        error_log( 'WRC project taxonomy: schema update failed - ' . $error->getMessage() );
        return false;
    }

    $ready = true;

    if ( $seed ) {
        try {
            wrcSeedProjectTaxonomy();
        } catch ( Throwable $error ) {
            error_log( 'WRC project taxonomy: seeding failed - ' . $error->getMessage() );
        }
    }

    return true;
}

/**
 * Returns a slug that is unique inside its parent scope.
 *
 * Categories are unique per organisation and sub-categories per category, so
 * the same name ("Education") can exist under two organisations without the
 * two records colliding.
 */
function wrcUniqueTaxonomySlug( string $table, int $parentId, string $parentColumn, string $name, int $excludeId = 0 ): string {
    global $pdo;

    $base = createSlug( $name );
    if ( $base === '' ) {
        $base = 'item';
    }

    $slug   = $base;
    $suffix = 1;

    while ( true ) {
        $sql    = "SELECT COUNT(*) FROM `{$table}` WHERE slug = ?";
        $params = [ $slug ];

        if ( $parentColumn !== '' ) {
            $sql     .= " AND `{$parentColumn}` = ?";
            $params[] = $parentId;
        }
        if ( $excludeId > 0 ) {
            $sql     .= ' AND id != ?';
            $params[] = $excludeId;
        }

        $stmt = $pdo->prepare( $sql );
        $stmt->execute( $params );

        if ( !(int) $stmt->fetchColumn() ) {
            return $slug;
        }

        $suffix++;
        $slug = $base . '-' . $suffix;
    }
}

/**
 * Backfills the taxonomy for projects that are not classified yet.
 *
 * The organisation comes from the project's first recorded donor, the category
 * from its legacy category text. Nothing is overwritten: a project that an
 * administrator has already classified keeps its organisation, category and
 * sub-category - which is what makes a portfolio re-import safe.
 *
 * @return int Number of projects that received a classification.
 */
function wrcSeedProjectTaxonomy(): int {
    global $pdo;

    if ( ! ( $pdo instanceof PDO ) ) {
        return 0;
    }

    $organizationIds = [];
    foreach ( $pdo->query( 'SELECT id, name FROM project_organizations' )->fetchAll( PDO::FETCH_ASSOC ) as $organization ) {
        $organizationIds[ strtolower( trim( (string) $organization[ 'name' ] ) ) ] = (int) $organization[ 'id' ];
    }

    $ensureOrganization = static function ( string $name ) use ( $pdo, &$organizationIds ): int {
        $name = trim( $name );
        if ( $name === '' ) {
            $name = 'Welfare & Relief Committee (WRC)';
        }

        $key = strtolower( $name );
        if ( isset( $organizationIds[ $key ] ) ) {
            return $organizationIds[ $key ];
        }

        $stmt = $pdo->prepare(
            'INSERT INTO project_organizations (name, slug, sort_order, is_active) VALUES (?, ?, 0, 1)'
        );
        $stmt->execute( [ $name, wrcUniqueTaxonomySlug( 'project_organizations', 0, '', $name ) ] );

        return $organizationIds[ $key ] = (int) $pdo->lastInsertId();
    };

    $donorNames = $pdo->query(
        "SELECT DISTINCT donor_name FROM project_donors WHERE donor_name IS NOT NULL AND donor_name <> ''"
    )->fetchAll( PDO::FETCH_COLUMN );

    foreach ( $donorNames as $donorName ) {
        $ensureOrganization( (string) $donorName );
    }
    $ensureOrganization( 'Welfare & Relief Committee (WRC)' );

    $categoryIds = [];
    foreach ( $pdo->query( 'SELECT id, organization_id, name FROM project_categories' )->fetchAll( PDO::FETCH_ASSOC ) as $category ) {
        $categoryIds[ (int) $category[ 'organization_id' ] . '|' . strtolower( trim( (string) $category[ 'name' ] ) ) ] = (int) $category[ 'id' ];
    }

    $sectors = array_map( 'strtolower', wrcProjectSectorOptions() );

    $unclassified = $pdo->query(
        "SELECT p.id, p.category, p.organization_id, p.category_id,
                (SELECT d.donor_name FROM project_donors d WHERE d.project_id = p.id ORDER BY d.id ASC LIMIT 1) AS donor_name
           FROM projects p
          WHERE p.organization_id IS NULL OR p.category_id IS NULL"
    )->fetchAll( PDO::FETCH_ASSOC );

    if ( !$unclassified ) {
        return 0;
    }

    $update = $pdo->prepare( 'UPDATE projects SET organization_id = ?, category_id = ? WHERE id = ?' );
    $insertCategory = $pdo->prepare(
        'INSERT INTO project_categories (organization_id, name, slug, sector, sort_order, is_active) VALUES (?, ?, ?, ?, 0, 1)'
    );

    $updated = 0;

    foreach ( $unclassified as $project ) {
        $organizationId = (int) ( $project[ 'organization_id' ] ?? 0 );
        if ( $organizationId <= 0 ) {
            $organizationId = $ensureOrganization( (string) ( $project[ 'donor_name' ] ?? '' ) );
        }

        $categoryId = (int) ( $project[ 'category_id' ] ?? 0 );

        if ( $categoryId <= 0 ) {
            $categoryName = trim( (string) ( $project[ 'category' ] ?? '' ) );
            if ( $categoryName === '' ) {
                $categoryName = 'General';
            }

            $key = $organizationId . '|' . strtolower( $categoryName );

            if ( isset( $categoryIds[ $key ] ) ) {
                $categoryId = $categoryIds[ $key ];
            } else {
                $sector = in_array( strtolower( $categoryName ), $sectors, true ) ? $categoryName : 'General';

                $insertCategory->execute( [
                    $organizationId,
                    $categoryName,
                    wrcUniqueTaxonomySlug( 'project_categories', $organizationId, 'organization_id', $categoryName ),
                    $sector,
                ] );

                $categoryId = $categoryIds[ $key ] = (int) $pdo->lastInsertId();
            }
        }

        $update->execute( [ $organizationId, $categoryId, (int) $project[ 'id' ] ] );
        $updated++;
    }

    return $updated;
}

/**
 * @return array<int,array<string,mixed>>
 */
function wrcProjectOrganizations( bool $activeOnly = true ): array {
    global $pdo;

    try {
        $sql = 'SELECT * FROM project_organizations'
            . ( $activeOnly ? ' WHERE is_active = 1' : '' )
            . ' ORDER BY sort_order ASC, name ASC';

        return $pdo->query( $sql )->fetchAll( PDO::FETCH_ASSOC );
    } catch ( Throwable $error ) {
        return [];
    }
}

/**
 * @return array<int,array<string,mixed>>
 */
function wrcProjectCategories( ?int $organizationId = null, bool $activeOnly = true ): array {
    global $pdo;

    try {
        $conditions = [];
        $params     = [];

        if ( $organizationId !== null ) {
            $conditions[] = 'organization_id = ?';
            $params[]     = $organizationId;
        }
        if ( $activeOnly ) {
            $conditions[] = 'is_active = 1';
        }

        $sql = 'SELECT * FROM project_categories'
            . ( $conditions ? ' WHERE ' . implode( ' AND ', $conditions ) : '' )
            . ' ORDER BY sort_order ASC, name ASC';

        $stmt = $pdo->prepare( $sql );
        $stmt->execute( $params );

        return $stmt->fetchAll( PDO::FETCH_ASSOC );
    } catch ( Throwable $error ) {
        return [];
    }
}

/**
 * @return array<int,array<string,mixed>>
 */
function wrcProjectSubcategories( ?int $categoryId = null, bool $activeOnly = true ): array {
    global $pdo;

    try {
        $conditions = [];
        $params     = [];

        if ( $categoryId !== null ) {
            $conditions[] = 'category_id = ?';
            $params[]     = $categoryId;
        }
        if ( $activeOnly ) {
            $conditions[] = 'is_active = 1';
        }

        $sql = 'SELECT * FROM project_subcategories'
            . ( $conditions ? ' WHERE ' . implode( ' AND ', $conditions ) : '' )
            . ' ORDER BY sort_order ASC, name ASC';

        $stmt = $pdo->prepare( $sql );
        $stmt->execute( $params );

        return $stmt->fetchAll( PDO::FETCH_ASSOC );
    } catch ( Throwable $error ) {
        return [];
    }
}

/**
 * @return array<string,mixed>|null
 */
function wrcProjectCategoryById( int $id ): ?array {
    global $pdo;

    if ( $id <= 0 || ! ( $pdo instanceof PDO ) ) {
        return null;
    }

    try {
        $stmt = $pdo->prepare( 'SELECT * FROM project_categories WHERE id = ? LIMIT 1' );
        $stmt->execute( [ $id ] );
        $row = $stmt->fetch( PDO::FETCH_ASSOC );

        return $row ?: null;
    } catch ( Throwable $error ) {
        return null;
    }
}

/**
 * @return array<string,mixed>|null
 */
function wrcProjectSubcategoryById( int $id ): ?array {
    global $pdo;

    if ( $id <= 0 || ! ( $pdo instanceof PDO ) ) {
        return null;
    }

    try {
        $stmt = $pdo->prepare( 'SELECT * FROM project_subcategories WHERE id = ? LIMIT 1' );
        $stmt->execute( [ $id ] );
        $row = $stmt->fetch( PDO::FETCH_ASSOC );

        return $row ?: null;
    } catch ( Throwable $error ) {
        return null;
    }
}

/**
 * Nested organisation -> categories -> sub-categories tree.
 *
 * Consumed by the admin project form (cascading selects and the quick-add
 * dialogs) and by the categories screen.
 *
 * @return array<int,array<string,mixed>>
 */
function wrcProjectTaxonomyTree( bool $activeOnly = false ): array {
    $organizations = wrcProjectOrganizations( $activeOnly );
    $categories    = wrcProjectCategories( null, $activeOnly );
    $subcategories = wrcProjectSubcategories( null, $activeOnly );

    $subcategoriesByCategory = [];
    foreach ( $subcategories as $subcategory ) {
        $subcategoriesByCategory[ (int) $subcategory[ 'category_id' ] ][] = [
            'id'        => (int) $subcategory[ 'id' ],
            'name'      => (string) $subcategory[ 'name' ],
            'is_active' => (int) $subcategory[ 'is_active' ],
        ];
    }

    $categoriesByOrganization = [];
    foreach ( $categories as $category ) {
        $categoriesByOrganization[ (int) $category[ 'organization_id' ] ][] = [
            'id'            => (int) $category[ 'id' ],
            'name'          => (string) $category[ 'name' ],
            'sector'        => (string) $category[ 'sector' ],
            'is_active'     => (int) $category[ 'is_active' ],
            'subcategories' => $subcategoriesByCategory[ (int) $category[ 'id' ] ] ?? [],
        ];
    }

    $tree = [];
    foreach ( $organizations as $organization ) {
        $tree[] = [
            'id'         => (int) $organization[ 'id' ],
            'name'       => (string) $organization[ 'name' ],
            'is_active'  => (int) $organization[ 'is_active' ],
            'categories' => $categoriesByOrganization[ (int) $organization[ 'id' ] ] ?? [],
        ];
    }

    return $tree;
}

/**
 * Human readable classification of one project, e.g.
 * "Zakat Foundation of America (ZFA) > Food Security > Ramadan Food Packs".
 *
 * @param array<string,mixed> $project
 */
function wrcProjectClassificationLabel( array $project, string $separator = ' › ' ): string {
    global $pdo;

    $parts = [];

    $organizationId = (int) ( $project[ 'organization_id' ] ?? 0 );
    if ( $organizationId > 0 ) {
        try {
            $stmt = $pdo->prepare( 'SELECT name FROM project_organizations WHERE id = ? LIMIT 1' );
            $stmt->execute( [ $organizationId ] );
            $name = (string) $stmt->fetchColumn();
            if ( $name !== '' ) {
                $parts[] = $name;
            }
        } catch ( Throwable $error ) {
            // Classification is decorative on this path; never break a listing.
        }
    }

    $category = wrcProjectCategoryById( (int) ( $project[ 'category_id' ] ?? 0 ) );
    if ( $category ) {
        $parts[] = (string) $category[ 'name' ];
    }

    $subcategory = wrcProjectSubcategoryById( (int) ( $project[ 'subcategory_id' ] ?? 0 ) );
    if ( $subcategory ) {
        $parts[] = (string) $subcategory[ 'name' ];
    }

    return implode( $separator, $parts );
}

/**
 * USD -> PKR rate used by the donation form and the admin ledger.
 *
 * Kept in one place so the public form, the stored conversion and the
 * dashboard totals always agree.
 */
function wrcDonationUsdRate(): float {
    return 280.0;
}

/**
 * Donation currencies and their quick-pick amounts.
 *
 * @return array<string,array{label:string,symbol:string,presets:int[]}>
 */
function wrcDonationCurrencies(): array {
    return [
        'PKR' => [
            'label'   => 'Pakistani Rupee',
            'symbol'  => 'PKR',
            'presets' => [ 1000, 2500, 5000, 10000, 25000, 50000 ],
        ],
        'USD' => [
            'label'   => 'US Dollar',
            'symbol'  => '$',
            'presets' => [ 10, 25, 50, 100, 250, 500 ],
        ],
    ];
}

/** Convert a donation amount to PKR for the unified ledger total. */
function wrcDonationAmountPkr( float $amount, string $currency ): float {
    if ( strtoupper( $currency ) === 'USD' ) {
        return round( $amount * wrcDonationUsdRate(), 2 );
    }
    return round( $amount, 2 );
}

/** Human label for a stored payment method. */
function wrcPaymentMethodLabel( string $method ): string {
    $labels = [
        'bank'    => 'Bank Transfer',
        'easy'    => 'EasyPaisa / JazzCash',
        'payoneer' => 'Payoneer',
        'taptap'  => 'TapTap Send',
    ];
    $key = strtolower( trim( $method ) );
    return $labels[ $key ] ?? ucwords( str_replace( [ '_', '-' ], ' ', $key ) );
}

/** Programme sector keys used by the donation cards and the ledger. */
function wrcDonationCauses(): array {
    return [
        'health' => [
            'label'       => 'Health Care',
            'sector'      => 'Health',
            'icon'        => 'fa-heart-pulse',
            'image'       => 'assets/images/projects/medical-camp.png',
            'tagline'     => 'Medical care for families who cannot afford it',
            'description' => 'Fund free medical camps, maternal care and essential medicines so no family is turned away.',
            'impact'      => 'Every gift helps a patient receive care closer to home.',
        ],
        'water' => [
            'label'       => 'Clean Water',
            'sector'      => 'WASH',
            'icon'        => 'fa-droplet',
            'image'       => 'assets/images/projects/flood-swat.jpg',
            'tagline'     => 'Safe water within walking distance',
            'description' => 'Repair and install water points so children drink safe water instead of walking miles every day.',
            'impact'      => 'A working water point serves an entire neighbourhood.',
        ],
        'food' => [
            'label'       => 'Food & Relief',
            'sector'      => 'Food & Relief Distribution',
            'icon'        => 'fa-bowl-food',
            'image'       => 'assets/images/projects/ramadan-packages.png',
            'tagline'     => 'Dignified relief when it is needed most',
            'description' => 'Deliver food packs, clean drinking water and household kits to families displaced by floods and conflict.',
            'impact'      => 'One pack feeds a family through the hardest weeks.',
        ],
        'skills' => [
            'label'       => 'Skill Development',
            'sector'      => 'Skill Development',
            'icon'        => 'fa-graduation-cap',
            'image'       => 'assets/images/gallery/2+ (5).jpeg',
            'tagline'     => 'Training that turns into a real income',
            'description' => 'Support vocational and technical training so young people and women can earn a stable living.',
            'impact'      => 'A trained graduate supports a whole household.',
        ],
        'solar' => [
            'label'       => 'Hospital Solar Energy',
            'sector'      => 'Health',
            'icon'        => 'fa-solar-panel',
            'image'       => 'assets/images/projects/solarization.png',
            'tagline'     => 'Power that never cuts out',
            'description' => 'Solarize rural health facilities so lighting, vaccines and lifesaving equipment keep running.',
            'impact'      => 'Reliable power keeps a hospital open through every outage.',
            'project_slug' => 'smart-aid-solarization-cat-d-hospital-totakan-malakand-2023-2024',
        ],
        'general' => [
            'label'       => 'Where Most Needed',
            'sector'      => '',
            'icon'        => 'fa-hand-holding-heart',
            'image'       => 'assets/images/projects/ramadan-packages.png',
            'tagline'     => 'Let our field team decide',
            'description' => 'Give where the need is greatest today and our team will direct your gift to the most urgent community.',
            'impact'      => 'Flexible giving reaches needs as soon as they appear.',
        ],
    ];
}


/**
 * Resolve a stat label to one of the beneficiary figures.
 *
 * Returns the integer figure so callers can choose their own formatting
 * (counter targets must stay as raw digits, table values are comma-formatted).
 */
function wrcBeneficiaryFigureForLabel( string $label, array $figures ): ?int {
    $key = strtolower( preg_replace( '/\s+/', ' ', trim( $label ) ) );

    $map = [
        'beneficiaries reached'     => 'total',
        'beneficiaries'             => 'total',
        'total beneficiaries'       => 'total',
        'lives impacted'            => 'total',
        'people reached'            => 'total',
        'people impacted'           => 'total',
        'health'                    => 'health',
        'health beneficiaries'      => 'health',
        'healthcare visits'         => 'health',
        'healthcare'                => 'health',
        'skills'                    => 'skills',
        'skills beneficiaries'      => 'skills',
        'skill development'         => 'skills',
        'skill development beneficiaries' => 'skills',
        'education'                 => 'skills',
        'education beneficiaries'   => 'skills',
        'children enrolled'         => 'skills',
        'vocational training'       => 'skills',
        'food'                      => 'food',
        'food beneficiaries'        => 'food',
        'food & relief distribution' => 'food',
        'food & relief distribution beneficiaries' => 'food',
        'food packages distributed' => 'food',
        'food security'             => 'food',
        'wash'                      => 'wash',
        'wash beneficiaries'        => 'wash',
        'water wells installed'     => 'wash',
        'clean water'               => 'wash',
        'water & sanitation'        => 'wash',
    ];

    if ( !isset( $map[ $key ] ) ) {
        return null;
    }

    return (int) $figures[ $map[ $key ] ];
}

/**
 * Apply the live figures to a single stats entry (array) in any stored shape.
 * Existing value keys are rewritten; unknown labels are returned untouched.
 */
function wrcBeneficiaryApplyStatEntry( array $entry, array $figures ): array {
    $label = (string) ( $entry['label'] ?? $entry['stat_label'] ?? $entry['metric_label'] ?? '' );
    if ( $label === '' ) {
        return $entry;
    }

    $figure = wrcBeneficiaryFigureForLabel( $label, $figures );
    if ( $figure === null ) {
        return $entry;
    }

    foreach ( [ 'value', 'stat_value', 'metric_value', 'target' ] as $key ) {
        if ( !array_key_exists( $key, $entry ) ) {
            continue;
        }
        // Impact counters run parseInt() on data-target, so they stay raw digits.
        $entry[ $key ] = $key === 'target' ? (string) $figure : number_format( $figure );
    }

    return $entry;
}

/**
 * Walk a decoded JSON document (Impact content, homepage sections, geographic
 * content) and refresh every stats entry plus "over N people" prose.
 */
function wrcBeneficiaryApplyToTree( $node, array $figures ) {
    if ( is_string( $node ) ) {
        return preg_replace(
            '/over\s+[\d,]+\s+(?:people|lives)/i',
            'over ' . number_format( $figures['total'] ) . ' people',
            $node
        );
    }

    if ( !is_array( $node ) ) {
        return $node;
    }

    if ( isset( $node['label'] ) || isset( $node['stat_label'] ) || isset( $node['metric_label'] ) ) {
        $node = wrcBeneficiaryApplyStatEntry( $node, $figures );
    }

    foreach ( $node as $key => $child ) {
        if ( is_array( $child ) || is_string( $child ) ) {
            $node[ $key ] = wrcBeneficiaryApplyToTree( $child, $figures );
        }
    }

    return $node;
}

/**
 * Split the published total across the province cards.
 *
 * Projects that name a province contribute directly to it. Any remainder
 * (projects with no province set, or projects not yet imported) is shared in
 * proportion to the existing card values, so the cards always add up to the
 * published total exactly.
 *
 * @return array<int,int> province id => beneficiary count
 */
function wrcBeneficiaryProvinceSplit( PDO $pdo, int $total ): array {
    $provinces = $pdo->query(
        'SELECT id, beneficiaries_count FROM provinces ORDER BY sort_order ASC, id ASC'
    )->fetchAll( PDO::FETCH_ASSOC );

    if ( !$provinces ) {
        return [];
    }

    $assigned    = [];
    $assignedSum = 0;

    $rows = $pdo->query(
        'SELECT province_id, SUM(beneficiaries_count) AS total
           FROM projects
          WHERE is_active = 1 AND province_id IS NOT NULL AND beneficiaries_count > 0
          GROUP BY province_id'
    )->fetchAll( PDO::FETCH_ASSOC );

    foreach ( $rows as $row ) {
        $id = (int) $row['province_id'];
        $assigned[ $id ] = (int) $row['total'];
        $assignedSum += (int) $row['total'];
    }

    $remaining = max( 0, $total - $assignedSum );

    // Share the remainder across provinces that have no projects of their own.
    // If every province already has projects, spread it across all of them.
    $pool = [];
    foreach ( $provinces as $province ) {
        if ( !isset( $assigned[ (int) $province['id'] ] ) ) {
            $pool[] = $province;
        }
    }
    if ( !$pool ) {
        $pool = $provinces;
    }

    $weights   = [];
    $weightSum = 0;

    foreach ( $provinces as $province ) {
        $weights[ (int) $province['id'] ] = max( 0, (int) $province['beneficiaries_count'] );
    }
    foreach ( $pool as $province ) {
        $weightSum += $weights[ (int) $province['id'] ];
    }

    $targets = [];
    $allocated = 0;
    $poolIds = [];
    foreach ( $pool as $province ) {
        $poolIds[ (int) $province['id'] ] = true;
    }
    $lastPoolId = (int) $pool[ count( $pool ) - 1 ]['id'];

    foreach ( $provinces as $province ) {
        $id   = (int) $province['id'];
        $share = 0;

        if ( $remaining > 0 && isset( $poolIds[ $id ] ) ) {
            if ( $id === $lastPoolId ) {
                $share = $remaining - $allocated;
            } elseif ( $weightSum > 0 ) {
                $share = (int) round( $remaining * $weights[ $id ] / $weightSum );
            } else {
                $share = (int) round( $remaining / count( $pool ) );
            }
            $allocated += $share;
        }

        $targets[ $id ] = ( $assigned[ $id ] ?? 0 ) + $share;
    }

    return $targets;
}

/**
 * Re-publish the project-derived beneficiary figures into every
 * dashboard-managed table that stores a copy.
 *
 * Runs after a project is created, edited or deleted, and on every deployment.
 * Only beneficiary-labelled values are rewritten, so budgets, partner counts,
 * districts and other metrics are never touched. Failures are reported but
 * never interrupt the caller.
 *
 * @return array<int,string> list of what was updated
 */
function wrcSyncBeneficiaryStats( PDO $pdo ): array {
    $applied = [];

    // ------------------------------------- portfolio sector definitions -----
    // The Health Department portfolio is three facilities (RHC Peshawar,
    // Category-D Hospital Malakand and RHC Swabi). The NMD paramedic courses
    // are KP-TEVTA / FATA skills training, and the Totakan solarization is
    // facility infrastructure delivered with Smart Aid, so neither belongs in
    // the Health sector count.
    //
    // This is a fallback for projects that have no taxonomy category yet: once
    // an administrator classifies a project, the sector of its chosen category
    // is authoritative and must never be overwritten here.
    try {
        $sectorDefinitions = [
            'kp-tevta-pc1-paramedic-training-nmd-2021'                    => 'Education',
            'kp-tevta-nmd-paramedic-training-2021'                        => 'Education',
            'kp-tevta-nmd-paramedic-training-2022'                        => 'Education',
            'fata-da-paramedic-training-nmd-2016-2017'                    => 'Education',
            'fata-da-paramedic-training-nmd-2016-2018'                    => 'Education',
            'fata-da-paramedic-training-nmd-2018-2021'                    => 'Education',
            'smart-aid-solarization-cat-d-hospital-totakan-malakand-2023-2024' => 'Climate Resilience',
        ];
        $hasTaxonomyColumn = in_array(
            'category_id',
            $pdo->query( 'SHOW COLUMNS FROM projects' )->fetchAll( PDO::FETCH_COLUMN ),
            true
        );
        $sectorSql = 'UPDATE projects SET category = ? WHERE slug = ? AND category <> ?'
            . ( $hasTaxonomyColumn ? ' AND category_id IS NULL' : '' );
        $sectorUpdate = $pdo->prepare( $sectorSql );
        $sectorChanges = 0;
        foreach ( $sectorDefinitions as $sectorSlug => $sectorName ) {
            $sectorUpdate->execute( [ $sectorName, $sectorSlug, $sectorName ] );
            $sectorChanges += $sectorUpdate->rowCount();
        }
        if ( $sectorChanges ) {
            $applied[] = 'project sectors';
        }
    } catch ( Throwable $error ) {
        // Non-fatal.
    }

    $figures = wrcBeneficiaryFigures( true );
    $total   = number_format( $figures['total'] );

    $tableExists = static function ( string $table ) use ( $pdo ): bool {
        static $cache = [];
        if ( !isset( $cache[ $table ] ) ) {
            try {
                $statement = $pdo->prepare(
                    'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?'
                );
                $statement->execute( [ $table ] );
                $cache[ $table ] = (int) $statement->fetchColumn() > 0;
            } catch ( Throwable $error ) {
                $cache[ $table ] = false;
            }
        }
        return $cache[ $table ];
    };

    // ------------------------------------- programme sector copy ---------------
    try {
        $sectorCopy = [
            "healthcare service delivery, education and skills development, women's empowerment, humanitarian assistance, community development, and emergency response" => 'health, WASH, food and relief distribution, and skill development',
            'health, education, WASH, food security, and emergency response' => 'health, WASH, food and relief distribution, and skill development',
            'health, education, WASH, food security and emergency relief'   => 'health, WASH, food and relief distribution, and skill development',
            'health, education, WASH, food security, and emergency disaster relief' => 'health, WASH, food and relief distribution, and skill development',
        ];

        if ( $tableExists( 'projects_hero' ) ) {
            $row = $pdo->query( 'SELECT id, intro2 FROM projects_hero ORDER BY id LIMIT 1' )->fetch( PDO::FETCH_ASSOC );
            if ( $row ) {
                $intro = str_replace( array_keys( $sectorCopy ), array_values( $sectorCopy ), (string) $row['intro2'] );
                if ( $intro !== (string) $row['intro2'] ) {
                    $pdo->prepare( 'UPDATE projects_hero SET intro2 = ? WHERE id = ?' )->execute( [ $intro, $row['id'] ] );
                    $applied[] = 'portfolio intro copy';
                }
            }
        }

        // Old short sector names stored by the dashboard.
        $sectorLabelCopy = [
            'skills'              => 'Skill Development',
            'skills beneficiaries' => 'Skill Development',
            'food'                => 'Food & Relief Distribution',
            'food beneficiaries'  => 'Food & Relief Distribution',
        ];
        if ( $tableExists( 'impact_stats' ) ) {
            $relabel = $pdo->prepare( 'UPDATE impact_stats SET stat_label = ? WHERE LOWER(stat_label) = ?' );
            foreach ( $sectorLabelCopy as $oldLabel => $newLabel ) {
                $relabel->execute( [ $newLabel, $oldLabel ] );
                if ( $relabel->rowCount() ) {
                    $applied[] = 'impact sector labels';
                }
            }
        }
    } catch ( Throwable $error ) {
        // Non-fatal.
    }

    $updateLabelRows = static function ( string $table, string $labelColumn, string $valueColumn ) use ( $pdo, $figures, $tableExists ): int {
        if ( !$tableExists( $table ) ) {
            return 0;
        }

        $rows   = $pdo->query( "SELECT id, `{$labelColumn}` AS label FROM `{$table}`" )->fetchAll( PDO::FETCH_ASSOC );
        $update = $pdo->prepare( "UPDATE `{$table}` SET `{$valueColumn}` = ? WHERE id = ?" );
        $count  = 0;

        foreach ( $rows as $row ) {
            $figure = wrcBeneficiaryFigureForLabel( (string) $row['label'], $figures );
            if ( $figure === null ) {
                continue;
            }
            $update->execute( [ number_format( $figure ), $row['id'] ] );
            $count += $update->rowCount();
        }

        return $count;
    };

    // ---------------------------------------------------- Impact page JSON --
    if ( $tableExists( 'impact_content' ) ) {
        try {
            $row = $pdo->query( 'SELECT id, content FROM impact_content ORDER BY id LIMIT 1' )->fetch( PDO::FETCH_ASSOC );
            if ( $row && trim( (string) $row['content'] ) !== '' ) {
                $decoded = json_decode( (string) $row['content'], true );
                if ( is_array( $decoded ) ) {
                    $updated = wrcBeneficiaryApplyToTree( $decoded, $figures );
                    if ( $updated !== $decoded ) {
                        $pdo->prepare( 'UPDATE impact_content SET content = ? WHERE id = ?' )
                            ->execute( [ json_encode( $updated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), $row['id'] ] );
                        $applied[] = 'Impact page counters';
                    }
                }
            }
        } catch ( Throwable $error ) {
            // Keep going: a broken content row must not block the other pages.
        }
    }

    // ------------------------------------------- impact_stats (all pages) ---
    if ( $updateLabelRows( 'impact_stats', 'stat_label', 'stat_value' ) ) {
        $applied[] = 'impact stat tables';
    }

    // ------------------------------------------------ single-metric strips --
    $labelTables = [
        [ 'geographic_presence_stats', 'stat_label', 'stat_value' ],
        [ 'history_stats_items', 'stat_label', 'stat_value' ],
        [ 'contribute_why_stats', 'stat_label', 'stat_value' ],
        [ 'about_transparency_stats', 'stat_label', 'stat_value' ],
        [ 'projects_dashboard_metrics', 'metric_label', 'metric_value' ],
    ];

    foreach ( $labelTables as [ $table, $labelColumn, $valueColumn ] ) {
        try {
            if ( $updateLabelRows( $table, $labelColumn, $valueColumn ) ) {
                $applied[] = $table;
            }
        } catch ( Throwable $error ) {
            // Table may not exist on an older install; skip it.
        }
    }

    // ------------------------------------------ homepage / JSON sections ----
    if ( $tableExists( 'homepage_sections' ) ) {
        try {
            $sections = $pdo->query(
                'SELECT id, section_key, section_subtitle, content FROM homepage_sections'
            )->fetchAll( PDO::FETCH_ASSOC );

            $updateSection = $pdo->prepare(
                'UPDATE homepage_sections SET section_subtitle = ?, content = ? WHERE id = ?'
            );

            foreach ( $sections as $section ) {
                $subtitle = (string) ( $section['section_subtitle'] ?? '' );
                $content  = (string) ( $section['content'] ?? '' );
                $changed  = false;

                $newSubtitle = preg_replace(
                    '/over\s+[\d,]+\s+(?:people|lives)/i',
                    'over ' . $total . ' people',
                    $subtitle
                );
                if ( $newSubtitle !== null && $newSubtitle !== $subtitle ) {
                    $subtitle = $newSubtitle;
                    $changed  = true;
                }

                if ( trim( $content ) !== '' ) {
                    $decoded = json_decode( $content, true );
                    if ( is_array( $decoded ) ) {
                        $updated = wrcBeneficiaryApplyToTree( $decoded, $figures );
                        if ( $updated !== $decoded ) {
                            $content = json_encode( $updated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
                            $changed = true;
                        }
                    }
                }

                if ( $changed ) {
                    $updateSection->execute( [ $subtitle, $content, $section['id'] ] );
                    $applied[] = 'homepage section: ' . ( $section['section_key'] ?? $section['id'] );
                }
            }
        } catch ( Throwable $error ) {
            // Non-fatal.
        }
    }

    // --------------------------------------------- where-we-work content -----
    if ( $tableExists( 'where_we_work_content' ) ) {
        try {
            $row = $pdo->query( 'SELECT id, content FROM where_we_work_content ORDER BY id LIMIT 1' )->fetch( PDO::FETCH_ASSOC );
            if ( $row && trim( (string) $row['content'] ) !== '' ) {
                $decoded = json_decode( (string) $row['content'], true );
                if ( is_array( $decoded ) ) {
                    $updated = wrcBeneficiaryApplyToTree( $decoded, $figures );
                    if ( $updated !== $decoded ) {
                        $pdo->prepare( 'UPDATE where_we_work_content SET content = ? WHERE id = ?' )
                            ->execute( [ json_encode( $updated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), $row['id'] ] );
                        $applied[] = 'where-we-work content';
                    }
                }
            }
        } catch ( Throwable $error ) {
            // Non-fatal.
        }
    }

    // ---------------------------------------------------------- provinces ---
    try {
        $targets = wrcBeneficiaryProvinceSplit( $pdo, $figures['total'] );
        if ( $targets ) {
            $existing = [];
            foreach ( $pdo->query( 'SELECT id, beneficiaries_count FROM provinces' )->fetchAll( PDO::FETCH_ASSOC ) as $province ) {
                $existing[ (int) $province['id'] ] = (int) $province['beneficiaries_count'];
            }

            $updateProvince = $pdo->prepare( 'UPDATE provinces SET beneficiaries_count = ? WHERE id = ?' );
            $changed = 0;

            foreach ( $targets as $id => $count ) {
                if ( ( $existing[ $id ] ?? null ) === (int) $count ) {
                    continue;
                }
                $updateProvince->execute( [ $count, $id ] );
                $changed++;
            }

            if ( $changed ) {
                $applied[] = 'province beneficiary split';
            }
        }
    } catch ( Throwable $error ) {
        // Non-fatal.
    }

    // ------------------------------------------------ coverage counters ----
    try {
        $coverage = wrcProjectImpactSummary( true );
        $coverageValues = [
            'provinces covered'   => (string) $coverage['provinces'],
            'provinces'           => (string) $coverage['provinces'],
            'districts covered'   => (string) $coverage['districts'],
            'districts'           => (string) $coverage['districts'],
            'projects completed'  => (string) $coverage['projects'],
            'projects delivered'  => (string) $coverage['projects'],
            'projects'            => (string) $coverage['projects'],
            'programs'            => (string) $coverage['projects'],
            'programmes'          => (string) $coverage['projects'],
            'programme sectors'   => (string) $coverage['sectors'],
            'program sectors'     => (string) $coverage['sectors'],
            'sectors covered'     => (string) $coverage['sectors'],
            'active partners'     => (string) $coverage['partners'],
            'partners'            => (string) $coverage['partners'],
            'partner organisations' => (string) $coverage['partners'],
            'partner organizations' => (string) $coverage['partners'],
            'beneficiaries reached' => $total,
        ];

        $syncCoverage = static function ( string $table, string $labelColumn, string $valueColumn ) use ( $pdo, $tableExists, $coverageValues ): int {
            if ( !$tableExists( $table ) ) {
                return 0;
            }
            $rows = $pdo->query( "SELECT id, `{$labelColumn}` AS label FROM `{$table}`" )->fetchAll( PDO::FETCH_ASSOC );
            $update = $pdo->prepare( "UPDATE `{$table}` SET `{$valueColumn}` = ? WHERE id = ?" );
            $changed = 0;
            foreach ( $rows as $row ) {
                $label = strtolower( trim( (string) $row['label'] ) );
                if ( !isset( $coverageValues[ $label ] ) ) {
                    continue;
                }
                $update->execute( [ $coverageValues[ $label ], $row['id'] ] );
                $changed += $update->rowCount();
            }
            return $changed;
        };

        $coverageChanges  = $syncCoverage( 'impact_stats', 'stat_label', 'stat_value' );
        $coverageChanges += $syncCoverage( 'history_stats_items', 'stat_label', 'stat_value' );
        $coverageChanges += $syncCoverage( 'geographic_presence_stats', 'stat_label', 'stat_value' );
        $coverageChanges += $syncCoverage( 'contribute_why_stats', 'stat_label', 'stat_value' );
        $coverageChanges += $syncCoverage( 'causes_impact_stats', 'stat_label', 'stat_value' );
        if ( $coverageChanges ) {
            $applied[] = 'coverage counters';
        }
    } catch ( Throwable $error ) {
        // Non-fatal.
    }

    // ------------------------------------------------ legacy SDG copy -------
    if ( $tableExists( 'sdg_contributions' ) ) {
        try {
            $sdgCopy = [
                3 => number_format( $figures['health'] ) . ' health beneficiaries reached through free medical camps, clinical services and emergency care across ' . wrcProjectImpactSummary()['provinces'] . ' provinces.',
                4 => number_format( $figures['skills'] ) . ' skills beneficiaries trained through education, vocational and livelihood programmes.',
                5 => number_format( $figures['wash'] ) . ' WASH beneficiaries reached with clean water, sanitation and hygiene support.',
                2 => number_format( $figures['food'] ) . ' food beneficiaries reached through emergency food relief and nutrition support.',
            ];

            $current = [];
            foreach ( $pdo->query( 'SELECT sdg_goal_id, contribution_text FROM sdg_contributions' )->fetchAll( PDO::FETCH_ASSOC ) as $row ) {
                $current[ (int) $row['sdg_goal_id'] ] = (string) $row['contribution_text'];
            }

            $updateSdg = $pdo->prepare( 'UPDATE sdg_contributions SET contribution_text = ? WHERE sdg_goal_id = ?' );
            $changed   = 0;

            foreach ( $sdgCopy as $goalId => $text ) {
                if ( ( $current[ $goalId ] ?? null ) === $text ) {
                    continue;
                }
                $updateSdg->execute( [ $text, $goalId ] );
                $changed++;
            }

            if ( $changed ) {
                $applied[] = 'SDG contribution copy';
            }
        } catch ( Throwable $error ) {
            // Non-fatal.
        }
    }

    // ------------------------------------------------ annual impact news ----
    if ( $tableExists( 'news_articles' ) ) {
        try {
            $article = $pdo->query( 'SELECT id, title, content FROM news_articles WHERE id = 8 LIMIT 1' )->fetch( PDO::FETCH_ASSOC );
            if ( $article && strpos( (string) $article['title'], 'Beneficiaries Reached' ) !== false ) {
                $newTitle = 'WRC Releases 2025 Annual Impact Report: ' . $total . ' Beneficiaries Reached';
                $newBody  = '<p>WRC\'s annual impact report for 2025 confirms that <strong>' . $total . ' beneficiaries</strong> were reached through integrated development interventions across Pakistan.</p>'
                    . '<h2>Key Highlights</h2><ul>'
                    . '<li>' . $total . ' beneficiaries reached across all programme sectors</li>'
                    . '<li>Health programmes serving ' . number_format( $figures['health'] ) . ' beneficiaries</li>'
                    . '<li>Skills and livelihood initiatives reaching ' . number_format( $figures['skills'] ) . ' beneficiaries</li>'
                    . '<li>Food security assistance reaching ' . number_format( $figures['food'] ) . ' beneficiaries</li>'
                    . '<li>WASH projects reaching ' . number_format( $figures['wash'] ) . ' beneficiaries</li>'
                    . '</ul><p>The report demonstrates WRC\'s commitment to transparency and accountability, with detailed financial breakdowns and programme outcome measurements. Independent evaluations confirm the effectiveness of our integrated approach to community development.</p>';

                if ( $newTitle !== (string) $article['title'] || $newBody !== (string) $article['content'] ) {
                    $pdo->prepare( 'UPDATE news_articles SET title = ?, content = ? WHERE id = ?' )
                        ->execute( [ $newTitle, $newBody, $article['id'] ] );
                    $applied[] = 'annual impact article';
                }
            }
        } catch ( Throwable $error ) {
            // Non-fatal.
        }
    }

    // ------------------------------------- stale headline figures in copy ---
    // Older blog/press copy hardcoded the previous total (for example a story
    // titled "What 1,046,208 Lives Taught Us..."). Keep any 1,046,xxx headline
    // in line with the published total so the ticker and every page agree.
    if ( $tableExists( 'news_articles' ) ) {
        try {
            $rows = $pdo->query( 'SELECT id, title, excerpt, content FROM news_articles' )->fetchAll( PDO::FETCH_ASSOC );
            $updateNews = $pdo->prepare( 'UPDATE news_articles SET title = ?, excerpt = ?, content = ? WHERE id = ?' );
            $staleCount = 0;
            foreach ( $rows as $row ) {
                $title   = (string) $row['title'];
                $excerpt = (string) $row['excerpt'];
                $content = (string) $row['content'];
                $newTitle   = preg_replace( '/\b1,046,\d{3}\b/', $total, $title );
                $newExcerpt = preg_replace( '/\b1,046,\d{3}\b/', $total, $excerpt );
                $newContent = preg_replace( '/\b1,046,\d{3}\b/', $total, $content );
                if ( $newTitle !== $title || $newExcerpt !== $excerpt || $newContent !== $content ) {
                    $updateNews->execute( [ $newTitle, $newExcerpt, $newContent, $row['id'] ] );
                    $staleCount++;
                }
            }
            if ( $staleCount ) {
                $applied[] = 'stale headline figures';
            }
        } catch ( Throwable $error ) {
            // Non-fatal.
        }
    }

    return $applied;
}

/**
* Fetch active resources by type
*/

function getResourcesByType( string $type ): array {
    return getRows( 'resources', [ 'is_active' => 1, 'resource_type' => $type ], 'sort_order ASC' );
}

/**
* Fetch provinces
*/

function getProvinces(): array {
    return getRows( 'provinces', [ 'is_active' => 1 ], 'sort_order ASC' );
}

/**
* Fetch donation tiers
*/

function getDonationTiers(): array {
    return getRows( 'donation_tiers', [ 'is_active' => 1 ], 'sort_order ASC' );
}

/**
* Fetch active job listings
*/

function getActiveJobs(): array {
    return getRows( 'job_listings', [ 'is_active' => 1 ], 'posted_at DESC' );
}

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// SLUG GENERATION
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

function createSlug( string $text ): string {
    $text = strtolower( trim( $text ) );
    $text = preg_replace( '/[^a-z0-9-]/', '-', $text );
    $text = preg_replace( '/-+/', '-', $text );
    $text = trim( $text, '-' );
    return $text;
}

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// FORMATTING
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

function formatNumber( int $number ): string {
    if ( $number >= 1000000 ) {
        return number_format( $number / 1000000, 1 ) . 'M';
    }
    if ( $number >= 1000 ) {
        return number_format( $number / 1000, 0 ) . 'K';
    }
    return (string) $number;
}

function formatDate( string $date, string $format = 'M d, Y' ): string {
    return date( $format, strtotime( $date ) );
}

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// IMAGE HELPERS
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

/**
 * Split a stored image path from its optional focus point.
 *
 * The dashboard can save "path#x-y" so a wide or tall photo keeps its subject
 * in frame. The fragment is not part of the filename: it must never reach the
 * filesystem check or the image request, or the browser asks for a file that
 * cannot exist and the photo silently falls back to a placeholder.
 *
 * @return array{path:string,x:int,y:int}
 */
function splitImageFocus( string $path ): array {
    $path = trim( $path );

    if ( $path !== '' && preg_match( '/^(.*)#(\d{1,3})-(\d{1,3})$/', $path, $m ) && $m[ 1 ] !== '' ) {
        return [
            'path' => $m[ 1 ],
            'x'    => max( 0, min( 100, (int) $m[ 2 ] ) ),
            'y'    => max( 0, min( 100, (int) $m[ 3 ] ) ),
        ];
    }

    return [ 'path' => $path, 'x' => 50, 'y' => 50 ];
}

/**
 * Whether a stored image path still resolves to a file on disk.
 *
 * Admin uploads used to live inside the deploy tree, so every pipeline sync
 * wiped the files the admin had just uploaded while the database kept their
 * paths. A stale path renders as a broken image icon, so callers use this to
 * fall back to something sensible instead.
 *
 * Remote and inline (data:/blob:) images cannot be verified locally and are
 * assumed to be present.
 */
function imageExists( string $path ): bool {
    if ( trim( $path ) === '' ) {
        return false;
    }

    if ( preg_match( '~^(?:https?:)?//|^(?:data|blob):~i', $path ) ) {
        return true;
    }

    static $memo = [];
    if ( array_key_exists( $path, $memo ) ) {
        return $memo[ $path ];
    }

    // The dashboard stores an optional focus point as "path#x-y". That suffix
    // is metadata, not part of the filename, so it must not be checked on disk.
    $relative = ltrim( str_replace( '\\', '/', splitImageFocus( $path )[ 'path' ] ), '/' );

    // functions.php lives in includes/, so the project root is one level up.
    return $memo[ $path ] = is_file( dirname( __DIR__ ) . '/' . $relative );
}

/**
 * @param string $path     Stored path, absolute URL, or empty.
 * @param string $fallback Project-relative image used when $path is empty or
 *                         no longer exists on disk. Must be git-tracked, or it
 *                         disappears on the next deploy as well.
 */
function getImageUrl( string $path, string $fallback = 'assets/images/hero.jpg' ): string {
    if ( empty( $path ) ) {
        return siteUrl( $fallback );
    }

    if ( preg_match( '~^(?:https?:)?//|^(?:data|blob):~i', $path ) ) {
        return $path;
    }

    // Drop the dashboard's focus-point suffix before building the URL. It is
    // not part of the file and would otherwise 404 for every focused image.
    $path = splitImageFocus( $path )[ 'path' ];

    if ( strpos( $path, 'assets/' ) !== 0 && strpos( $path, 'uploads/' ) !== 0 ) {
        $path = 'assets/images/' . ltrim( $path, '/' );
    }

    // The stored path can outlive its file (see imageExists()). Serving a URL
    // that no longer resolves is a hard 404 and a broken image, so fall back
    // to a guaranteed-present, git-tracked asset instead.
    if ( !imageExists( $path ) ) {
        return siteUrl( $fallback );
    }

    return siteUrl( $path );
}

/**
 * The chairman portrait shared by the homepage and the Leadership page.
 *
 * The dashboard (Pages > Chairman's Message) owns this photo, so uploading a
 * new one must change both pages with no code edit. Both therefore read it
 * from here instead of hardcoding a file. The returned URL carries a version
 * taken from the file itself: the CDN otherwise keeps serving the previous
 * portrait for about a week after an upload.
 *
 * @return array{path: string, url: string, focus: array{x: int, y: int}}
 */
function wrcChairmanPortrait(): array {
    $fallback = 'assets/images/chairman-office.jpg';

    // image_path is what the editor writes today; hero_image holds older saves.
    $stored = '';
    $row = getRow( 'chairman_message' );
    if ( is_array( $row ) ) {
        $stored = trim( (string) ( $row[ 'image_path' ] ?? '' ) );
        if ( $stored === '' ) {
            $stored = trim( (string) ( $row[ 'hero_image' ] ?? '' ) );
        }
    }

    // A path that no longer resolves would render a broken image, so fall back
    // to the file that ships with the code (it is committed to the repository).
    if ( $stored === '' || !imageExists( $stored ) ) {
        $stored = $fallback;
    }

    $focus = splitImageFocus( $stored );
    if ( $stored === $fallback && strpos( $stored, '#' ) === false ) {
        // The shipped fallback has no focus suffix and its subject sits in the
        // top-right of the frame; that tuned crop applies to this file only.
        $focus = [ 'x' => 100, 'y' => 25 ];
    }

    // Version the URL by the file's mtime, so replacing an upload under the
    // same filename still busts every cache.
    $version  = '1';
    $relative = ltrim( str_replace( '\\', '/', $focus[ 'path' ] ), '/' );
    if ( preg_match( '~^(?:https?:)?//|^(?:data|blob):~i', $relative ) !== 1 ) {
        if ( strpos( $relative, 'assets/' ) !== 0 && strpos( $relative, 'uploads/' ) !== 0 ) {
            $relative = 'assets/images/' . ltrim( $relative, '/' );
        }
        $mtime = @filemtime( dirname( __DIR__ ) . '/' . $relative );
        if ( $mtime ) {
            $version = (string) $mtime;
        }
    }

    return [
        'path'  => $stored,
        'url'   => getImageUrl( $stored, $fallback ) . '?v=' . $version,
        'focus' => $focus,
    ];
}

/**
 * Year a gallery photo was taken, or null when it cannot be determined.
 *
 * Resolution order: the date embedded in the filename, then the EXIF capture
 * timestamp. Lookups are memoised in a small JSON file next to the gallery so
 * EXIF is read at most once per image; if that folder is not writable the
 * helper simply recomputes (the filename half needs no I/O at all).
 *
 * @return int|null
 */
function photoYear( string $path ) {
    static $cache = null;
    static $writable = null;

    if ( $path === '' ) {
        return null;
    }

    $cacheFile = dirname( __DIR__ ) . '/assets/images/gallery/.photo-years.json';

    if ( $cache === null ) {
        $cache = [];
        if ( is_file( $cacheFile ) ) {
            $stored = json_decode( (string) file_get_contents( $cacheFile ), true );
            if ( is_array( $stored ) ) {
                $cache = $stored;
            }
        }
    }

    if ( array_key_exists( $path, $cache ) ) {
        return $cache[ $path ] === null ? null : (int) $cache[ $path ];
    }

    $year = photoYearForPath( $path );

    $cache[ $path ] = $year;

    if ( $writable !== false && is_dir( dirname( $cacheFile ) ) ) {
        if ( @file_put_contents( $cacheFile, json_encode( $cache ) ) === false ) {
            $writable = false;
        }
    }

    return $year;
}

/**
 * Resolve the capture year for one path, without consulting the cache.
 *
 * Only the last 30 years are accepted, and year matches must sit on digit
 * boundaries, so numbers inside Facebook-style filenames (…88620210164_n.jpg)
 * are never mistaken for a capture date.
 *
 * @return int|null
 */
function photoYearForPath( string $path ): ?int {
    $name = basename( $path );
    $now  = (int) date( 'Y' );
    $min  = $now - 30;

    $plausible = static function ( $year ) use ( $min, $now ): ?int {
        $year = (int) $year;
        return ( $year >= $min && $year <= $now ) ? $year : null;
    };

    // Compact camera date: 20120211_162050.jpg, IMG-20230315-WA0012.jpg
    if ( preg_match( '/(?<!\d)((?:19|20)\d{2})(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])(?!\d)/', $name, $m ) ) {
        $year = $plausible( $m[1] );
        if ( $year !== null ) {
            return $year;
        }
    }

    // Separated date: WhatsApp Image 2020-08-19 at 1.08.53 PM.jpeg
    if ( preg_match( '/(?<!\d)((?:19|20)\d{2})[-_.\/](0[1-9]|1[0-2])[-_.\/](0[1-9]|[12]\d|3[01])(?!\d)/', $name, $m ) ) {
        $year = $plausible( $m[1] );
        if ( $year !== null ) {
            return $year;
        }
    }

    // Standalone year token: IMG-2023-something.jpg
    if ( preg_match( '/(?<!\d)((?:19|20)\d{2})(?!\d)/', $name, $m ) ) {
        $year = $plausible( $m[1] );
        if ( $year !== null ) {
            return $year;
        }
    }

    // EXIF capture timestamp, for camera originals with no date in the name.
    if ( function_exists( 'exif_read_data' ) ) {
        $absolute = dirname( __DIR__ ) . '/' . ltrim( $path, '/' );
        if ( is_file( $absolute ) ) {
            $tags = @exif_read_data( $absolute, 'ANY_TAG', true );
            if ( is_array( $tags ) ) {
                foreach ( [ 'EXIF' => [ 'DateTimeOriginal', 'DateTimeDigitized' ], 'IFD0' => [ 'DateTime' ] ] as $group => $keys ) {
                    foreach ( $keys as $key ) {
                        $value = $tags[ $group ][ $key ] ?? null;
                        if ( is_string( $value ) && preg_match( '/^((?:19|20)\d{2})[:\-]/', $value, $m ) ) {
                            $year = $plausible( $m[1] );
                            if ( $year !== null ) {
                                return $year;
                            }
                        }
                    }
                }
            }
        }
    }

    return null;
}

/**
* Upload an image file
*/

function uploadImage( array $file, string $destination = 'uploads/' ): ?string {
    $allowed = [ 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml' ];

    if ( !in_array( $file[ 'type' ], $allowed ) ) {
        return null;
    }

    if ( $file[ 'error' ] !== UPLOAD_ERR_OK ) {
        return null;
    }

    $ext = pathinfo( $file[ 'name' ], PATHINFO_EXTENSION );
    $filename = uniqid( 'img_' ) . '.' . $ext;
    $path = SITE_ROOT . '/' . $destination;

    if ( !is_dir( $path ) ) {
        mkdir( $path, 0755, true );
    }

    if ( move_uploaded_file( $file[ 'tmp_name' ], $path . $filename ) ) {
        return $destination . $filename;
    }

    return null;
}

function handleUpload( array $file, string $type = 'images' ): ?string {
    if ( $file[ 'error' ] !== UPLOAD_ERR_OK ) return null;

    $maxSize = $type === 'images' ? 5 * 1024 * 1024 : 20 * 1024 * 1024;
    if ( $file[ 'size' ] > $maxSize ) return null;

    $allowedImages = [ 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml' ];
    $allowedFiles = [ 'application/pdf', 'application/zip', 'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'text/plain', 'text/csv' ];

    if ( $type === 'images' && !in_array( $file[ 'type' ], $allowedImages ) ) return null;
    if ( $type === 'files' && !in_array( $file[ 'type' ], $allowedFiles ) ) return null;

    $ext = pathinfo( $file[ 'name' ], PATHINFO_EXTENSION );
    $filename = uniqid( $type === 'images' ? 'img_' : 'file_' ) . '.' . $ext;

    // uploads/ is git-ignored and outside the deploy source list, so admin
    // uploads survive every push. See admin/ajax-upload.php for the reasoning.
    $dir = $type === 'images' ? 'uploads/images/' : 'uploads/files/';
    $fullPath = __DIR__ . '/../' . $dir;

    if ( !is_dir( $fullPath ) ) {
        mkdir( $fullPath, 0755, true );
    }

    if ( move_uploaded_file( $file[ 'tmp_name' ], $fullPath . $filename ) ) {
        return $dir . $filename;
    }

    return null;
}

/**
* Safely store an attachment uploaded through a PUBLIC form ( CV, evidence ).
*
* Unlike handleUpload() this never trusts the browser-supplied content type:
* it enforces an extension allow-list, sniffs the real MIME type server side
* and rejects anything that could be executed by the web server.
*
* @return string|null Relative path such as 'assets/files/uploads/file_ab12.pdf'
*/

function uploadPublicAttachment( array $file ): ?string {
    if ( ( $file[ 'error' ] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK ) return null;

    $size = ( int ) ( $file[ 'size' ] ?? 0 );
    if ( $size <= 0 || $size > 20 * 1024 * 1024 ) return null;

    $tmp = $file[ 'tmp_name' ] ?? '';
    if ( $tmp === '' || !is_uploaded_file( $tmp ) ) return null;

    $allowedExt = [ 'pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'txt', 'csv', 'zip' ];
    $ext = strtolower( pathinfo( ( string ) ( $file[ 'name' ] ?? '' ), PATHINFO_EXTENSION ) );
    if ( !in_array( $ext, $allowedExt, true ) ) return null;

    $allowedMimes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
        'image/jpeg',
        'image/png',
        'text/plain',
        'text/csv',
    ];

    $mime = '';
    if ( function_exists( 'finfo_open' ) ) {
        $finfo = finfo_open( FILEINFO_MIME_TYPE );
        if ( $finfo ) {
            $mime = ( string ) finfo_file( $finfo, $tmp );
            finfo_close( $finfo );
        }
    }
    if ( $mime === '' ) {
        $mime = ( string ) ( $file[ 'type' ] ?? '' );
    }
    if ( !in_array( $mime, $allowedMimes, true ) ) return null;

    $dir = 'uploads/files/';
    $fullPath = __DIR__ . '/../' . $dir;
    if ( !is_dir( $fullPath ) && !@mkdir( $fullPath, 0755, true ) ) return null;

    $filename = 'file_' . bin2hex( random_bytes( 8 ) ) . '.' . $ext;
    if ( !move_uploaded_file( $tmp, $fullPath . $filename ) ) return null;

    return $dir . $filename;
}

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// RESPONSE HELPERS
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

function jsonResponse( array $data, int $statusCode = 200 ): void {
    http_response_code( $statusCode );
    header( 'Content-Type: application/json' );
    echo json_encode( $data );
    exit;
}

function redirect( string $url ): void {
    header( "Location: {$url}" );
    exit;
}

/**
 * Builds an international tel: value from a display number.
 *
 * "+92 (091) 9222780" becomes "+92919222780": separators are dropped and the
 * domestic trunk 0 after the country code is removed so the link dials from
 * any country.
 */
function phoneHref( ?string $phone ): string {
    $digits = preg_replace( '/\D+/', '', (string) $phone );
    if ( $digits === '' ) {
        return '';
    }
    if ( strpos( $digits, '0092' ) === 0 ) {
        $digits = substr( $digits, 2 );
    } elseif ( strpos( $digits, '920' ) === 0 ) {
        $digits = '92' . substr( $digits, 3 );
    } elseif ( $digits[ 0 ] === '0' ) {
        $digits = '92' . substr( $digits, 1 );
    }
    return '+' . $digits;
}

function isPost(): bool {
    return $_SERVER[ 'REQUEST_METHOD' ] === 'POST';
}

/**
 * Returns the posted value exactly as the author typed it.
 *
 * This deliberately does NOT run sanitize()/htmlspecialchars() on the way in.
 * Escaping belongs at the point of output, and every template that renders
 * stored content already escapes via sanitize() or htmlspecialchars(). Doing
 * it here as well double-encoded on every save: a plain apostrophe was stored
 * as "&#039;", and with repeated edits "&" compounded into "&amp;", then
 * "&amp;amp;", and further - which is what left visitors reading the literal
 * text "&amp;" in place of an ampersand. trim() is all that is wanted here.
 *
 * @see sanitize() - the matching escape, applied when rendering.
 */
function getPost( string $key, string $default = '' ): string {
    return isset( $_POST[ $key ] ) ? trim( (string) $_POST[ $key ] ) : $default;
}

function getPostRaw( string $key, string $default = '' ): string {
    return trim( $_POST[ $key ] ?? $default );
}

function getPostInt( string $key, int $default = 0 ): int {
    return isset( $_POST[ $key ] ) ? ( int ) $_POST[ $key ] : $default;
}

function getPostFloat( string $key, float $default = 0.0 ): float {
    return isset( $_POST[ $key ] ) ? ( float ) $_POST[ $key ] : $default;
}

function getGet( string $key, string $default = '' ): string {
    return isset( $_GET[ $key ] ) ? sanitize( $_GET[ $key ] ) : $default;
}

function insertRow( string $table, array $data ): int {
    global $pdo;
    $columns = implode( ', ', array_keys( $data ) );
    $placeholders = implode( ', ', array_fill( 0, count( $data ), '?' ) );
    $stmt = $pdo->prepare( "INSERT INTO `$table` ($columns) VALUES ($placeholders)" );
    $stmt->execute( array_values( $data ) );
    return ( int ) $pdo->lastInsertId();
}

/**
 * Drop any payload key the table does not actually have so inserts keep
 * working on databases that have not run the latest migration yet.
 * Returns the data unchanged when the table shape cannot be read.
 */
function wrcFilterColumns( string $table, array $data ): array {
    global $pdo;
    try {
        $columns = [];
        foreach ( $pdo->query( "SHOW COLUMNS FROM `$table`" ) as $column ) {
            $columns[ $column[ 'Field' ] ] = true;
        }
        if ( ! empty( $columns ) ) {
            return array_intersect_key( $data, $columns );
        }
    } catch ( Throwable $e ) {
        // Unknown table / no connection - pass through and let insertRow fail loudly.
    }
    return $data;
}

/**
 * Push a notification into the admin bell (admin_notifications table).
 * Never throws: a missing table must not break the public form that fired it.
 *
 * @param string $type  submission | donation | newsletter
 * @param string $link  Admin-relative page the bell should open on click.
 */
function wrcNotifyAdmin( string $type, string $title, string $message = '', string $link = 'submissions.php' ): void {
    global $pdo;
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO admin_notifications (type, title, message, link, is_read, created_at) VALUES (?, ?, ?, ?, 0, ?)'
        );
        $stmt->execute( [
            $type,
            mb_substr( $title, 0, 255 ),
            mb_substr( $message, 0, 500 ),
            $link,
            date( 'Y-m-d H:i:s' ),
        ] );
    } catch ( Throwable $e ) {
        error_log( 'wrcNotifyAdmin failed: ' . $e->getMessage() );
    }
}

function updateRow( string $table, array $data, array $conditions = [] ): bool {
    global $pdo;
    $set = [];
    $values = [];
    foreach ( $data as $col => $val ) {
        $set[] = "`$col` = ?";
        $values[] = $val;
    }
    $where = [];
    foreach ( $conditions as $col => $val ) {
        $where[] = "`$col` = ?";
        $values[] = $val;
    }
    $sql = "UPDATE `$table` SET " . implode( ', ', $set );
    if ( !empty( $where ) ) {
        $sql .= ' WHERE ' . implode( ' AND ', $where );
    }
    $stmt = $pdo->prepare( $sql );
    return $stmt->execute( $values );
}

function deleteRow( string $table, array $conditions = [] ): bool {
    global $pdo;
    $where = [];
    $values = [];
    foreach ( $conditions as $col => $val ) {
        $where[] = "`$col` = ?";
        $values[] = $val;
    }
    $sql = "DELETE FROM `$table`";
    if ( !empty( $where ) ) {
        $sql .= ' WHERE ' . implode( ' AND ', $where );
    }
    $stmt = $pdo->prepare( $sql );
    return $stmt->execute( $values );
}
