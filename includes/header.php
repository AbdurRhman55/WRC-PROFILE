<?php
/**
* WRC Website - Header Include
* Outputs: <!DOCTYPE html> through </header> + mobile tray
*
* Usage: Set $base before including ( e.g., $base = '../' for sub-pages )
* The $pageTitle variable sets the <title> tag
*/

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// IMAGE FOCUS ( FOCAL POINT ) APPLIER
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// Every image field in the dashboard can store a focal point as a URL
// fragment on the path it already had: "uploads/images/photo.jpg#35-70"
// ( x% - y% ). No new column and no save-function change - and because
// browsers strip fragments before requesting a file, the picture keeps
// loading even where this applier does not run.
//
// Here the fragment is taken out of the markup and turned into
// object-position ( <img> ) or background-position ( inline
// background-image ), so each template keeps showing exactly the part of
// the photo the admin picked - without touching the 50-odd image tags
// spread across the public site.
if ( !function_exists( 'wrcApplyFocalPoints' ) ) {

    function wrcFocalImgTag( array $m ): string {
        $tag = $m[ 0 ];
        if ( !preg_match( '/\ssrc\s*=\s*("|\')(.*?)\1/is', $tag, $sm, PREG_OFFSET_CAPTURE ) ) return $tag;
        $url = $sm[ 2 ][ 0 ];
        $at  = $sm[ 2 ][ 1 ];
        if ( !preg_match( '/^(.*)#(\d{1,3})-(\d{1,3})$/', $url, $fm ) || $fm[ 1 ] === '' ) return $tag;
        $path = $fm[ 1 ];
        $x    = min( 100, (int) $fm[ 2 ] );
        $y    = min( 100, (int) $fm[ 3 ] );

        // 1. Drop the fragment from src - the file itself is never touched.
        //    The quotes already surround $url, so only the URL text itself
        //    is replaced ( offset points inside the opening quote ).
        $tag = substr_replace( $tag, $path, $at, strlen( $url ) );

        // 2. Remember the choice as object-position ( a later inline style
        //    wins over any object-* utility class the template carries ).
        $style = 'object-position:' . $x . '% ' . $y . '%;';
        if ( preg_match( '/\sstyle\s*=\s*("|\')(.*?)\1/is', $tag, $st, PREG_OFFSET_CAPTURE ) ) {
            $sv = $st[ 2 ][ 0 ];
            $so = $st[ 2 ][ 1 ];
            $tag = substr_replace( $tag, rtrim( $sv, " \t\n\r;" ) . ';' . $style, $so, strlen( $sv ) );
        } else {
            $tag = preg_replace( '/^<img/i', '<img style="' . $style . '"', $tag, 1 );
        }

        return $tag;
    }

    function wrcFocalStyleAttr( array $m ): string {
        $full  = $m[ 0 ];
        $outer = $m[ 1 ];
        $style = $m[ 2 ];
        if ( strpos( $style, '#' ) === false ) return $full;
        // Group 1 is the whole url( ... ) call so only it is rewritten -
        // the "background-image:" property name has to survive.
        if ( !preg_match( '/background-image\s*:\s*(url\(\s*(["\']?)([^)"\']*)\2\s*\))/i', $style, $bm ) ) return $full;
        $urlPart = $bm[ 1 ];
        $url     = $bm[ 3 ];
        if ( !preg_match( '/^(.*)#(\d{1,3})-(\d{1,3})$/', $url, $fm ) || $fm[ 1 ] === '' ) return $full;
        $path = $fm[ 1 ];
        $x    = min( 100, (int) $fm[ 2 ] );
        $y    = min( 100, (int) $fm[ 3 ] );

        // Re-quote with the opposite character to the surrounding attribute.
        $inner    = ( $outer === '"' ) ? "'" : '"';
        $newUrl   = 'url(' . $inner . $path . $inner . ')';
        $replaced = str_replace( $urlPart, $newUrl, $style );
        // One clean separator, whatever the template already ended with.
        $newStyle = rtrim( $replaced, " \t\n\r;" ) . ';background-position:' . $x . '% ' . $y . '%;';
        // Keep the head up to and including the opening quote; only the
        // value between the quotes is rewritten.
        $head     = substr( $full, 0, strpos( $full, $outer ) + 1 );

        return $head . $newStyle . $outer;
    }

    function wrcApplyFocalPoints( string $html ): string {
        if ( strpos( $html, '#' ) === false ) return $html;
        $out = preg_replace_callback( '/<img\b[^>]*>/i', 'wrcFocalImgTag', $html );
        if ( $out === null ) return $html;
        $out = preg_replace_callback( '/\bstyle\s*=\s*("|\')(.*?)\1/is', 'wrcFocalStyleAttr', $out );
        if ( $out === null ) return $html;

        return $out;
    }

    // Buffered from the very top of the public header so everything the
    // page renders after it ( body, footer ) is covered. The admin uses its
    // own header, so the dashboard never goes through this.
    if ( !defined( 'WRC_FOCAL_BUFFERED' ) ) {
        define( 'WRC_FOCAL_BUFFERED', 1 );
        ob_start( 'wrcApplyFocalPoints' );
    }
}

// Rewrite legacy internal links coming from CMS fields/older content to their
// canonical URLs before the page is sent to the browser or crawler.
if ( !defined( 'WRC_LINKS_BUFFERED' ) && function_exists( 'wrcNormalizeHtmlLinks' ) ) {
    define( 'WRC_LINKS_BUFFERED', 1 );
    ob_start( 'wrcNormalizeHtmlLinks' );
}

