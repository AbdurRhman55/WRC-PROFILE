<?php
/**
 * WRC News & Media Center (Dynamic)
 * Sections: Hero, Latest News, Blog, Partner Photo Galleries, Video Gallery
 *
 * Partner-driven project galleries are the single photo experience (see
 * news/gallery.php). The legacy photo_gallery archive was removed so the
 * same project photographs are not listed twice on this page.
 */
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$base = siteBaseUrl();

// Fetch hero slides from dedicated table
$heroSlides = getRows('hero_sliders', ['page' => 'news', 'is_active' => 1], 'sort_order ASC');
if (empty($heroSlides)) {
    $heroSlides = [['title' => 'News & Media Center', 'subtitle' => 'Stay updated with the latest stories, reports, and media from our field operations.', 'image_path' => 'assets/images/hero/hero-slider-1.jpg', 'badge' => 'News & Media', 'cta_text' => 'Latest News', 'cta_link' => '#news']];
}

// Fetch active news articles. Blog posts have their own section below, so they
// are deliberately kept out of the news grid to avoid showing the same story twice.
$news = getRows('news_articles', "is_published = 1 AND category <> 'blog' ORDER BY published_at DESC");

// Latest blog stories for the preview strip below the news grid.
$blogSettings = getBlogSettings();
$blogPreview  = getBlogPosts(3);

// Partner-driven gallery preview. The full directory lives on news/gallery.php,
// but a short strip here keeps the News & Media landing page visually current.
$galleryPartners = wrcGalleryPartners();
$galleryPartnerPreview = [];
foreach ($galleryPartners as $galleryPartner) {
    if ((int) $galleryPartner['project_count'] < 1) {
        continue;
    }
    $galleryPartnerPreview[] = $galleryPartner;
    if (count($galleryPartnerPreview) >= 6) {
        break;
    }
}

// Category color map for news
$categoryColors = [
    'press_release' => 'bg-brandRed',
    'report'        => 'bg-teal-500',
    'story'         => 'bg-purple-500',
    'blog'          => 'bg-blue-500',
    'event'         => 'bg-amber-500',
];
$categoryLabels = [
    'press_release' => 'Press Release',
    'report'        => 'Report',
    'story'         => 'Story',
    'blog'          => 'Blog',
    'event'         => 'Event',
];

$pageTitle = 'News & Media Center | WRC';
$metaDescription = 'Stay informed with the latest updates from WRC. Browse news articles, photo galleries, and video reports from the field.';

include dirname(__DIR__) . '/includes/header.php';
?>

<main class="flex-grow">

<!-- HERO - FULL SCREEN -->
<?php
$firstSlide = $heroSlides[0];
$heroImage = !empty($firstSlide['image_path']) ? $firstSlide['image_path'] : 'assets/images/hero/hero-slider-1.jpg';
if (strpos($heroImage, 'assets/') !== 0 && strpos($heroImage, 'http') !== 0 && strpos($heroImage, 'uploads/') !== 0) {
    $heroImage = 'assets/images/' . $heroImage;
}
?>
<section class="relative w-full h-screen bg-ink-900 text-white overflow-hidden" id="news-hero">

    <!-- Hero Image -->
    <div class="absolute inset-0 z-0 w-full h-full">
        <img src="<?= $base ?><?= $heroImage ?>" alt="<?= sanitize($firstSlide['title'] ?? 'News & Media') ?>" class="absolute inset-0 w-full h-full object-cover" loading="eager">
    </div>

    <!-- Bottom Gradient for text readability only -->
    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent z-[1] pointer-events-none"></div>

    <!-- Hero Content - Centered vertically -->
    <div class="absolute inset-0 z-10 flex items-center pointer-events-none">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
            <div class="max-w-3xl pointer-events-auto">
                <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-bold uppercase tracking-widest bg-brandRed/90 text-white mb-4 backdrop-blur-sm">
                    <i class="fa-solid fa-newspaper"></i> <?= sanitize($firstSlide['badge'] ?? 'News & Media') ?>
                </span>
                <h1 class="text-4xl sm:text-5xl lg:text-6xl xl:text-7xl font-display font-bold leading-[1.1] mb-4 drop-shadow-lg">
                    <?= sanitize($firstSlide['title'] ?? 'News & Media Center') ?>
                </h1>
                <p class="text-lg sm:text-xl text-white/80 leading-relaxed mb-8 max-w-xl drop-shadow-sm">
                    <?= sanitize($firstSlide['subtitle'] ?? 'Stay updated with the latest stories from the field.') ?>
                </p>
                <div class="flex flex-wrap gap-4">
                    <a href="<?= $base ?><?= $firstSlide['cta_link'] ?? '#news' ?>" class="bg-brandRed hover:bg-brandRed-hover text-white font-bold text-sm px-8 py-4 rounded-xl shadow-lg shadow-brandRed/30 transition-all flex items-center gap-2 transform hover:-translate-y-0.5">
                        <?= sanitize($firstSlide['cta_text'] ?? 'Latest News') ?> <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                    <a href="<?= $base ?>news/gallery.php" class="bg-white/15 hover:bg-white/25 backdrop-blur-sm text-white font-bold text-sm px-8 py-4 rounded-xl border border-white/25 transition-all flex items-center gap-2 transform hover:-translate-y-0.5">
                        Photo Gallery <i class="fa-solid fa-images text-xs"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- LATEST NEWS -->
