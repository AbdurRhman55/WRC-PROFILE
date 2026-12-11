<?php
/**
 * WRC Projects - Listing Page (Dynamic)
 * ALL content from database
 */
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$base = siteBaseUrl();

// Fetch projects sections from DB
$allSections = getRows('homepage_sections', '', '');
$projSections = [];
foreach ($allSections as $s) {
    if (str_starts_with($s['section_key'], 'projects_') || str_starts_with($s['section_key'], 'project_')) {
        $projSections[$s['section_key']] = $s;
    }
}

// Override with dedicated table data
$heroRow = getRow('projects_hero');
if ($heroRow) $projSections['projects_hero'] = ['section_key' => 'projects_hero', 'section_title' => $heroRow['section_title'] ?? '', 'section_subtitle' => $heroRow['section_subtitle'] ?? '', 'content' => json_encode($heroRow)];

$dashRow = getRow('projects_dashboard');
if ($dashRow) {
    global $pdo;
    // Single source of truth: every dashboard figure comes from
    // wrcProjectImpactSummary() so this page can never disagree with the
    // homepage, Our Work or History.
    $coverageStats = wrcProjectImpactSummary();
    $metrics = [
      ['icon' => 'fa-solid fa-folder-open', 'color' => 'brandRed', 'label' => 'Portfolio Projects', 'value' => number_format((int) $coverageStats['projects'])],
      ['icon' => 'fa-solid fa-users', 'color' => 'teal-500', 'label' => 'Beneficiaries Reached', 'value' => wrcFormatBeneficiaries((int) $coverageStats['beneficiaries'])],
      ['icon' => 'fa-solid fa-handshake', 'color' => 'blue-400', 'label' => 'Project Partners', 'value' => number_format((int) $coverageStats['partners'])],
      ['icon' => 'fa-solid fa-location-dot', 'color' => 'gold-400', 'label' => 'Districts Covered', 'value' => number_format((int) $coverageStats['districts'])],
    ];

    // Dynamic sector data: dashboard categories fold into the four programme
    // sectors WRC reports against (Health, WASH, Food & Relief Distribution,
    // Skill Development).
    global $pdo;
    $sectorColors = [
        'Health'                     => '#ef4444',
        'WASH'                       => '#06b6d4',
        'Food & Relief Distribution' => '#f59e0b',
        'Skill Development'          => '#8b5cf6',
    ];
    $catStmt = $pdo->query("SELECT category, COUNT(*) as cnt FROM projects WHERE is_active = 1 AND category != '' GROUP BY category");
    $catRows = $catStmt->fetchAll(PDO::FETCH_ASSOC);
    $sectorCounts = [];
    foreach ($catRows as $catRow) {
        $sectorName = wrcProgrammeSector((string) $catRow['category']);
        $sectorCounts[$sectorName] = ($sectorCounts[$sectorName] ?? 0) + (int) $catRow['cnt'];
    }
    arsort($sectorCounts);
    $totalCatProjects = array_sum($sectorCounts);
    $sectors = [];
    foreach ($sectorCounts as $sectorName => $sectorCount) {
        $sectors[] = [
            'name' => $sectorName,
            'color' => $sectorColors[$sectorName] ?? '#64748b',
            'count' => $sectorCount,
            'percent' => $totalCatProjects > 0 ? round(($sectorCount / $totalCatProjects) * 100) : 0,
        ];
    }

    $projSections['projects_dashboard'] = ['section_key' => 'projects_dashboard', 'section_title' => $dashRow['section_title'], 'section_subtitle' => $dashRow['subtitle'] ?? '', 'content' => json_encode(['subtitle' => $dashRow['subtitle'], 'metrics' => $metrics, 'sectors' => $sectors])];
}

$ctaRow = getRow('projects_cta');
if ($ctaRow) $projSections['projects_cta'] = ['section_key' => 'projects_cta', 'section_title' => $ctaRow['section_title'], 'section_subtitle' => $ctaRow['section_subtitle'] ?? '', 'content' => json_encode($ctaRow)];

// Parse section JSON
$heroData = isset($projSections['projects_hero']) ? json_decode($projSections['projects_hero']['content'], true) : [];
$dashData = isset($projSections['projects_dashboard']) ? json_decode($projSections['projects_dashboard']['content'], true) : [];
$ctaData = isset($projSections['projects_cta']) ? json_decode($projSections['projects_cta']['content'], true) : [];

// Fetch projects from DB
$activeProjects = getRows('projects', ['status' => 'active', 'is_active' => 1], 'sort_order ASC');
$completedProjects = getRows('projects', ['status' => 'completed', 'is_active' => 1], 'sort_order ASC');

// Fetch unique sectors from the portfolio (dashboard categories fold into the
// four programme sectors used across the site).
global $pdo;
$catStmt = $pdo->query("SELECT DISTINCT category FROM projects WHERE is_active = 1 AND category != '' ORDER BY category ASC");
$projectCategories = [];
foreach ($catStmt->fetchAll(PDO::FETCH_COLUMN) as $rawCategory) {
    $sectorName = wrcProgrammeSector((string) $rawCategory);
    if ($sectorName !== '') {
        $projectCategories[$sectorName] = $sectorName;
    }
}
$projectCategories = array_values($projectCategories);
sort($projectCategories);