if ( !isset( $base ) ) $base = function_exists( 'siteBaseUrl' ) ? siteBaseUrl() : '/';
if ( !isset( $pageTitle ) ) $pageTitle = 'Welfare & Relief Committee (WRC) - Official NGO Portal';
if ( !isset( $metaDescription ) ) $metaDescription = 'Welfare & Relief Committee (WRC) delivers health, clean water, food relief, education and skills programmes for vulnerable communities across Pakistan.';

// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
// SEO META, CANONICAL, OPEN GRAPH + STRUCTURED DATA
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
if ( !isset( $metaRobots ) || trim( (string) $metaRobots ) === '' ) {
    $metaRobots = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
}
if ( !isset( $canonicalUrl ) ) {
    $canonicalUrl = function_exists( 'wrcCurrentCanonicalUrl' ) ? wrcCurrentCanonicalUrl() : '';
}
if ( !isset( $ogType ) || $ogType === '' ) $ogType = 'website';
if ( !isset( $ogImagePath ) || $ogImagePath === '' ) $ogImagePath = 'assets/images/hero.jpg';

$seoTitlePlain = trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( strip_tags( (string) $pageTitle ), ENT_QUOTES, 'UTF-8' ) ) );
$seoDescPlain  = trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( strip_tags( (string) $metaDescription ), ENT_QUOTES, 'UTF-8' ) ) );
if ( $seoDescPlain === '' ) {
    $seoDescPlain = $seoTitlePlain;
}
if ( mb_strlen( $seoDescPlain ) > 300 ) {
    $seoDescPlain = rtrim( mb_substr( $seoDescPlain, 0, 297 ) ) . '...';
}

$seoOrigin       = function_exists( 'siteOrigin' ) ? siteOrigin() : '';
$seoOgImage      = function_exists( 'wrcAbsoluteUrl' ) ? wrcAbsoluteUrl( (string) $ogImagePath ) : (string) $ogImagePath;
$seoSiteName     = 'Welfare & Relief Committee (WRC)';
$seoCanonical    = !empty( $canonicalUrl ) ? (string) $canonicalUrl : '';
$seoIs404        = isset( $seoIs404 ) && $seoIs404;

