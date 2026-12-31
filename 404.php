<?php
/**
 * WRC Website - Branded 404 / Page Not Found
 *
 * Served by .htaccess (ErrorDocument 404 /404.php) and by wrcNotFound()
 * from dynamic templates when a slug is missing, invalid or unpublished.
 * Always returns a real HTTP 404 and noindex so Google never treats it as a
 * soft 404 or indexes the error page.
 */
if ( !defined( 'SITE_ROOT' ) ) {
    require_once __DIR__ . '/includes/config.php';
    require_once __DIR__ . '/includes/functions.php';
}

if ( !headers_sent() ) {
    http_response_code( 404 );
    header( 'X-Robots-Tag: noindex, follow', true );
}

$base = function_exists( 'siteBaseUrl' ) ? siteBaseUrl() : '/';
$pageTitle = 'Page Not Found (404) | Welfare & Relief Committee (WRC)';
$metaDescription = 'The page you were looking for could not be found. Explore WRC projects, programmes, news and ways to get involved, or return to the homepage.';
$metaRobots = 'noindex, follow';
$canonicalUrl = '';
$seoIs404 = true;

include __DIR__ . '/includes/header.php';
?>

<main class="flex-grow bg-sand-50">
  <section class="relative overflow-hidden bg-ink-900 text-white">
    <div class="absolute inset-0 opacity-25 bg-cover bg-center" style="background-image:url('<?= $base ?>assets/images/hero.jpg')"></div>
    <div class="absolute inset-0 bg-gradient-to-t from-ink-900 via-ink-900/85 to-ink-900/60"></div>
    <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-20 sm:py-24 text-center">
      <span class="inline-flex items-center gap-2 rounded-full bg-brandRed px-4 py-1.5 text-[10px] font-bold uppercase tracking-[0.2em] text-white mb-6">
        <i class="fa-solid fa-compass text-[10px]"></i> Error 404
      </span>
      <p class="font-display text-7xl sm:text-8xl font-bold leading-none text-white/90 mb-4">404</p>
      <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold leading-tight mb-5">
        This page could not be found
      </h1>
      <p class="max-w-2xl mx-auto text-base sm:text-lg text-white/70 leading-relaxed mb-9">
        The link may be broken, the page may have moved, or the item is no longer available.
        Use the links below to find what you need or return to the WRC homepage.
      </p>
      <div class="flex flex-wrap justify-center gap-3">
        <a href="<?= $base ?>" class="inline-flex items-center gap-2 rounded-xl bg-brandRed hover:bg-brandRed-hover px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-brandRed/25 transition-all">
          <i class="fa-solid fa-house text-xs"></i> Back to Home
        </a>
        <a href="<?= $base ?>our-work/" class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 px-6 py-3.5 text-sm font-semibold text-white transition-all">
          <i class="fa-solid fa-briefcase text-xs"></i> Our Work
        </a>
        <a href="<?= $base ?>contact/" class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 px-6 py-3.5 text-sm font-semibold text-white transition-all">
          <i class="fa-solid fa-envelope text-xs"></i> Contact Us
        </a>
      </div>
    </div>
  </section>

  <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <h2 class="text-xs font-bold uppercase tracking-[0.2em] text-slate-400 text-center mb-7">Popular sections</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <a href="<?= $base ?>projects/" class="group rounded-2xl border border-slate-200 bg-white p-5 hover:border-brandRed/40 hover:shadow-lg transition-all">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brandRed/10 text-brandRed mb-4"><i class="fa-solid fa-folder-open"></i></span>
        <h3 class="font-bold text-slate-900 mb-1">Projects</h3>
        <p class="text-xs text-slate-500 leading-relaxed">Explore WRC's humanitarian and development portfolio across Pakistan.</p>
      </a>
      <a href="<?= $base ?>news/" class="group rounded-2xl border border-slate-200 bg-white p-5 hover:border-brandRed/40 hover:shadow-lg transition-all">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brandRed/10 text-brandRed mb-4"><i class="fa-solid fa-newspaper"></i></span>
        <h3 class="font-bold text-slate-900 mb-1">News &amp; Media</h3>
        <p class="text-xs text-slate-500 leading-relaxed">Latest press releases, reports, stories and photo galleries.</p>
      </a>
      <a href="<?= $base ?>where-we-work/" class="group rounded-2xl border border-slate-200 bg-white p-5 hover:border-brandRed/40 hover:shadow-lg transition-all">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brandRed/10 text-brandRed mb-4"><i class="fa-solid fa-map-location-dot"></i></span>
        <h3 class="font-bold text-slate-900 mb-1">Where We Work</h3>
        <p class="text-xs text-slate-500 leading-relaxed">Districts and communities reached across Khyber Pakhtunkhwa and Punjab.</p>
      </a>
      <a href="<?= $base ?>get-involved/" class="group rounded-2xl border border-slate-200 bg-white p-5 hover:border-brandRed/40 hover:shadow-lg transition-all">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brandRed/10 text-brandRed mb-4"><i class="fa-solid fa-handshake"></i></span>
        <h3 class="font-bold text-slate-900 mb-1">Get Involved</h3>
        <p class="text-xs text-slate-500 leading-relaxed">Volunteer, partner with WRC or support a programme.</p>
      </a>
    </div>
  </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