// Flat, lowercase search index backing the projects search box: title, sector,
// status, location and summary all matched by a single keyword.
$projectSearchIndex = static function (array $project): string {
    $haystack = implode(' ', [
        $project['title'] ?? '',
        $project['category'] ?? '',
        wrcProgrammeSector((string) ($project['category'] ?? '')),
        $project['status'] ?? '',
        $project['location_details'] ?? '',
        $project['district'] ?? '',
        $project['description'] ?? '',
        $project['overview'] ?? '',
    ]);
    $haystack = trim(preg_replace('/\s+/', ' ', strip_tags($haystack)));
    return function_exists('mb_strtolower') ? mb_strtolower($haystack, 'UTF-8') : strtolower($haystack);
};

// Compute quick stats
$totalProjects = count($activeProjects) + count($completedProjects);
$totalCompleted = count($completedProjects);
$totalActive = count($activeProjects);
// Provinces covered are the provinces that hold a live project.
$provinceCount = (int) wrcProjectImpactSummary()['provinces'];

// Fetch success stories
$successStories = getRows('success_stories', ['is_active' => 1], 'sort_order ASC', 3);

// Hero copy (dashboard-managed, approved wording as the fallback).
$portfolioEyebrow = trim((string) ($heroData['eyebrow'] ?? '')) ?: 'Our Portfolio';
$portfolioTitle   = trim((string) ($heroData['section_title'] ?? '')) ?: 'Delivering Projects, Creating Lasting Impact';
$portfolioIntro1  = trim((string) ($heroData['intro1'] ?? '')) ?: "Explore WRC's portfolio of humanitarian and development initiatives implemented across Pakistan in collaboration with government departments, institutional partners, and development organizations.";
$portfolioIntro2  = trim((string) ($heroData['intro2'] ?? '')) ?: "Our portfolio highlights our experience in health, WASH, food and relief distribution, and skill development. Each project reflects our commitment to addressing community needs through practical interventions, effective coordination, and responsible implementation.";

// Split the headline at the first comma so the closing clause can carry the
// gold accent; a headline without a comma stays on one line.
$portfolioTitleParts = array_map('trim', explode(',', $portfolioTitle, 2));

// Version the hero photo by its content hash so a replaced file is never
// served from a stale CDN/browser cache, while an unchanged file keeps its URL.
$heroImagePath = trim((string) ($heroData['hero_image'] ?? '')) ?: 'assets/images/hero/projects-hero.jpg';
$heroImageUrl  = $base . $heroImagePath;
if (strpos($heroImagePath, 'http') !== 0) {
    $heroImageFile = dirname(__DIR__) . '/' . ltrim($heroImagePath, '/');
    if (is_file($heroImageFile)) {
        $heroVersion = @md5_file($heroImageFile);
        $heroImageUrl .= '?v=' . ($heroVersion ? substr($heroVersion, 0, 10) : filemtime($heroImageFile));
    }
}

$quickStats = [
    ['icon' => 'fa-solid fa-folder-open', 'tone' => 'text-brandRed bg-brandRed/10', 'value' => $totalProjects, 'label' => 'Total Projects'],
    ['icon' => 'fa-solid fa-circle-check', 'tone' => 'text-teal-600 bg-teal-50', 'value' => $totalCompleted, 'label' => 'Completed'],
    ['icon' => 'fa-solid fa-bolt', 'tone' => 'text-amber-500 bg-amber-50', 'value' => $totalActive, 'label' => 'Active Now'],
    ['icon' => 'fa-solid fa-map-location-dot', 'tone' => 'text-ink-900 bg-slate-100', 'value' => $provinceCount, 'label' => 'Provinces Covered'],
];

$pageTitle = 'Our Portfolio | Welfare & Relief Committee (WRC)';
$metaDescription = "Explore WRC's portfolio of humanitarian and development initiatives across Pakistan â€” health, WASH, food and relief distribution, and skill development.";

include dirname(__DIR__) . '/includes/header.php';
?>