// Build one connected JSON-LD graph: NGO + WebSite on every page, WebPage
// for the current URL, then any page-specific blocks (Article, Breadcrumb...).
$seoGraph = [];
if ( $seoOrigin !== '' && !$seoIs404 ) {
    $seoLinkedinUrl = function_exists( 'getSetting' )
        ? trim( getSetting( 'linkedin_url', 'https://www.linkedin.com/company/145285731/' ) )
        : 'https://www.linkedin.com/company/145285731/';
    if ( $seoLinkedinUrl === '' ) {
        $seoLinkedinUrl = 'https://www.linkedin.com/company/145285731/';
    }
    // Never publish a private LinkedIn admin dashboard URL in public structured data.
    $seoLinkedinUrl = (string) preg_replace( '~/admin(?:/.*)?$~i', '/', $seoLinkedinUrl );

    $seoSameAs = [
        'https://www.facebook.com/wrc.org.pk',
        $seoLinkedinUrl,
        'https://www.instagram.com/wrc.pakistan',
        'https://x.com/WRC_Pakistan',
        'https://www.youtube.com/@WRC-Pakistan',
    ];
    $seoOrg = [
        '@type'        => 'NGO',
        '@id'          => $seoOrigin . '/#organization',
        'name'         => $seoSiteName,
        'alternateName'=> 'WRC',
        'url'          => $seoOrigin . '/',
        'logo'         => [
            '@type'      => 'ImageObject',
            '@id'        => $seoOrigin . '/#logo',
            'url'        => $seoOrigin . '/assets/images/logo.png',
            'contentUrl' => $seoOrigin . '/assets/images/logo.png',
        ],
        'image'        => [ '@id' => $seoOrigin . '/#logo' ],
        'description'  => 'Welfare & Relief Committee (WRC) is a non-profit humanitarian organization delivering health, WASH, food and relief distribution, and skill development programmes across Pakistan.',
        'foundingDate' => '2005',
        'email'        => function_exists( 'getSetting' ) ? getSetting( 'email', 'info@wrc.org.pk' ) : 'info@wrc.org.pk',
        'telephone'    => function_exists( 'getSetting' ) ? getSetting( 'phone', '' ) : '',
        'address'      => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => function_exists( 'getSetting' ) ? getSetting( 'address', '' ) : '',
            'addressLocality' => 'Peshawar',
            'addressRegion'   => 'Khyber Pakhtunkhwa',
            'addressCountry'  => 'PK',
        ],
        'areaServed'   => [ '@type' => 'Country', 'name' => 'Pakistan' ],
        'sameAs'       => $seoSameAs,
    ];
    $seoGraph[] = $seoOrg;
    $seoGraph[] = [
        '@type'      => 'WebSite',
        '@id'        => $seoOrigin . '/#website',
        'url'        => $seoOrigin . '/',
        'name'       => $seoSiteName,
        'publisher'  => [ '@id' => $seoOrigin . '/#organization' ],
        'inLanguage' => 'en',
        'potentialAction' => [
            '@type'       => 'SearchAction',
            'target'      => [
                '@type'       => 'EntryPoint',
                'urlTemplate' => $seoOrigin . '/news/blog.php?q={search_term_string}',
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ];

    if ( $seoCanonical !== '' ) {
        $seoGraph[] = [
            '@type'              => isset( $schemaType ) && $schemaType !== '' ? $schemaType : 'WebPage',
            '@id'                => $seoCanonical . '#webpage',
            'url'                => $seoCanonical,
            'name'               => $seoTitlePlain,
            'description'        => $seoDescPlain,
            'isPartOf'           => [ '@id' => $seoOrigin . '/#website' ],
            'about'              => [ '@id' => $seoOrigin . '/#organization' ],
            'inLanguage'         => 'en',
            'primaryImageOfPage' => [ '@type' => 'ImageObject', 'url' => $seoOgImage ],
        ];
    }

    if ( !empty( $schemaBlocks ) && is_array( $schemaBlocks ) ) {
        foreach ( $schemaBlocks as $schemaBlock ) {
            if ( is_array( $schemaBlock ) && $schemaBlock ) {
                $seoGraph[] = $schemaBlock;
            }
        }
    }
}
$seoJsonLd = '';
if ( $seoGraph ) {
    $seoJsonLd = (string) json_encode(
        [ '@context' => 'https://schema.org', '@graph' => $seoGraph ],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
}

// Detect current section for navbar active state
$currentFile = basename( $_SERVER[ 'PHP_SELF' ] );
$currentDir = basename( dirname( $_SERVER[ 'PHP_SELF' ] ) );
$navActive = 'home';
if ( $currentDir === 'about' || $currentFile === 'about' ) $navActive = 'about';
elseif ( $currentDir === 'our-work' || $currentDir === 'projects' ) $navActive = 'our-work';
elseif ( $currentDir === 'where-we-work' ) $navActive = 'where-we-work';
elseif ( $currentDir === 'impact' ) $navActive = 'impact';
elseif ( $currentDir === 'resources' ) $navActive = '';
elseif ( $currentDir === 'news' ) $navActive = 'news';
elseif ( $currentDir === 'get-involved' ) $navActive = 'get-involved';
elseif ( $currentDir === 'contact' ) $navActive = 'contact';
elseif ( $currentFile === 'index.php' && $currentDir === '' ) $navActive = 'home';
?>
<!DOCTYPE html>
<html lang = 'en'>
<head>
<meta charset = 'UTF-8'>
<meta name = 'viewport' content = 'width=device-width, initial-scale=1.0'>
<title><?= htmlspecialchars( $seoTitlePlain, ENT_QUOTES, 'UTF-8' ) ?></title>
<meta name = 'description' content = "<?= htmlspecialchars( $seoDescPlain, ENT_QUOTES, 'UTF-8' ) ?>">
<meta name = 'robots' content = "<?= htmlspecialchars( (string) $metaRobots, ENT_QUOTES, 'UTF-8' ) ?>">
<?php if ( $seoCanonical !== '' ): ?>
<link rel = 'canonical' href = "<?= htmlspecialchars( $seoCanonical, ENT_QUOTES, 'UTF-8' ) ?>">
<?php endif; ?>
<meta name = 'google-site-verification' content = 'PJ8lEHKy-H9pjD6Ve8jxe5ibJ-muG4vLhBM6GshQ6yY'>
<meta name = 'theme-color' content = '#ca0000'>

<!-- Open Graph -->
<meta property = 'og:locale' content = 'en_US'>
<meta property = 'og:type' content = "<?= htmlspecialchars( (string) $ogType, ENT_QUOTES, 'UTF-8' ) ?>">
<meta property = 'og:site_name' content = "<?= htmlspecialchars( $seoSiteName, ENT_QUOTES, 'UTF-8' ) ?>">
<meta property = 'og:title' content = "<?= htmlspecialchars( $seoTitlePlain, ENT_QUOTES, 'UTF-8' ) ?>">
<meta property = 'og:description' content = "<?= htmlspecialchars( $seoDescPlain, ENT_QUOTES, 'UTF-8' ) ?>">
<?php if ( $seoCanonical !== '' ): ?>
<meta property = 'og:url' content = "<?= htmlspecialchars( $seoCanonical, ENT_QUOTES, 'UTF-8' ) ?>">
<?php endif; ?>
<meta property = 'og:image' content = "<?= htmlspecialchars( $seoOgImage, ENT_QUOTES, 'UTF-8' ) ?>">
<meta property = 'og:image:alt' content = "<?= htmlspecialchars( $seoTitlePlain, ENT_QUOTES, 'UTF-8' ) ?>">
<?php if ( !empty( $articlePublishedTime ) ): ?>
<meta property = 'article:published_time' content = "<?= htmlspecialchars( (string) $articlePublishedTime, ENT_QUOTES, 'UTF-8' ) ?>">
<?php endif; ?>
<?php if ( !empty( $articleModifiedTime ) ): ?>
<meta property = 'article:modified_time' content = "<?= htmlspecialchars( (string) $articleModifiedTime, ENT_QUOTES, 'UTF-8' ) ?>">
<?php endif; ?>

<!-- Twitter / X -->
<meta name = 'twitter:card' content = 'summary_large_image'>
<meta name = 'twitter:title' content = "<?= htmlspecialchars( $seoTitlePlain, ENT_QUOTES, 'UTF-8' ) ?>">
<meta name = 'twitter:description' content = "<?= htmlspecialchars( $seoDescPlain, ENT_QUOTES, 'UTF-8' ) ?>">
<meta name = 'twitter:image' content = "<?= htmlspecialchars( $seoOgImage, ENT_QUOTES, 'UTF-8' ) ?>">
<?php if ( $seoJsonLd !== '' ): ?>
<script type = 'application/ld+json'><?= $seoJsonLd ?></script>
<?php endif; ?>

<!-- Tailwind CSS CDN -->
<script src = 'https://cdn.tailwindcss.com'></script>

<!-- Tailwind Configuration -->
<script>
tailwind.config = {
    theme: {
        extend: {
            colors: {
                brandRed: {
                    DEFAULT: '#ca0000',
                    hover: '#a30000',
                    light: '#fef2f2',
                }
                ,
                brand: {
                    50: '#f8fafc',
                    900: '#0f172a',
                    950: '#020617'
                }
                ,
                ink: {
                    900: '#0E1F27',
                    800: '#152C36',
                    700: '#1D3A47'
                }
                ,
                sand: {
                    50: '#FAF8F3',
                    100: '#F3EFE4'
                }
                ,
                gold: {
                    400: '#C89B3C',
                    500: '#B0862F',
                    600: '#8F6D26'
                }
                ,
                teal: {
                    500: '#2F6F62',
                    600: '#255A50'
                }
            }
            ,
            fontFamily: {
                display: [ 'Fraunces', 'serif' ],
                sans: [ 'Inter', 'sans-serif' ],
            }
            ,
            keyframes: {
                'pulse-glow': {
                    '0%, 100%': {
                        boxShadow: '0 0 8px rgba(202, 0, 0, 0.25)' }
                        ,
                        '50%': {
                            boxShadow: '0 0 15px rgba(202, 0, 0, 0.45)' }
                            ,
                        }
                        ,
                        'progress': {
                            from: {
                                width: '0%' }
                                ,
                            }
                            ,
                        }
                        ,
                        animation: {
                            'pulse-glow': 'pulse-glow 3s infinite',
                            'progress': 'progress 1.5s ease-out forwards',
                        }
                        ,
                    }
                }
            }
            </script>

            <!-- Font Awesome Icons -->
            <link rel = 'stylesheet' href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css'>

            <!-- Poppins + Partner section fonts -->
            <link rel = 'preconnect' href = 'https://fonts.googleapis.com'>
            <link rel = 'preconnect' href = 'https://fonts.gstatic.com' crossorigin>
            <link href = 'https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Inter:wght@400;500;600;700&display=swap' rel = 'stylesheet'>
            <?php
            // Version the stylesheet on its own mtime: custom.css is served with a
            // 7-day CDN cache, so without a version a returning visitor can keep the
            // old rules for a week and report "the new social rail / ticker is missing".
            $customCssV = @filemtime( dirname( __DIR__ ) . '/assets/css/custom.css' );
            // Same treatment for the logo — it is a binary the CDN will happily hold
            // on to, so a rebuilt mark needs its own token or the old one is served.
            if ( !isset( $logoV ) ) $logoV = @filemtime( dirname( __DIR__ ) . '/assets/images/logo.png' );
            ?>
            <link rel = 'stylesheet' href = "<?= $base ?>assets/css/custom.css?v=<?= $customCssV ? (string) $customCssV : '1' ?>">
            <?php if ( isset( $extraHead ) ) echo $extraHead;
            ?>

            </head>
            <body class = 'bg-slate-50 text-slate-800 flex flex-col min-h-screen'>

            <!-- TOP UTILITY BAR -->
            <div class = 'bg-black text-white text-xs py-2 border-b border-white/10 hidden lg:block w-full overflow-hidden'>
            <div class = 'w-full px-4 sm:px-6 lg:px-8 flex justify-between items-center'>
            <!-- Left group (537px) + address (535px) need ~1070px, which several lg+
                 viewports do not have. The address used to wrap onto a second line and
                 grow this bar to 49px, so it no longer matched the 33px news ticker
                 directly beneath the nav. nowrap on the left group and truncate on the
                 address hold the bar to a single 32px line at every lg+ width. -->
            <div class = 'flex items-center gap-5 shrink-0 whitespace-nowrap'>
            <span class = 'flex items-center gap-2'><i class = 'fa-solid fa-phone text-white text-[11px]'></i> <?= getSetting( 'phone' ) ?></span>
            <a href = 'https://wa.me/92325244422' target = '_blank' rel = 'noopener noreferrer' class = 'flex items-center gap-2 text-white hover:text-white/80 transition-colors'><i class = 'fa-brands fa-whatsapp text-[11px]'></i> 0325-2444422</a>
            <span class = 'flex items-center gap-2'><i class = 'fa-solid fa-envelope text-white text-[11px]'></i> <?= getSetting( 'email' ) ?></span>
            <span class = 'text-white/80'>|</span>
            <span class = 'text-white/90 font-medium'><i class = 'fa-solid fa-bullhorn text-white mr-1 text-[11px]'></i> <?= getSetting( 'emergency_banner' ) ?></span>
            </div>
            <div class = 'flex items-center gap-4 text-xs text-white min-w-0'>
            <span class = 'min-w-0 truncate'><i class = 'fa-solid fa-location-dot text-white text-[11px] mr-1.5'></i><?= getSetting( 'address' ) ?></span>
            </div>
            </div>
            </div>

            <!-- MAIN HEADER NAVIGATION -->
            <header class = 'sticky top-0 z-50 w-full bg-white/95 lg:bg-white/75 lg:backdrop-blur-xl border-b border-white/50 transition-all duration-300 shadow-sm'>
            <div class = 'w-full px-4 sm:px-6 lg:px-8'>
            <div class = 'flex items-center justify-between h-20 gap-4'>

            <!-- BRAND LOGO -->
            <a href = "<?= $base ?>" class = 'flex items-center gap-3 shrink-0 group'>
            <img src = "<?= $base ?>assets/images/logo.png?v=<?= $logoV ? (string) $logoV : '1' ?>" alt = 'WRC logo' class = 'w-32 h-18 transition-all group-hover:border-brandRed' />
            </a>

            <!-- DESKTOP NAVBAR LINKS -->
            <nav class = 'hidden lg:flex items-center gap-1 xl:gap-1.5 text-[11px] xl:text-xs font-medium text-slate-600'>

            <!-- 1. HOME -->
            <a href = "<?= $base ?>" class = "nav-link-item px-2.5 py-2 rounded-lg <?= $navActive === 'home' ? 'text-brandRed font-semibold' : 'hover:text-white hover:bg-slate-800/60' ?> transition-all">
            HOME
            </a>

            <!-- 2. ABOUT US -->
            <div class = 'nav-item-dropdown'>
            <a href = "<?= $base ?>about/" class = "nav-link-item px-2.5 py-2 rounded-lg <?= $navActive === 'about' ? 'text-brandRed font-semibold' : 'hover:text-white hover:bg-slate-800/60' ?> transition-all flex items-center gap-1">
            ABOUT US <i class = 'fa-solid fa-chevron-down text-[8px] opacity-60'></i>
            </a>
            <div class = 'dropdown-menu absolute top-full left-0 w-64 bg-white border border-gray-100 rounded-2xl shadow-xl p-3 text-slate-600 text-xs'>
            <div class = 'mb-1 px-2 text-[10px] font-bold text-slate-400 uppercase tracking-wider'>About WRC</div>
            <a href = "<?= $base ?>about/who-we-are.php" class = 'block px-3 py-1.5 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-circle-info w-4 text-center mr-1 text-slate-400'></i> Who We Are</a>
            <a href = "<?= $base ?>about/vision-mission-values.php" class = 'block px-3 py-1.5 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-bullseye w-4 text-center mr-1 text-slate-400'></i> Vision, Mission & Values</a>
            <a href = "<?= $base ?>about/history.php" class = 'block px-3 py-1.5 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-timeline w-4 text-center mr-1 text-slate-400'></i> Our History</a>

            <div class = 'mt-2 mb-1 px-2 text-[10px] font-bold text-slate-400 uppercase tracking-wider'>People & Governance</div>
            <a href = "<?= $base ?>about/organizational-structure.php" class = 'block px-3 py-1.5 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-sitemap w-4 text-center mr-1 text-slate-400'></i> Organizational Structure</a>
            <a href = "<?= $base ?>about/leadership.php" class = 'block px-3 py-1.5 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-user-tie w-4 text-center mr-1 text-slate-400'></i> Leadership</a>
            <a href = "<?= $base ?>about/team.php" class = 'block px-3 py-1.5 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-users w-4 text-center mr-1 text-slate-400'></i> Our Team</a>

            <div class = 'mt-2 mb-1 px-2 text-[10px] font-bold text-slate-400 uppercase tracking-wider'>Transparency</div>
            <a href = "<?= $base ?>about/policies-compliance.php" class = 'block px-3 py-1.5 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-shield-halved w-4 text-center mr-1 text-slate-400'></i> Policies & Compliance</a>
            <a href = "<?= $base ?>about/annual-reports.php" class = 'block px-3 py-1.5 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-file-invoice w-4 text-center mr-1 text-slate-400'></i> Annual Reports</a>

            <div class = 'mt-2 pt-2 border-t border-slate-100'>
            <a href = "<?= $base ?>contact/" class = 'block px-3 py-1.5 rounded-xl hover:bg-slate-800 hover:text-white transition-colors font-medium'><i class = 'fa-solid fa-address-book w-4 text-center mr-1 text-slate-400'></i> Contact Us</a>
            </div>
            </div>
            </div>

            <!-- 3. OUR WORK ( MEGA MENU ) -->
            <div class = 'nav-item-dropdown'>
            <a href = "<?= $base ?>our-work/" class = "nav-link-item px-2.5 py-2 rounded-lg <?= $navActive === 'our-work' ? 'text-brandRed font-semibold' : 'hover:text-white hover:bg-slate-800/60' ?> transition-all flex items-center gap-1">
            OUR WORK <i class = 'fa-solid fa-chevron-down text-[8px] opacity-60'></i>
            </a>
            <div class = 'dropdown-menu absolute top-full left-0 w-56 bg-white border border-gray-100 rounded-2xl shadow-xl p-2 text-slate-600 text-xs'>
            <a href = "<?= $base ?>projects/" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-folder-open mr-2 text-slate-400'></i> All Projects</a>
            <a href = "<?= $base ?>projects/#active" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-spinner mr-2 text-slate-400'></i> Active Projects</a>
            <a href = "<?= $base ?>projects/#completed" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-circle-check mr-2 text-slate-400'></i> Completed Projects</a>
            <a href = "<?= $base ?>our-work/" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-info-circle mr-2 text-slate-400'></i> About Our Work</a>
            <a href = "<?= $base ?>projects/#dashboard" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-chart-line mr-2 text-slate-400'></i> Project Dashboard</a>
            </div>
            </div>

            <!-- 4. WHERE WE WORK -->
            <div class = 'nav-item-dropdown'>
            <a href = "<?= $base ?>where-we-work/" class = "nav-link-item px-2.5 py-2 rounded-lg <?= $navActive === 'where-we-work' ? 'text-brandRed font-semibold' : 'hover:text-white hover:bg-slate-800/60' ?> transition-all flex items-center gap-1">
            WHERE WE WORK <i class = 'fa-solid fa-chevron-down text-[8px] opacity-60'></i>
            </a>
            <div class = 'dropdown-menu absolute top-full left-0 w-56 bg-white border border-gray-100 rounded-2xl shadow-xl p-2 text-slate-600 text-xs'>
            <a href = "<?= $base ?>where-we-work/#map" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-map-location-dot mr-2 text-slate-400'></i> Pakistan Map</a>
            <a href = "<?= $base ?>where-we-work/#kp" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-mountain mr-2 text-slate-400'></i> Khyber Pakhtunkhwa</a>
            <a href = "<?= $base ?>where-we-work/#punjab" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-wheat-awn mr-2 text-slate-400'></i> Punjab</a>
            <a href = "<?= $base ?>where-we-work/#districts" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-layer-group mr-2 text-slate-400'></i> District Coverage</a>
            </div>
            </div>

            <!-- 6. IMPACT -->
            <div class = 'nav-item-dropdown'>
            <a href = "<?= $base ?>impact/" class = "nav-link-item px-2.5 py-2 rounded-lg <?= $navActive === 'impact' ? 'text-brandRed font-semibold' : 'hover:text-white hover:bg-slate-800/60' ?> transition-all flex items-center gap-1">
            IMPACT <i class = 'fa-solid fa-chevron-down text-[8px] opacity-60'></i>
            </a>
            <div class = 'dropdown-menu absolute top-full left-0 w-56 bg-white border border-gray-100 rounded-2xl shadow-xl p-2 text-slate-600 text-xs'>
            <a href = "<?= $base ?>impact/#dashboard" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-chart-pie mr-2 text-slate-400'></i> Impact Dashboard</a>
            <a href = "<?= $base ?>impact/#stats" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-users-viewfinder mr-2 text-slate-400'></i> Beneficiary Statistics</a>
            <a href = "<?= $base ?>impact/#mne" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-clipboard-check mr-2 text-slate-400'></i> Monitoring & Evaluation</a>
            <a href = "<?= $base ?>impact/#case-studies" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-book-open-reader mr-2 text-slate-400'></i> Case Studies</a>
            <a href = "<?= $base ?>impact/#sdgs" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-globe mr-2 text-slate-400'></i> SDG Contributions</a>
            </div>
            </div>

            <!-- 7. NEWS & MEDIA -->
            <div class = 'nav-item-dropdown'>
            <a href = "<?= $base ?>news/" class = "nav-link-item px-2.5 py-2 rounded-lg <?= $navActive === 'news' ? 'text-brandRed font-semibold' : 'hover:text-white hover:bg-slate-800/60' ?> transition-all flex items-center gap-1">
            NEWS & MEDIA <i class = 'fa-solid fa-chevron-down text-[8px] opacity-60'></i>
            </a>
            <div class = 'dropdown-menu absolute top-full right-0 w-56 bg-white border border-gray-100 rounded-2xl shadow-xl p-2 text-slate-600 text-xs'>
            <a href = "<?= $base ?>news/#news" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-newspaper mr-2 text-slate-400'></i> Latest News</a>
            <a href = "<?= $base ?>news/blog.php" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-pen-nib mr-2 text-slate-400'></i> Blog</a>
            <a href = "<?= $base ?>news/gallery.php" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-images mr-2 text-slate-400'></i> Photo Gallery</a>
            </div>
            </div>

            <!-- 8. GET INVOLVED -->
            <div class = 'nav-item-dropdown'>
            <a href = "<?= $base ?>get-involved/" class = "nav-link-item px-2.5 py-2 rounded-lg <?= $navActive === 'get-involved' ? 'text-brandRed font-semibold' : 'hover:text-white hover:bg-slate-800/60' ?> transition-all flex items-center gap-1">
            GET INVOLVED <i class = 'fa-solid fa-chevron-down text-[8px] opacity-60'></i>
            </a>
            <div class = 'dropdown-menu absolute top-full right-0 w-56 bg-white border border-gray-100 rounded-2xl shadow-xl p-2 text-slate-600 text-xs'>
            <a href = "<?= $base ?>get-involved/contribute-with-us.php" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-handshake mr-2 text-slate-400'></i> Let’s Work Together</a>
            <a href = "<?= $base ?>get-involved/#volunteer" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-hands-holding-child mr-2 text-slate-400'></i> Volunteer</a>
            </div>
            </div>

            <!-- 9. CONTACT -->
            <div class = 'nav-item-dropdown'>
            <a href = "<?= $base ?>contact/" class = "nav-link-item px-2.5 py-2 rounded-lg <?= $navActive === 'contact' ? 'text-brandRed font-semibold' : 'hover:text-white hover:bg-slate-800/60' ?> transition-all flex items-center gap-1">
            CONTACT <i class = 'fa-solid fa-chevron-down text-[8px] opacity-60'></i>
            </a>
            <div class = 'dropdown-menu absolute top-full right-0 w-56 bg-white border border-gray-100 rounded-2xl shadow-xl p-2 text-slate-600 text-xs'>
            <a href = "<?= $base ?>contact/" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-envelope-open-text mr-2 text-slate-400'></i> Contact Us</a>
            <a href = "<?= $base ?>contact/#offices" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-building-user mr-2 text-slate-400'></i> Office Locations</a>
            <a href = "<?= $base ?>contact/#feedback" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-comment-dots mr-2 text-slate-400'></i> Feedback</a>
            <a href = "<?= $base ?>contact/#whistleblower" class = 'block px-3 py-2 rounded-xl hover:bg-slate-800 hover:text-white transition-colors'><i class = 'fa-solid fa-triangle-exclamation mr-2 text-slate-400'></i> Report a Concern</a>
            </div>
            </div>

            </nav>

            <!-- CTA CONTRIBUTE BUTTON -->
            <div class = 'hidden lg:flex items-center gap-3 shrink-0'>
            <a href = "<?= $base ?>get-involved/contribute-with-us.php" class = 'animate-pulse-glow bg-brandRed hover:bg-brandRed-hover text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-md transition-all flex items-center gap-1.5 uppercase tracking-wider'>
            <i class = 'fa-solid fa-handshake text-[10px]'></i> Let’s Work Together
            </a>
            </div>

            <!-- MOBILE MENU BUTTON -->
            <button id = 'mobile-menu-btn' class = 'mobile-menu-btn lg:hidden text-slate-900 p-2 rounded-lg relative z-[90]' aria-label = 'Toggle menu' aria-expanded = 'false' aria-controls = 'mobile-tray'>
            <span class = 'hamburger-line block w-6 h-0.5 bg-slate-900 mb-1.5'></span>
            <span class = 'hamburger-line block w-6 h-0.5 bg-slate-900 mb-1.5'></span>
            <span class = 'hamburger-line block w-6 h-0.5 bg-slate-900'></span>
            </button>
            </div>
            </div>

            <?php
            // LATEST NEWS TICKER
            // Headlines are read straight from news_articles, so anything published
            // on the news page appears here automatically. It sits inside <header>
            // (which is sticky) so it stays pinned under the nav while scrolling.
            $newsTicker = [];
            if ( isset( $pdo ) ) {
                try {
                    $newsTickerStmt = $pdo->query(
                        'SELECT slug, title, category FROM news_articles
                          WHERE is_published = 1 AND slug IS NOT NULL AND slug <> ""
                          ORDER BY published_at DESC, id DESC LIMIT 8'
                    );
                    $newsTicker = $newsTickerStmt ? $newsTickerStmt->fetchAll( PDO::FETCH_ASSOC ) : [];
                } catch ( Throwable $tickerError ) {
                    $newsTicker = [];
                }
            }

            $newsTickerLabels = [
                'press_release' => 'Press Release',
                'report'        => 'Report',
                'story'         => 'Story',
                'blog'          => 'Blog',
                'event'         => 'Event',
            ];
            ?>
            <?php if ( count( $newsTicker ) > 1 ): ?>
            <!-- LATEST NEWS TICKER -->
            <div class = 'news-ticker relative z-10 w-full border-t border-black/20' role = 'region' aria-label = 'Latest news headlines'>
            <div class = 'w-full px-4 sm:px-6 lg:px-8 flex items-stretch h-8'>

            <span class = 'news-ticker-label shrink-0 inline-flex items-center gap-2 bg-black/25 text-white text-[10px] font-bold uppercase tracking-[0.18em] px-3 sm:px-4'>
            <i class = 'fa-solid fa-bolt text-[9px]'></i><span class = 'hidden sm:inline'>Latest</span><span class = 'sm:hidden'>News</span>
            </span>

            <div class = 'news-ticker-viewport relative flex-1 overflow-hidden' style = '--ticker-duration: <?= max( 36, count( $newsTicker ) * 9 ) ?>s'>
            <div class = 'news-ticker-track items-center h-full'>
            <?php foreach ( [ 0, 1 ] as $tickerCopy ): ?>
            <?php foreach ( $newsTicker as $tickerItem ): ?>
            <a href = "<?= $base ?><?= ( $tickerItem[ 'category' ] ?? '' ) === 'blog' ? 'news/blog-detail.php?slug=' : 'news/detail.php?slug=' ?><?= rawurlencode( $tickerItem[ 'slug' ] ) ?>"
            class = 'news-ticker-item inline-flex items-center gap-2 shrink-0 h-full px-3 sm:px-4 text-[11px] sm:text-xs text-white/90 hover:text-white transition-colors group'
            <?= $tickerCopy === 1 ? 'aria-hidden="true" tabindex="-1"' : '' ?>>
            <span class = 'w-1 h-1 rounded-full bg-white/55 group-hover:bg-white shrink-0'></span>
            <span class = 'whitespace-nowrap font-medium'><?= sanitize( $tickerItem[ 'title' ] ) ?></span>
            <span class = 'text-[9px] uppercase tracking-wider text-white/85 whitespace-nowrap'><?= sanitize( $newsTickerLabels[ $tickerItem[ 'category' ] ] ?? ucfirst( str_replace( '_', ' ', (string) $tickerItem[ 'category' ] ) ) ) ?></span>
            </a>
            <?php endforeach; ?>
            <?php endforeach; ?>
            </div>
            </div>

            <a href = "<?= $base ?>news/" class = 'shrink-0 hidden sm:inline-flex items-center gap-1.5 pl-4 text-[10px] font-bold uppercase tracking-wider text-white/85 hover:text-white transition-colors border-l border-white/25 px-3 sm:px-4'>
            All News <i class = 'fa-solid fa-arrow-right text-[9px]'></i>
            </a>
            </div>
            </div>
            <?php endif; ?>
            </header>

            <!-- MOBILE SIDE TRAY -->
            <div id = 'mobile-tray-overlay' class = 'mobile-tray-overlay'></div>
            <div id = 'mobile-tray' class = 'mobile-tray' role = 'dialog' aria-modal = 'true' aria-label = 'Navigation menu'>
            <div class = 'mobile-tray-header'>
            <a href = "<?= $base ?>" class = 'flex items-center gap-2.5'>
            <img src = "<?= $base ?>assets/images/logo.png?v=<?= $logoV ? (string) $logoV : '1' ?>" alt = 'WRC logo' class = 'w-9 h-9 object-contain rounded-lg bg-slate-100 p-1' />
            <span class = 'text-sm font-bold text-slate-900 tracking-wide'>WRC</span>
            </a>
            <button id = 'mobile-tray-close' class = 'mobile-tray-close' aria-label = 'Close menu'>
            <i class = 'fa-solid fa-xmark text-base'></i>
            </button>
            </div>

            <div class = 'mobile-tray-body'>
            <nav class = 'mobile-tray-nav'>
            <a href = "<?= $base ?>" class = 'mobile-tray-link'>HOME</a>

            <button class = 'mobile-tray-accordion-btn' data-delay = '0.05'>
            <span>ABOUT US</span>
            <i class = 'acc-icon fa-solid fa-chevron-down'></i>
            </button>
            <div class = 'mobile-tray-submenu'><div>
            <a href = "<?= $base ?>about/who-we-are.php">Who We Are</a>
            <a href = "<?= $base ?>about/vision-mission-values.php">Vision, Mission & Values</a>
            <a href = "<?= $base ?>about/history.php">Our History</a>
            <a href = "<?= $base ?>about/leadership.php">Leadership</a>
            <a href = "<?= $base ?>about/organizational-structure.php">Organizational Structure</a>
            <a href = "<?= $base ?>about/team.php">Our Team</a>
            <a href = "<?= $base ?>about/policies-compliance.php">Policies & Compliance</a>
            <a href = "<?= $base ?>about/annual-reports.php">Annual Reports</a>
            </div></div>

            <button class = 'mobile-tray-accordion-btn' data-delay = '0.10'>
            <span>OUR WORK</span>
            <i class = 'acc-icon fa-solid fa-chevron-down'></i>
            </button>
            <div class = 'mobile-tray-submenu'><div>
            <a href = "<?= $base ?>our-work/">About Our Work</a>
            <a href = "<?= $base ?>projects/">All Projects</a>
            <a href = "<?= $base ?>projects/#active">Active Projects</a>
            <a href = "<?= $base ?>projects/#completed">Completed Projects</a>
            </div></div>

            <button class = 'mobile-tray-accordion-btn' data-delay = '0.15'>
            <span>PROJECTS</span>
            <i class = 'acc-icon fa-solid fa-chevron-down'></i>
            </button>
            <div class = 'mobile-tray-submenu'><div>
            <a href = "<?= $base ?>projects/#active">Active Projects</a>
            <a href = "<?= $base ?>projects/#completed">Completed Projects</a>
            <a href = "<?= $base ?>projects/#portfolio">Project Portfolio</a>
            <a href = "<?= $base ?>projects/#stories">Success Stories</a>
            <a href = "<?= $base ?>projects/#dashboard">Project Dashboard</a>
            </div></div>

            <button class = 'mobile-tray-accordion-btn' data-delay = '0.25'>
            <span>WHERE WE WORK</span>
            <i class = 'acc-icon fa-solid fa-chevron-down'></i>
            </button>
            <div class = 'mobile-tray-submenu'><div>
            <a href = "<?= $base ?>where-we-work/">Overview</a>
            <a href = "<?= $base ?>where-we-work/#map">Pakistan Map</a>
            <a href = "<?= $base ?>where-we-work/#kp">Khyber Pakhtunkhwa</a>
            <a href = "<?= $base ?>where-we-work/#punjab">Punjab</a>
            <a href = "<?= $base ?>where-we-work/#districts">District Coverage</a>
            </div></div>

            <button class = 'mobile-tray-accordion-btn' data-delay = '0.30'>
            <span>IMPACT</span>
            <i class = 'acc-icon fa-solid fa-chevron-down'></i>
            </button>
            <div class = 'mobile-tray-submenu'><div>
            <a href = "<?= $base ?>impact/">Impact Dashboard</a>
            <a href = "<?= $base ?>impact/#stats">Beneficiary Statistics</a>
            <a href = "<?= $base ?>impact/#mne">Monitoring & Evaluation</a>
            <a href = "<?= $base ?>impact/#case-studies">Case Studies</a>
            <a href = "<?= $base ?>impact/#sdgs">SDG Contributions</a>
            </div></div>

            <button class = 'mobile-tray-accordion-btn' data-delay = '0.35'>
            <span>NEWS & MEDIA</span>
            <i class = 'acc-icon fa-solid fa-chevron-down'></i>
            </button>
            <div class = 'mobile-tray-submenu'><div>
            <a href = "<?= $base ?>news/">Latest News</a>
            <a href = "<?= $base ?>news/blog.php">Blog</a>
            <a href = "<?= $base ?>news/gallery.php">Photo Gallery</a>
            </div></div>

            <button class = 'mobile-tray-accordion-btn' data-delay = '0.40'>
            <span>GET INVOLVED</span>
            <i class = 'acc-icon fa-solid fa-chevron-down'></i>
            </button>
            <div class = 'mobile-tray-submenu'><div>
            <a href = "<?= $base ?>get-involved/contribute-with-us.php">Let’s Work Together</a>
            <a href = "<?= $base ?>get-involved/#volunteer">Volunteer</a>
            </div></div>

            <button class = 'mobile-tray-accordion-btn' data-delay = '0.45'>
            <span>CONTACT</span>
            <i class = 'acc-icon fa-solid fa-chevron-down'></i>
            </button>
            <div class = 'mobile-tray-submenu'><div>
            <a href = "<?= $base ?>contact/">Contact Us</a>
            <a href = "<?= $base ?>contact/#offices">Office Locations</a>
            <a href = "<?= $base ?>contact/#feedback">Feedback</a>
            <a href = "<?= $base ?>contact/#whistleblower">Report a Concern</a>
            </div></div>
            </nav>
            </div>

            <div class = 'mobile-tray-footer'>
            <a href = "<?= $base ?>get-involved/contribute-with-us.php" class = 'mobile-tray-cta'>
            <i class = 'fa-solid fa-handshake text-xs'></i> Let’s Work Together
            </a>
            </div>
            </div>