<section id="news" class="py-12 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
      <div>
        <span class="text-brandRed text-xs font-bold uppercase tracking-widest">Stay Updated</span>
        <h2 class="text-3xl sm:text-4xl font-display font-bold text-ink-900 mt-2">Latest <span class="text-brandRed">News</span></h2>
        <p class="text-slate-500 mt-3">Recent stories, reports, and updates from our operations.</p>
      </div>
    </div>

    <?php if (empty($news)): ?>
    <div class="text-center py-10 bg-slate-50 rounded-2xl">
      <i class="fa-solid fa-newspaper text-4xl text-slate-300 mb-4 block"></i>
      <h3 class="text-lg font-bold text-slate-700 mb-2">No news articles yet</h3>
      <p class="text-sm text-slate-400">Check back soon for the latest updates.</p>
    </div>
    <?php else: ?>
    <?php
      // The same article the load popup promotes — flag it in the list so a
      // reader who dismissed the popup can still find it again.
      $featuredSlug = null;
      if (isset($pdo)) {
        try {
          $featuredStmt = $pdo->query(
            'SELECT slug FROM news_articles
              WHERE is_published = 1 AND slug IS NOT NULL AND slug <> \'\'
                AND featured_image IS NOT NULL AND featured_image <> \'\'
              ORDER BY published_at DESC, id DESC LIMIT 1'
          );
          $featuredSlug = $featuredStmt ? $featuredStmt->fetchColumn() : null;
        } catch (Throwable $e) {
          $featuredSlug = null;
        }
      }
    ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
      <?php foreach ($news as $item): ?>
      <?php
        $cat = $item['category'] ?? 'story';
        $catColor = $categoryColors[$cat] ?? 'bg-slate-500';
        $catLabel = $categoryLabels[$cat] ?? ucfirst(str_replace('_', ' ', $cat));
        $newsImage = !empty($item['featured_image']) ? $item['featured_image'] : 'assets/images/hero/hero-slider-1.jpg';
        // uploads/ = dashboard upload (news form). Without this check the path
        // was mangled to assets/images/uploads/... and 404'd on the card.
        if (strpos($newsImage, 'assets/') !== 0 && strpos($newsImage, 'http') !== 0 && strpos($newsImage, 'uploads/') !== 0) {
            $newsImage = 'assets/images/' . $newsImage;
        }
        $itemUrl = $cat === 'blog'
            ? $base . 'news/blog-detail.php?slug=' . rawurlencode((string) ($item['slug'] ?? ''))
            : $base . 'news/detail.php?slug=' . rawurlencode((string) ($item['slug'] ?? ''));
      ?>
      <article class="bg-slate-50 rounded-2xl overflow-hidden border border-slate-100 hover:border-brandRed/20 hover:shadow-xl transition-all group program-card-hover">
        <div class="relative h-52 overflow-hidden">
          <img src="<?= $base ?><?= $newsImage ?>" alt="<?= sanitize($item['title'] ?? '') ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
          <span class="absolute top-3 left-3 <?= $catColor ?> text-white text-[10px] font-bold uppercase tracking-wider px-3 py-1 rounded-full"><?= sanitize($catLabel) ?></span>
          <?php if (!empty($featuredSlug) && ($item['slug'] ?? '') === $featuredSlug): ?>
          <span class="absolute top-3 right-3 bg-ink-900 text-white text-[10px] font-bold uppercase tracking-wider px-3 py-1 rounded-full flex items-center gap-1.5 shadow-lg">
            <i class="fa-solid fa-star text-[9px] text-amber-400"></i> Featured
          </span>
          <?php endif; ?>
        </div>
        <div class="p-6">
          <div class="flex items-center gap-3 text-xs text-slate-400 mb-3">
            <span class="flex items-center gap-1.5"><i class="fa-solid fa-calendar-days text-brandRed/60"></i> <?= formatDate($item['published_at'] ?? date('Y-m-d')) ?></span>
            <?php if (!empty($item['author'])): ?>
            <span class="flex items-center gap-1.5"><i class="fa-solid fa-user-pen text-brandRed/60"></i> <?= sanitize($item['author']) ?></span>
            <?php endif; ?>
          </div>
          <h3 class="text-lg font-bold text-ink-900 leading-snug mb-2 group-hover:text-brandRed transition-colors line-clamp-2"><?= sanitize($item['title'] ?? '') ?></h3>
          <p class="text-sm text-slate-500 leading-relaxed mb-4 line-clamp-3"><?= sanitize($item['excerpt'] ?? '') ?></p>
          <?php
            // Optional attachment uploaded with the article (admin/news-edit.php).
            // When present it is offered as a download chip beside Read More,
            // labelled and iconised by extension so a PDF reads as a PDF.
            $attPath  = trim((string) ($item['attachment'] ?? ''));
            $attClean = ltrim(str_replace('\\', '/', $attPath), '/');
            $attExt   = $attClean !== '' ? strtolower(pathinfo((string) parse_url($attClean, PHP_URL_PATH), PATHINFO_EXTENSION)) : '';
            $attLabel = $attExt !== '' ? strtoupper($attExt) : 'Attachment';
            $attIcon  = 'fa-file-lines';
            if ($attExt === 'pdf')                      $attIcon = 'fa-file-pdf';
            elseif (in_array($attExt, ['doc', 'docx'], true))    $attIcon = 'fa-file-word';
            elseif (in_array($attExt, ['xls', 'xlsx', 'csv'], true)) $attIcon = 'fa-file-excel';
            elseif (in_array($attExt, ['ppt', 'pptx'], true))    $attIcon = 'fa-file-powerpoint';
            elseif ($attExt === 'zip')                  $attIcon = 'fa-file-zipper';
          ?>
          <div class="flex items-center justify-between gap-3">
            <a href="<?= htmlspecialchars($itemUrl, ENT_QUOTES, 'UTF-8') ?>" class="text-brandRed text-sm font-semibold hover:underline flex items-center gap-1">Read More <i class="fa-solid fa-arrow-right text-[10px]"></i></a>
            <?php if ($attClean !== ''): ?>
            <a href="<?= $base ?><?= sanitize($attClean) ?>" download class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider bg-brandRed/10 text-brandRed hover:bg-brandRed hover:text-white px-3 py-1.5 rounded-full transition-colors">
              <i class="fa-solid <?= $attIcon ?> text-[10px]"></i> Download <?= sanitize($attLabel) ?>
            </a>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php if (!empty($blogPreview)): ?>