<style>
  .filter-tab { position: relative; }
  .filter-tab::after { content: ''; position: absolute; bottom: -2px; left: 50%; width: 0; height: 2px; background: #ca0000; transition: all 0.3s ease; transform: translateX(-50%); }
  .filter-tab:hover::after, .filter-tab.active::after { width: 100%; }
  .filter-tab.active { color: #ca0000; font-weight: 700; }
  .progress-bar-fill { transition: width 1.5s cubic-bezier(0.4, 0, 0.2, 1); }
  .bar-chart-bar { transition: width 1.2s cubic-bezier(0.4, 0, 0.2, 1); }
  .stat-card { transition: transform 0.3s ease, box-shadow 0.3s ease; }
  .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 30px rgba(0,0,0,0.08); }
</style>

<main class="flex-grow">

  <!-- HERO SECTION -->
  <section class="relative w-full min-h-[520px] md:min-h-[580px] lg:min-h-[640px] flex items-center overflow-hidden bg-ink-900">
    <div class="absolute inset-0">
      <img src="<?= $heroImageUrl ?>" alt="<?= sanitize($heroData['hero_alt'] ?? 'WRC project portfolio') ?>" class="w-full h-full object-cover" />
      <div class="absolute inset-0 bg-gradient-to-r from-ink-900/90 via-ink-900/65 to-ink-900/20"></div>
      <div class="absolute inset-0 bg-gradient-to-t from-ink-900/85 via-transparent to-ink-900/30"></div>
    </div>
    <div class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 md:py-12 lg:py-12">
      <div class="max-w-3xl">
        <nav class="mb-6 flex items-center gap-2 text-xs sm:text-sm text-white/60">
          <a href="<?= $base ?>index.php" class="hover:text-white transition-colors">Home</a>
          <i class="fa-solid fa-chevron-right text-[9px]"></i>
          <span class="text-gold-400">Projects</span>
        </nav>
        <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-[11px] font-semibold uppercase tracking-[0.2em] text-white/90 backdrop-blur-sm">
          <i class="fa-solid fa-layer-group text-gold-400 text-[10px]"></i> <?= sanitize($portfolioEyebrow) ?>
        </span>
        <h1 class="mt-5 text-4xl sm:text-5xl lg:text-6xl font-display font-bold text-white leading-[1.08]">
          <?= sanitize($portfolioTitleParts[0]) ?><?php if (count($portfolioTitleParts) === 2 && $portfolioTitleParts[1] !== ''): ?>,<br>
          <span class="text-gold-400"><?= sanitize($portfolioTitleParts[1]) ?></span><?php endif; ?>
        </h1>
        <div class="mt-6 space-y-3 text-base md:text-lg text-white/80 leading-relaxed max-w-2xl">
          <p><?= sanitize($portfolioIntro1) ?></p>
          <p class="text-white/70"><?= sanitize($portfolioIntro2) ?></p>
        </div>
        <div class="mt-8 flex flex-wrap gap-4">
          <a href="<?= $heroData['button1_link'] ?? '#active' ?>" class="bg-brandRed hover:bg-brandRed-hover text-white font-bold text-sm px-6 py-3.5 rounded-xl shadow-lg shadow-brandRed/30 transition-all flex items-center gap-2 transform hover:-translate-y-0.5">
            <i class="fa-solid fa-spinner text-xs"></i> <?= sanitize($heroData['button1_text'] ?? 'Active Projects') ?>
          </a>
          <a href="<?= $heroData['button2_link'] ?? '#dashboard' ?>" class="bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white font-bold text-sm px-6 py-3.5 rounded-xl border border-white/20 transition-all flex items-center gap-2 transform hover:-translate-y-0.5">
            <i class="fa-solid fa-chart-line text-xs"></i> <?= sanitize($heroData['button2_text'] ?? 'View Dashboard') ?>
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- QUICK STATS BAR -->
  <section class="bg-white border-b border-gray-100 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 py-6">
        <?php foreach ($quickStats as $stat): ?>
        <div class="stat-card rounded-2xl border border-slate-100 bg-slate-50/70 px-4 py-5 text-center">
          <span class="mx-auto mb-2.5 flex h-10 w-10 items-center justify-center rounded-xl bg-white shadow-sm <?= $stat['tone'] ?>">
            <i class="<?= $stat['icon'] ?> text-sm"></i>
          </span>
          <div class="text-2xl sm:text-3xl font-display font-bold text-ink-900 leading-none"><?= $stat['value'] ?></div>
          <div class="mt-2 text-[10px] sm:text-[11px] text-slate-500 font-semibold uppercase tracking-[0.14em]"><?= $stat['label'] ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- FILTER TABS -->
  <section id="portfolio" class="sticky top-20 z-40 bg-white/95 backdrop-blur-md border-b border-gray-100 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <!-- Status / category filters and search -->
      <div class="flex items-center gap-3 py-3">
        <div class="flex items-center gap-1 overflow-x-auto flex-1 min-w-0 scrollbar-hide">
          <button class="filter-tab active whitespace-nowrap px-4 py-2 text-sm font-semibold text-slate-500 transition-colors rounded-lg hover:bg-gray-50" data-filter="all">
            All Projects
          </button>
          <button class="filter-tab whitespace-nowrap px-4 py-2 text-sm font-semibold text-slate-500 transition-colors rounded-lg hover:bg-gray-50" data-filter="active">
            <i class="fa-solid fa-circle text-[6px] text-green-500 mr-1.5"></i> Active
          </button>
          <button class="filter-tab whitespace-nowrap px-4 py-2 text-sm font-semibold text-slate-500 transition-colors rounded-lg hover:bg-gray-50" data-filter="completed">
            <i class="fa-solid fa-circle-check text-[10px] text-teal-500 mr-1.5"></i> Completed
          </button>
          <div class="w-px h-5 bg-gray-200 mx-2"></div>
          <?php foreach ($projectCategories as $cat): ?>
          <button class="category-tab whitespace-nowrap px-3 py-1.5 text-xs font-semibold text-slate-500 transition-colors rounded-full border border-gray-200 hover:border-brandRed hover:text-brandRed hover:bg-red-50" data-category-filter="<?= htmlspecialchars($cat) ?>">
            <?= htmlspecialchars($cat) ?>
          </button>
          <?php endforeach; ?>
        </div>

        <span id="project-search-count" class="hidden shrink-0 text-[11px] font-semibold text-slate-500 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-full whitespace-nowrap"></span>

        <div class="relative shrink-0 w-44 sm:w-60 lg:w-72">
          <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
          <input type="text" id="project-search" placeholder="Search projects&hellip;" aria-label="Search projects" autocomplete="off" class="w-full pl-9 pr-8 py-2 rounded-xl border border-gray-200 bg-gray-50 text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-brandRed/20 focus:border-brandRed focus:bg-white transition-all">
          <button type="button" id="project-search-clear" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-600 items-center justify-center text-[10px] transition-colors" aria-label="Clear search">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
      </div>
    </div>
  </section>

  <!-- ACTIVE PROJECTS -->
  <section id="active" class="py-10 sm:py-12 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center gap-3 mb-10">
        <div class="w-1.5 h-10 bg-brandRed rounded-full"></div>
        <div>
          <h2 class="text-2xl sm:text-3xl font-display font-bold text-ink-900">Active Projects</h2>
          <p class="text-sm text-slate-500 mt-1">Currently transforming communities across Pakistan</p>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($activeProjects as $project): ?>
        <a href="<?= $base ?>projects/project-name.php?slug=<?= urlencode($project['slug']) ?>" class="bg-white rounded-2xl overflow-hidden shadow-sm border border-gray-100 hover:shadow-lg transition-all duration-300 group flex flex-col" data-category="active" data-project-category="<?= htmlspecialchars(wrcProgrammeSector((string) ($project['category'] ?? 'General'))) ?>" data-search="<?= htmlspecialchars($projectSearchIndex($project)) ?>">
          <div class="relative h-48 overflow-hidden flex-shrink-0">
            <img src="<?= $base ?><?= $project['hero_image'] ?>" alt="<?= sanitize($project['title']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent"></div>
            <span class="absolute top-3 left-3 bg-green-500 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full flex items-center gap-1">
              <i class="fa-solid fa-circle text-[5px] animate-pulse"></i> Active
            </span>
            <span class="absolute top-3 right-3 bg-slate-900/70 backdrop-blur-sm text-white text-[10px] font-medium px-2 py-1 rounded-full">
              <i class="fa-solid fa-location-dot mr-1"></i><?= sanitize($project['location_details']) ?>
            </span>
            <span class="absolute bottom-3 left-3 bg-white/90 backdrop-blur-sm text-slate-700 text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full flex items-center gap-1">
              <i class="fa-solid fa-folder text-[8px] text-brandRed"></i> <?= sanitize(wrcProgrammeSector((string) ($project['category'] ?? 'General'))) ?>
            </span>
          </div>
          <div class="p-5 flex flex-col flex-1">
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-2">
              <span>Since <?= date('Y', strtotime($project['start_date'])) ?></span>
            </div>
            <h3 class="text-lg font-display font-bold text-ink-900 mb-2 group-hover:text-brandRed transition-colors line-clamp-2">
              <?= sanitize($project['title']) ?>
            </h3>
            <p class="text-sm text-slate-500 leading-relaxed mb-4 line-clamp-2 flex-1">
              <?= sanitize($project['description']) ?>
            </p>
            <div class="flex items-center justify-between pt-2 border-t border-gray-50">
              <span class="text-xs text-slate-500"><i class="fa-solid fa-users mr-1"></i><?= number_format($project['beneficiaries_count']) ?> beneficiaries</span>
              <span class="text-brandRed text-xs font-semibold group-hover:underline">View Details <i class="fa-solid fa-arrow-right text-[10px]"></i></span>
            </div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- COMPLETED PROJECTS -->
  <section id="completed" class="py-10 sm:py-12 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center gap-3 mb-10">
        <div class="w-1.5 h-10 bg-teal-500 rounded-full"></div>
        <div>
          <h2 class="text-2xl sm:text-3xl font-display font-bold text-ink-900">Completed Projects</h2>
          <p class="text-sm text-slate-500 mt-1">Successfully delivered impact across Pakistan</p>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($completedProjects as $project): ?>
        <a href="<?= $base ?>projects/project-name.php?slug=<?= urlencode($project['slug']) ?>" class="bg-white rounded-2xl overflow-hidden shadow-sm border border-gray-100 hover:shadow-lg transition-all duration-300 group flex flex-col" data-category="completed" data-project-category="<?= htmlspecialchars(wrcProgrammeSector((string) ($project['category'] ?? 'General'))) ?>" data-search="<?= htmlspecialchars($projectSearchIndex($project)) ?>">
          <div class="relative h-48 overflow-hidden flex-shrink-0">
            <img src="<?= $base ?><?= $project['hero_image'] ?>" alt="<?= sanitize($project['title']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent"></div>
            <span class="absolute top-3 left-3 bg-teal-500 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full flex items-center gap-1">
              <i class="fa-solid fa-circle-check text-[8px]"></i> Completed
            </span>
            <span class="absolute top-3 right-3 bg-slate-900/70 backdrop-blur-sm text-white text-[10px] font-medium px-2 py-1 rounded-full">
              <i class="fa-solid fa-location-dot mr-1"></i><?= sanitize($project['location_details']) ?>
            </span>
            <span class="absolute bottom-3 left-3 bg-white/90 backdrop-blur-sm text-slate-700 text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full flex items-center gap-1">
              <i class="fa-solid fa-folder text-[8px] text-brandRed"></i> <?= sanitize(wrcProgrammeSector((string) ($project['category'] ?? 'General'))) ?>
            </span>
          </div>
          <div class="p-5 flex flex-col flex-1">
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-2">
              <span>Since <?= date('Y', strtotime($project['start_date'])) ?></span>
            </div>
            <h3 class="text-lg font-display font-bold text-ink-900 mb-2 group-hover:text-brandRed transition-colors line-clamp-2">
              <?= sanitize($project['title']) ?>
            </h3>
            <p class="text-sm text-slate-500 leading-relaxed mb-4 line-clamp-2 flex-1">
              <?= sanitize($project['description']) ?>
            </p>
            <div class="flex items-center justify-between pt-2 border-t border-gray-50">
              <span class="text-xs text-slate-500"><i class="fa-solid fa-users mr-1"></i><?= number_format($project['beneficiaries_count']) ?> beneficiaries</span>
              <span class="text-brandRed text-xs font-semibold group-hover:underline">View Details <i class="fa-solid fa-arrow-right text-[10px]"></i></span>
            </div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- PROJECT DASHBOARD -->
  <section id="dashboard" class="py-10 sm:py-12 bg-ink-900 text-white relative overflow-hidden">
    <!-- Background Effects -->
    <div class="absolute top-0 right-0 w-96 h-96 bg-brandRed/5 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2"></div>
    <div class="absolute bottom-0 left-0 w-64 h-64 bg-teal-500/5 rounded-full blur-3xl translate-y-1/2 -translate-x-1/2"></div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
      <!-- Section Header -->
      <div class="text-center mb-8">
        <div class="flex items-center justify-center gap-3 mb-4">
          <div class="w-12 h-0.5 bg-brandRed"></div>
          <span class="text-brandRed text-[11px] font-bold uppercase tracking-widest">Analytics</span>
          <div class="w-12 h-0.5 bg-brandRed"></div>
        </div>
        <h2 class="text-3xl sm:text-4xl font-display font-bold mb-4"><?= $projSections['projects_dashboard']['section_title'] ?? 'Project Dashboard' ?></h2>
        <p class="text-white/50 max-w-xl mx-auto"><?= sanitize($dashData['subtitle'] ?? 'Real-time overview of our project portfolio and impact metrics.') ?></p>
      </div>

      <!-- Metric Cards -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 mb-8">
        <?php foreach ($dashData['metrics'] ?? [] as $i => $metric): ?>
        <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-2xl p-5 sm:p-6 text-center dashboard-stat-card group hover:bg-white/10 transition-all duration-300">
          <div class="w-14 h-14 bg-<?= $metric['color'] ?>/15 rounded-2xl flex items-center justify-center mx-auto mb-4 group-hover:scale-110 transition-transform">
            <i class="<?= $metric['icon'] ?> text-<?= $metric['color'] ?> text-xl"></i>
          </div>
          <div class="text-3xl sm:text-4xl font-display font-bold text-white mb-1 dashboard-counter" data-target="<?= preg_replace('/[^0-9]/', '', $metric['value']) ?>">0</div>
          <div class="text-xs text-white/40 uppercase tracking-wider font-medium"><?= $metric['label'] ?></div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- PORTFOLIO ANALYTICS (single consolidated panel) -->
      <?php
      $sectors = $dashData['sectors'] ?? [];
      if (!empty($sectors)):
        // Each sector card now carries one fact only: the donut shows how the
        // portfolio is split, the status block shows delivery progress, and the
        // reach list shows the people behind the projects. Nothing repeats.
        $sectorFigureKeys = [
            'Health'                     => 'health',
            'WASH'                       => 'wash',
            'Food & Relief Distribution' => 'food',
            'Skill Development'          => 'skills',
        ];
        $figureTotals      = wrcBeneficiaryFigures();
        $donutTotal        = array_sum(array_column($sectors, 'count'));
        $beneficiaryBase   = max(1, (int) ($figureTotals['total'] ?? 0));
        $sectorReach       = [];
        foreach ($sectors as $sector) {
            $figureKey   = $sectorFigureKeys[$sector['name']] ?? '';
            $figureValue = (int) ($figureTotals[$figureKey] ?? 0);
            $sectorReach[] = [
                'name'          => $sector['name'],
                'color'         => $sector['color'],
                'count'         => (int) $sector['count'],
                'beneficiaries' => $figureValue,
                'share'         => (int) round(($figureValue / $beneficiaryBase) * 100),
            ];
        }
        $topSector        = $sectorReach[0] ?? null;
        $portfolioTotal   = max(1, (int) $totalProjects);
        $activeShare      = (int) round(($totalActive / $portfolioTotal) * 100);
        $completedShare   = max(0, 100 - $activeShare);
        $projectWord      = static fn(int $count): string => $count === 1 ? 'project' : 'projects';
      ?>
      <div class="rounded-3xl border border-white/10 bg-white/5 backdrop-blur-sm overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-2 lg:divide-x lg:divide-white/10">

          <!-- Left: how the portfolio is split -->
          <div class="p-6 sm:p-8">
            <div class="flex items-center justify-between gap-3 mb-8">
              <h3 class="text-lg font-display font-bold flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-brandRed/15 flex items-center justify-center">
                  <i class="fa-solid fa-chart-pie text-brandRed"></i>
                </span>
                Projects by Sector
              </h3>
              <span class="inline-flex items-center gap-1.5 rounded-full bg-white/5 px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest text-white/40">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Live
              </span>
            </div>

            <div class="flex flex-col items-center">
              <div class="relative w-52 h-52 mb-8">
                <svg viewBox="0 0 100 100" class="w-full h-full transform -rotate-90">
                  <?php
                  $offset = 0;
                  $radius = 40;
                  $circumference = 2 * pi() * $radius;
                  ?>
                  <?php foreach ($sectors as $sector): ?>
                    <?php
                    $percent = $donutTotal > 0 ? ($sector['count'] / $donutTotal) : 0;
                    $dashLength = $circumference * $percent;
                    $dashGap = $circumference - $dashLength;
                    ?>
                    <circle cx="50" cy="50" r="<?= $radius ?>" fill="none" stroke="<?= $sector['color'] ?>" stroke-width="12"
                      stroke-dasharray="<?= $dashLength ?> <?= $dashGap ?>"
                      stroke-dashoffset="<?= -$offset ?>"
                      stroke-linecap="round"
                      class="donut-segment transition-all duration-500 hover:opacity-80"
                      style="filter: drop-shadow(0 0 6px <?= $sector['color'] ?>40);"
                    />
                    <?php $offset += $dashLength; ?>
                  <?php endforeach; ?>
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                  <span class="text-4xl font-display font-bold text-white"><?= $donutTotal ?></span>
                  <span class="text-[11px] text-white/50 uppercase tracking-wider">Projects</span>
                </div>
              </div>

              <div class="grid grid-cols-2 gap-2.5 w-full">
                <?php foreach ($sectors as $sector): ?>
                <div class="flex items-center gap-2.5 bg-white/5 rounded-xl px-3 py-2.5">
                  <span class="h-2.5 w-2.5 rounded-full flex-shrink-0" style="background-color: <?= $sector['color'] ?>;"></span>
                  <div class="flex-1 min-w-0">
                    <div class="text-[11px] font-medium text-white/80 truncate"><?= sanitize($sector['name']) ?></div>
                    <div class="text-[10px] text-white/40"><?= (int) $sector['count'] ?> <?= $projectWord((int) $sector['count']) ?></div>
                  </div>
                  <span class="text-xs font-bold text-white/90"><?= round($sector['percent']) ?>%</span>
                </div>
                <?php endforeach; ?>
              </div>

              <?php if ($topSector): ?>
              <div class="mt-5 flex w-full items-center gap-3 rounded-2xl border border-brandRed/20 bg-gradient-to-r from-brandRed/10 to-transparent px-4 py-3.5">
                <span class="w-9 h-9 shrink-0 rounded-xl bg-brandRed/20 flex items-center justify-center">
                  <i class="fa-solid fa-lightbulb text-brandRed text-sm"></i>
                </span>
                <p class="text-xs leading-5 text-white/70">
                  <span class="font-semibold text-white"><?= sanitize($topSector['name']) ?></span> carries the largest share of the portfolio: <?= (int) $topSector['count'] ?> projects reaching <?= number_format($topSector['beneficiaries']) ?> people.
                </p>
              </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Right: delivery status and the people reached -->
          <div class="p-6 sm:p-8 space-y-8">

            <!-- Delivery status -->
            <div>
              <div class="flex items-center justify-between gap-3 mb-4">
                <h3 class="text-lg font-display font-bold flex items-center gap-3">
                  <span class="w-10 h-10 rounded-xl bg-teal-500/15 flex items-center justify-center">
                    <i class="fa-solid fa-list-check text-teal-400"></i>
                  </span>
                  Delivery Status
                </h3>
                <span class="text-[10px] font-semibold uppercase tracking-widest text-white/35"><?= $portfolioTotal ?> total</span>
              </div>

              <div class="flex h-3 w-full overflow-hidden rounded-full bg-white/10">
                <?php if ($totalActive > 0): ?>
                <div class="h-full bg-emerald-400/90" style="width: <?= $activeShare ?>%"></div>
                <?php endif; ?>
                <?php if ($totalCompleted > 0): ?>
                <div class="h-full bg-sky-400/80" style="width: <?= $completedShare ?>%"></div>
                <?php endif; ?>
              </div>

              <div class="mt-4 grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-white/5 px-3.5 py-3">
                  <div class="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-wider text-white/45">
                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span> Active
                  </div>
                  <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-display font-bold text-white tabular-nums"><?= (int) $totalActive ?></span>
                    <span class="text-[11px] text-white/35"><?= $activeShare ?>%</span>
                  </div>
                </div>
                <div class="rounded-xl bg-white/5 px-3.5 py-3">
                  <div class="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-wider text-white/45">
                    <span class="h-2 w-2 rounded-full bg-sky-400"></span> Completed
                  </div>
                  <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-display font-bold text-white tabular-nums"><?= (int) $totalCompleted ?></span>
                    <span class="text-[11px] text-white/35"><?= $completedShare ?>%</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Beneficiary reach by sector -->
            <div>
              <h3 class="text-lg font-display font-bold flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-brandRed/15 flex items-center justify-center">
                  <i class="fa-solid fa-users text-brandRed"></i>
                </span>
                Beneficiary Reach by Sector
              </h3>
              <p class="mt-1 mb-3 text-[11px] leading-5 text-white/40">Unique people reached through the active portfolio, counted once in the headline total.</p>

              <div class="divide-y divide-white/5">
                <?php foreach ($sectorReach as $reach): ?>
                <div class="flex items-center justify-between gap-3 py-2.5">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <span class="h-2 w-2 rounded-full flex-shrink-0" style="background-color: <?= $reach['color'] ?>;"></span>
                    <span class="text-sm text-white/85 truncate"><?= sanitize($reach['name']) ?></span>
                  </div>
                  <div class="flex items-center gap-3 flex-shrink-0">
                    <span class="text-[11px] text-white/35"><?= (int) $reach['count'] ?> <?= $projectWord((int) $reach['count']) ?></span>
                    <span class="text-sm font-bold text-white tabular-nums"><?= number_format($reach['beneficiaries']) ?></span>
                    <span class="w-9 text-right text-[11px] text-white/40 tabular-nums"><?= $reach['share'] ?>%</span>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- SUCCESS STORIES -->
  <section id="stories" class="py-10 sm:py-12 bg-sand-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="text-center mb-6">
        <h2 class="text-2xl sm:text-3xl font-display font-bold text-ink-900 mb-3">Success Stories</h2>
        <p class="text-slate-500 max-w-lg mx-auto">Hear from the communities whose lives have been transformed through our projects.</p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl mx-auto">
        <?php foreach ($successStories as $story): ?>
        <div class="bg-white rounded-2xl p-6 sm:p-8 shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
          <div class="flex items-center gap-1 mb-4">
            <i class="fa-solid fa-star text-gold-400 text-sm"></i>
            <i class="fa-solid fa-star text-gold-400 text-sm"></i>
            <i class="fa-solid fa-star text-gold-400 text-sm"></i>
            <i class="fa-solid fa-star text-gold-400 text-sm"></i>
            <i class="fa-solid fa-star text-gold-400 text-sm"></i>
          </div>
          <blockquote class="text-slate-600 leading-relaxed mb-6 italic">
            "<?= sanitize($story['quote']) ?>"
          </blockquote>
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-brandRed/10 rounded-full flex items-center justify-center">
              <i class="fa-solid fa-user text-brandRed text-sm"></i>
            </div>
            <div>
              <div class="font-semibold text-ink-900 text-sm"><?= sanitize($story['person_name']) ?></div>
              <div class="text-xs text-slate-400"><?= sanitize($story['person_title']) ?></div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- CTA SECTION -->
  <section class="py-10 sm:py-12 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="bg-gradient-to-br from-ink-900 to-ink-800 rounded-3xl p-8 sm:p-12 lg:p-16 text-center relative overflow-hidden">
        <div class="absolute top-0 right-0 w-64 h-64 bg-brandRed/10 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2"></div>
        <div class="absolute bottom-0 left-0 w-48 h-48 bg-teal-500/10 rounded-full blur-3xl translate-y-1/2 -translate-x-1/2"></div>
        <div class="relative z-10">
          <div class="w-16 h-16 bg-brandRed/20 rounded-2xl flex items-center justify-center mx-auto mb-6">
            <i class="<?= $ctaData['icon'] ?? 'fa-solid fa-lightbulb' ?> text-brandRed text-2xl"></i>
          </div>
          <h2 class="text-2xl sm:text-3xl font-display font-bold text-white mb-4"><?= $projSections['projects_cta']['section_title'] ?? '' ?></h2>
          <p class="text-white/60 max-w-xl mx-auto mb-8 leading-relaxed">
            <?= sanitize($ctaData['description'] ?? '') ?>
          </p>
          <div class="flex flex-wrap justify-center gap-4">
            <a href="<?= $base ?><?= $ctaData['button1_link'] ?? 'get-involved/contribute-with-us.php' ?>" class="bg-brandRed hover:bg-brandRed-hover text-white font-bold text-sm px-8 py-3.5 rounded-xl shadow-lg shadow-brandRed/30 transition-all flex items-center gap-2">
              <i class="<?= $ctaData['button1_icon'] ?? 'fa-solid fa-handshake' ?> text-xs"></i> <?= sanitize($ctaData['button1_text'] ?? 'Letâ€™s Work Together') ?>
            </a>
            <a href="<?= $base ?><?= $ctaData['button2_link'] ?? 'contact/index.php' ?>" class="bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white font-bold text-sm px-8 py-3.5 rounded-xl border border-white/20 transition-all flex items-center gap-2">
              <i class="<?= $ctaData['button2_icon'] ?? 'fa-solid fa-envelope' ?> text-xs"></i> <?= sanitize($ctaData['button2_text'] ?? 'Contact Us') ?>
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

</main>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>

<script>
  var activeStatusFilter = 'all';
  var activeCategoryFilter = '';
  var activeSearchQuery = '';

  // === PROJECTS SEARCH ===
  // Keyword search across title, sector, location and summary. It is applied on top
  // of the status and category filters, so every control keeps working together.
  var searchInput = document.getElementById('project-search');
  var searchClearBtn = document.getElementById('project-search-clear');
  var searchCountEl = document.getElementById('project-search-count');
  var searchDebounce = null;

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, function(ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
  }

  function setSearchClearVisible(visible) {
    if (!searchClearBtn) return;
    searchClearBtn.classList.toggle('hidden', !visible);
    searchClearBtn.classList.toggle('flex', visible);
  }

  function applySearch(value) {
    activeSearchQuery = String(value || '').trim().toLowerCase();
    setSearchClearVisible(activeSearchQuery !== '');
    filterProjects();
  }

  function clearSearch() {
    if (searchInput) searchInput.value = '';
    applySearch('');
    if (searchInput) searchInput.focus();
  }

  if (searchInput) {
    searchInput.addEventListener('input', function() {
      var value = this.value;
      if (searchDebounce) clearTimeout(searchDebounce);
      searchDebounce = setTimeout(function() { applySearch(value); }, 180);
    });
    searchInput.addEventListener('keydown', function(e) {
      if (e.key === 'Escape' && this.value !== '') {
        e.preventDefault();
        clearSearch();
      }
    });
  }
  if (searchClearBtn) searchClearBtn.addEventListener('click', clearSearch);

  // Deep link support: /projects/index.php?q=<keyword> lands pre-filtered on
  // that keyword. The "+N more" links on Where We Work use it to open exactly
  // the projects behind a district's count. Without the parameter the page
  // behaves exactly as before.
  (function () {
    var params = new URLSearchParams(window.location.search);
    var presetQuery = (params.get('q') || '').trim();
    if (presetQuery && searchInput) {
      searchInput.value = presetQuery;
      applySearch(presetQuery);
      var portfolio = document.getElementById('portfolio');
      if (portfolio && portfolio.scrollIntoView) {
        portfolio.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }
  })();

  // Status filter tabs
  document.querySelectorAll('.filter-tab').forEach(function(tab) {
    tab.addEventListener('click', function() {
      document.querySelectorAll('.filter-tab').forEach(function(t) { t.classList.remove('active'); });
      this.classList.add('active');
      activeStatusFilter = this.getAttribute('data-filter');
      // Reset category filter
      document.querySelectorAll('.category-tab').forEach(function(t) { t.classList.remove('active', 'border-brandRed', 'text-brandRed', 'bg-red-50'); t.classList.add('border-gray-200', 'text-slate-500'); });
      activeCategoryFilter = '';
      filterProjects();
    });
  });

  // Category filter tabs
  document.querySelectorAll('.category-tab').forEach(function(tab) {
    tab.addEventListener('click', function() {
      var wasActive = this.classList.contains('active');
      document.querySelectorAll('.category-tab').forEach(function(t) { t.classList.remove('active', 'border-brandRed', 'text-brandRed', 'bg-red-50'); t.classList.add('border-gray-200', 'text-slate-500'); });
      
      if (wasActive) {
        activeCategoryFilter = '';
      } else {
        this.classList.add('active', 'border-brandRed', 'text-brandRed', 'bg-red-50');
        this.classList.remove('border-gray-200', 'text-slate-500');
        activeCategoryFilter = this.getAttribute('data-category-filter');
        // Reset status filter to 'all'
        document.querySelectorAll('.filter-tab').forEach(function(t) { t.classList.remove('active'); });
        document.querySelector('.filter-tab[data-filter="all"]').classList.add('active');
        activeStatusFilter = 'all';
      }
      filterProjects();
    });
  });

  function filterProjects() {
    var allCards = document.querySelectorAll('[data-category]');
    var visibleCount = 0;

    allCards.forEach(function(card) {
      var status = card.getAttribute('data-category').toLowerCase();
      var projectCat = card.getAttribute('data-project-category') || '';
      var searchHaystack = card.getAttribute('data-search') || '';
      
      var statusMatch = activeStatusFilter === 'all' || status.indexOf(activeStatusFilter.toLowerCase()) !== -1;
      var catMatch = !activeCategoryFilter || projectCat === activeCategoryFilter;
      var searchMatch = activeSearchQuery === '' || searchHaystack.indexOf(activeSearchQuery) !== -1;
      
      if (statusMatch && catMatch && searchMatch) {
        card.style.display = '';
        card.style.opacity = '0';
        card.style.transform = 'translateY(10px)';
        setTimeout(function() {
          card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
          card.style.opacity = '1';
          card.style.transform = 'translateY(0)';
        }, visibleCount * 50);
        visibleCount++;
      } else {
        card.style.display = 'none';
      }
    });

    // Result count shown beside the search box while a search is active.
    if (searchCountEl) {
      if (activeSearchQuery !== '') {
        searchCountEl.textContent = visibleCount + (visibleCount === 1 ? ' project found' : ' projects found');
        searchCountEl.classList.remove('hidden');
      } else {
        searchCountEl.classList.add('hidden');
        searchCountEl.textContent = '';
      }
    }

    // Show/hide section headers based on visible cards
    var activeSection = document.getElementById('active');
    var completedSection = document.getElementById('completed');
    if (activeSection) {
      var activeCards = activeSection.querySelectorAll('[data-category]');
      var hasVisibleActive = false;
      activeCards.forEach(function(c) { if (c.style.display !== 'none') hasVisibleActive = true; });
      activeSection.style.display = hasVisibleActive ? '' : 'none';
    }
    if (completedSection) {
      var completedCards = completedSection.querySelectorAll('[data-category]');
      var hasVisibleCompleted = false;
      completedCards.forEach(function(c) { if (c.style.display !== 'none') hasVisibleCompleted = true; });
      completedSection.style.display = hasVisibleCompleted ? '' : 'none';
    }

    // Show empty state if no cards visible
    var existingEmpty = document.getElementById('filter-empty-state');
    if (existingEmpty) existingEmpty.remove();

    if (visibleCount === 0) {
      var emptyDiv = document.createElement('div');
      emptyDiv.id = 'filter-empty-state';
      emptyDiv.className = 'col-span-full text-center py-10';
      var emptyMessage = activeSearchQuery !== ''
        ? 'No projects match &ldquo;' + escapeHtml(activeSearchQuery) + '&rdquo;. Try a different keyword, or clear the search.'
        : 'No projects match this filter. Try selecting a different category.';
      emptyDiv.innerHTML = '<div class="w-16 h-16 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-4"><i class="fa-solid fa-folder-open text-slate-300 text-2xl"></i></div><h3 class="text-lg font-display font-bold text-slate-700 mb-2">No projects found</h3><p class="text-sm text-slate-400">' + emptyMessage + '</p>';
      var targetSection = activeSection && activeSection.style.display !== 'none' ? activeSection : (completedSection && completedSection.style.display !== 'none' ? completedSection : null);
      if (targetSection) {
        var grid = targetSection.querySelector('.grid');
        if (grid) grid.appendChild(emptyDiv);
      }
    }
  }

  // Dashboard Animations
  var dashboardObserver = new IntersectionObserver(function(entries) {
    entries.forEach(function(entry) {
      if (entry.isIntersecting) {
        // Animate sector bars
        document.querySelectorAll('.sector-bar-fill').forEach(function(bar, i) {
          setTimeout(function() {
            bar.style.width = bar.getAttribute('data-width');
          }, i * 150);
        });

        // Animate dashboard counters
        document.querySelectorAll('.dashboard-counter').forEach(function(counter) {
          if (counter.dataset.animated) return;
          var target = parseInt(counter.dataset.target) || 0;
          if (target === 0) return;
          var duration = 2000;
          var startTime = null;
          function step(timestamp) {
            if (!startTime) startTime = timestamp;
            var progress = Math.min((timestamp - startTime) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            counter.textContent = Math.floor(eased * target).toLocaleString();
            if (progress < 1) {
              requestAnimationFrame(step);
            } else {
              counter.textContent = target.toLocaleString();
              counter.dataset.animated = 'true';
            }
          }
          requestAnimationFrame(step);
        });

        // Animate donut segments
        document.querySelectorAll('.donut-segment').forEach(function(seg, i) {
          seg.style.opacity = '0';
          seg.style.transform = 'scale(0.9)';
          setTimeout(function() {
            seg.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            seg.style.opacity = '1';
            seg.style.transform = 'scale(1)';
          }, i * 100);
        });

        dashboardObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });

  var dashboardSection = document.getElementById('dashboard');
  if (dashboardSection) dashboardObserver.observe(dashboardSection);
</script>