<!-- FROM THE BLOG -->
<section id="blog" class="py-12 bg-slate-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between mb-10">
      <div class="max-w-2xl">
        <span class="text-brandRed text-xs font-bold uppercase tracking-widest"><?= sanitize($blogSettings['intro_eyebrow'] ?: 'The WRC Blog') ?></span>
        <h2 class="text-3xl sm:text-4xl font-display font-bold text-ink-900 mt-2">From the <span class="text-brandRed">Blog</span></h2>
        <p class="text-slate-500 mt-3"><?= sanitize(mb_substr((string) ($blogSettings['intro_text'] ?? ''), 0, 170)) ?></p>
      </div>
      <a href="<?= $base ?>news/blog.php" class="inline-flex shrink-0 items-center gap-2 bg-ink-900 hover:bg-brandRed text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">
        Visit the blog <i class="fa-solid fa-arrow-right text-[10px]"></i>
      </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <?php foreach ($blogPreview as $blogPost): ?>
      <?php
        $blogPostImage   = getImageUrl((string) ($blogPost['featured_image'] ?? ''), 'assets/images/hero/news-hero.jpg');
        $blogPostTags    = getBlogTagList($blogPost['tags'] ?? '');
        $blogPostRead    = getBlogReadingTime((string) ($blogPost['content'] ?? ''));
        $blogPostExcerpt = getBlogExcerpt($blogPost, 140);
        $blogPostUrl     = getBlogPostUrl($blogPost);
      ?>
      <article class="group overflow-hidden rounded-2xl border border-slate-200 bg-white transition-all duration-300 hover:-translate-y-0.5 hover:border-brandRed/30 hover:shadow-xl">
        <a href="<?= $blogPostUrl ?>" class="relative block aspect-[16/10] overflow-hidden bg-ink-900">
          <img src="<?= htmlspecialchars($blogPostImage, ENT_QUOTES, 'UTF-8') ?>" alt="<?= sanitize($blogPost['title'] ?? 'Blog story') ?>" class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-105" loading="lazy">
          <div class="absolute inset-0 bg-gradient-to-t from-ink-900/60 via-transparent to-transparent"></div>
          <?php if (!empty($blogPostTags)): ?>
          <span class="absolute left-4 top-4 rounded-full bg-white/95 px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.12em] text-ink-900 backdrop-blur"><?= sanitize($blogPostTags[0]) ?></span>
          <?php endif; ?>
          <span class="absolute bottom-4 right-4 rounded-full bg-ink-900/80 px-2.5 py-1 text-[10px] font-semibold text-white backdrop-blur"><?= $blogPostRead ?> min</span>
        </a>
        <div class="p-5">
          <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-400">
            <span><i class="fa-solid fa-calendar-days mr-1 text-brandRed/60"></i><?= formatDate($blogPost['published_at'] ?? date('Y-m-d')) ?></span>
            <?php if (!empty($blogPost['author'])): ?>
            <span><i class="fa-solid fa-user-pen mr-1 text-brandRed/60"></i><?= sanitize($blogPost['author']) ?></span>
            <?php endif; ?>
          </div>
          <h3 class="mt-2 text-base font-bold text-ink-900 leading-snug group-hover:text-brandRed transition-colors line-clamp-2"><a href="<?= $blogPostUrl ?>"><?= sanitize($blogPost['title'] ?? '') ?></a></h3>
          <p class="mt-2 text-sm text-slate-500 leading-relaxed line-clamp-2"><?= sanitize($blogPostExcerpt) ?></p>
          <a href="<?= $blogPostUrl ?>" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.1em] text-brandRed hover:gap-2.5 transition-all">Read story <i class="fa-solid fa-arrow-right text-[9px]"></i></a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>


<!-- PARTNER PHOTO GALLERIES -->
<section id="photos" class="py-12 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-10">
      <div>
        <span class="text-brandRed text-xs font-bold uppercase tracking-widest">Visual Stories</span>
        <h2 class="text-3xl sm:text-4xl font-display font-bold text-ink-900 mt-2">Partner <span class="text-brandRed">Photo Galleries</span></h2>
        <p class="text-slate-500 mt-3 max-w-2xl">Choose a partner or donor to explore the projects they supported, then open any project to see its photographs with full context.</p>
      </div>
      <a href="<?= $base ?>news/gallery.php" class="inline-flex items-center gap-2 bg-ink-900 hover:bg-brandRed text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors shrink-0">
        Explore all galleries <i class="fa-solid fa-arrow-right text-[10px]"></i>
      </a>
    </div>

    <?php if (!empty($galleryPartnerPreview)): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($galleryPartnerPreview as $galleryPartner): ?>
      <?php
        $partnerCover = (string) ($galleryPartner['cover_path'] ?? '');
        $partnerLogo  = trim((string) ($galleryPartner['logo_path'] ?? ''));
        $partnerType  = (string) ($galleryPartner['partner_type'] ?? 'collaborator');
        $partnerInfo  = $galleryPartner['type_info'];
      ?>
      <a href="<?= $base ?>news/partner.php?slug=<?= rawurlencode((string) $galleryPartner['slug']) ?>" class="group bg-white rounded-2xl border border-slate-200 overflow-hidden hover:border-brandRed/30 hover:shadow-xl transition-all duration-300 flex flex-col">
        <div class="relative aspect-[16/10] bg-ink-900 overflow-hidden">
          <?php if ($partnerCover !== '' && imageExists($partnerCover)): ?>
          <img src="<?= $base ?><?= htmlspecialchars($partnerCover, ENT_QUOTES, 'UTF-8') ?>" alt="<?= sanitize($galleryPartner['name']) ?>" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" loading="lazy">
          <?php else: ?>
          <div class="absolute inset-0 bg-gradient-to-br from-ink-800 to-black"></div>
          <span class="absolute inset-0 flex items-center justify-center font-display font-semibold text-6xl text-white/10"><?= sanitize($galleryPartner['initials']) ?></span>
          <?php endif; ?>
          <div class="absolute inset-0 bg-gradient-to-t from-ink-900/90 via-ink-900/15 to-transparent"></div>
          <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 backdrop-blur px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-ink-900 shadow-sm">
            <i class="fa-solid <?= htmlspecialchars($partnerInfo['icon']) ?> text-brandRed text-[9px]"></i><?= htmlspecialchars($partnerInfo['short']) ?>
          </span>
          <div class="absolute left-4 right-4 bottom-4 flex items-end justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              <span class="w-10 h-10 rounded-xl bg-white shadow-lg p-1.5 flex items-center justify-center overflow-hidden shrink-0">
                <?php if ($partnerLogo !== '' && imageExists($partnerLogo)): ?>
                <img src="<?= $base ?><?= htmlspecialchars($partnerLogo, ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-full object-contain">
                <?php else: ?>
                <span class="font-display font-semibold text-xs text-ink-900"><?= sanitize($galleryPartner['initials']) ?></span>
                <?php endif; ?>
              </span>
              <div class="min-w-0">
                <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-white/60 mb-0.5">Partner</p>
                <h3 class="text-white font-display font-semibold text-base leading-tight truncate"><?= sanitize($galleryPartner['name']) ?></h3>
              </div>
            </div>
            <span class="w-8 h-8 rounded-full bg-white/15 border border-white/20 flex items-center justify-center text-white shrink-0 group-hover:bg-brandRed group-hover:border-brandRed transition-colors">
              <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </span>
          </div>
        </div>
        <div class="p-5 flex-1 flex flex-col">
          <p class="text-sm text-slate-500 leading-relaxed line-clamp-2"><?= sanitize($galleryPartner['description'] ?? 'A valued WRC partner supporting humanitarian work across Pakistan.') ?></p>
          <div class="mt-auto pt-4 flex items-center justify-between text-[11px] font-semibold text-slate-400 border-t border-slate-100 mt-4">
            <span><strong class="text-ink-900"><?= (int) $galleryPartner['project_count'] ?></strong> project<?= (int) $galleryPartner['project_count'] === 1 ? '' : 's' ?></span>
            <span><strong class="text-ink-900"><?= (int) $galleryPartner['photo_count'] ?></strong> photo<?= (int) $galleryPartner['photo_count'] === 1 ? '' : 's' ?></span>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="text-center py-10 bg-slate-50 rounded-2xl border border-slate-200">
      <i class="fa-solid fa-images text-4xl text-slate-300 mb-4 block"></i>
      <h3 class="text-lg font-bold text-slate-700 mb-2">Partner galleries are being prepared</h3>
      <p class="text-sm text-slate-400">Project photographs will appear here as soon as they are published.</p>
    </div>
    <?php endif; ?>
  </div>
</section>

</main>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
