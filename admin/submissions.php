<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Contact Submissions';

// Every public form that lands in this inbox. The dropdown (header button +
// sidebar submenu) routes each form to its own tab via ?form=<key>.
// Defined before the POST handler so status actions can return to the tab.
$formTabs = adminFormTabs();

if (isPost()) {
    if (!isset($_POST['csrf_token']) || !verifyCSRF($_POST['csrf_token'])) {
        setFlash('error', 'Invalid security token.');
        redirect('submissions.php');
    }

    global $pdo;

    // Keep the admin on the form tab they are working in after any action.
    $returnTab = '';
    if (isset($_POST['return_form']) && array_key_exists((string) $_POST['return_form'], $formTabs) && (string) $_POST['return_form'] !== '') {
        $returnTab = '?form=' . urlencode((string) $_POST['return_form']);
    }

    if (isset($_POST['update_status'])) {
        $id = (int) $_POST['submission_id'];
        $newStatus = $_POST['new_status'];
        $allowed = ['new', 'read', 'replied', 'archived', 'shortlisted', 'rejected'];
        if (in_array($newStatus, $allowed)) {
            $stmt = $pdo->prepare("UPDATE contact_submissions SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $id]);
            setFlash('success', "Submission #$id marked as {$newStatus}.");
        } else {
            setFlash('error', 'Invalid status value.');
        }
        redirect('submissions.php' . $returnTab);
    }
}

$filterStatus = $_GET['status'] ?? '';
$filterType = $_GET['inquiry_type'] ?? '';
$filterForm = $_GET['form'] ?? '';

if (!array_key_exists($filterForm, $formTabs)) {
    $filterForm = '';
}
$formTabLabel = $formTabs[$filterForm];

global $pdo;

// Only filter on form_source when the column exists (pre-migration safe).
$hasFormSource = false;
try {
    foreach ($pdo->query('SHOW COLUMNS FROM contact_submissions') as $col) {
        if (($col['Field'] ?? '') === 'form_source') {
            $hasFormSource = true;
            break;
        }
    }
} catch (Throwable $e) {
    $hasFormSource = false;
}
if ($filterForm !== '' && !$hasFormSource) {
    $filterForm = '';
    $formTabLabel = $formTabs[''];
}

$conditions = [];
$params = [];
$where = [];

if ($filterStatus !== '' && in_array($filterStatus, ['new', 'read', 'replied', 'archived', 'shortlisted', 'rejected'])) {
    $where[] = "`status` = ?";
    $params[] = $filterStatus;
}
if ($filterType !== '' && in_array($filterType, ['general', 'program', 'donation', 'partnership', 'media', 'career', 'volunteer', 'membership'])) {
    $where[] = "`inquiry_type` = ?";
    $params[] = $filterType;
}
if ($filterForm !== '') {
    $where[] = "`form_source` = ?";
    $params[] = $filterForm;
}

$sql = "SELECT * FROM contact_submissions";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY submitted_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$submissions = $stmt->fetchAll();

$statusColors = [
    'new'         => 'bg-green-50 text-green-600 border border-green-200',
    'read'        => 'bg-blue-50 text-blue-600 border border-blue-200',
    'replied'     => 'bg-purple-50 text-purple-600 border border-purple-200',
    'archived'    => 'bg-slate-100 text-slate-500 border border-slate-200',
    'shortlisted' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
    'rejected'    => 'bg-rose-50 text-rose-600 border border-rose-200',
];

$typeColors = [
    'general'     => 'bg-slate-50 text-slate-600 border border-slate-200',
    'program'     => 'bg-blue-50 text-blue-600 border border-blue-200',
    'donation'    => 'bg-green-50 text-green-600 border border-green-200',
    'partnership' => 'bg-amber-50 text-amber-600 border border-amber-200',
    'media'       => 'bg-purple-50 text-purple-600 border border-purple-200',
    'career'      => 'bg-red-50 text-red-600 border border-red-200',
    'volunteer'   => 'bg-teal-50 text-teal-600 border border-teal-200',
    'membership'  => 'bg-indigo-50 text-indigo-600 border border-indigo-200',
];

include __DIR__ . '/includes/header.php';
?>

<div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
  <div>
    <div class="flex items-center gap-2.5 flex-wrap">
      <h1 class="text-2xl font-bold text-slate-900 font-heading"><?= $filterForm !== '' ? htmlspecialchars($formTabLabel) : 'Contact Submissions' ?></h1>
      <?php if ($filterForm !== ''): ?>
      <a href="submissions.php" class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider bg-brandRed/10 text-brandRed px-2.5 py-1 rounded-full hover:bg-brandRed hover:text-white transition-colors" title="Show all submissions">
        <i class="fa-solid fa-xmark"></i> Clear tab
      </a>
      <?php endif; ?>
    </div>
    <p class="text-slate-500 text-sm mt-1">
      <?= $filterForm !== ''
          ? 'Showing only “' . htmlspecialchars($formTabLabel) . '” submissions. Pick another form below.'
          : "Every message, application and enquiry received through the website's forms, in one inbox." ?>
    </p>
  </div>
  <div class="flex items-center gap-3 text-sm text-slate-500 flex-wrap">
    <?php $newCount = count(array_filter($submissions, static fn($s) => ($s['status'] ?? '') === 'new')); ?>
    <?php if ($newCount > 0): ?>
    <span class="inline-flex items-center gap-1.5 bg-brandRed text-white rounded-xl px-4 py-2 font-bold shadow-sm">
      <i class="fa-solid fa-bell"></i>
      <?= $newCount ?> new
    </span>
    <?php endif; ?>
    <span class="inline-flex items-center gap-1.5 bg-white border border-slate-200 rounded-xl px-4 py-2 font-semibold">
      <i class="fa-solid fa-envelope text-brandRed"></i>
      <?= count($submissions) ?> total
    </span>

    <!-- Form selector: routes each public form to its own tab -->
    <div class="relative" id="form-tab-wrap">
      <button type="button" id="form-tab-btn" aria-expanded="false" aria-haspopup="menu"
              class="inline-flex items-center gap-2 bg-white border border-slate-200 rounded-xl px-4 py-2 font-semibold text-slate-700 hover:border-brandRed hover:text-brandRed transition-colors shadow-sm">
        <i class="fa-solid fa-filter text-brandRed"></i>
        <?= $filterForm !== '' ? htmlspecialchars($formTabLabel) : 'All Forms' ?>
        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
      </button>
      <div id="form-tab-menu" role="menu" class="hidden absolute right-0 mt-2 w-64 bg-white border border-slate-200 rounded-2xl shadow-xl p-1.5 z-30">
        <p class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Jump to form</p>
        <?php foreach ($formTabs as $key => $label): ?>
        <a href="submissions.php<?= $key !== '' ? '?form=' . urlencode($key) : '' ?>" role="menuitem"
           class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium transition-colors <?= $filterForm === $key ? 'bg-brandRed text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
          <i class="fa-solid <?= $key === $filterForm ? 'fa-check' : 'fa-circle-dot' ?> w-3.5 text-center text-[10px] <?= $filterForm === $key ? 'text-white' : 'text-slate-300' ?>"></i>
          <?= htmlspecialchars($label) ?>
          <?php if ($key !== ''): ?>
          <span class="ml-auto text-[10px] font-bold px-1.5 py-0.5 rounded-full <?= $filterForm === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-400' ?>">tab</span>
          <?php else: ?>
          <span class="ml-auto text-[10px] font-bold px-1.5 py-0.5 rounded-full <?= $filterForm === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-400' ?>">all</span>
          <?php endif; ?>
        </a>
        <?php endforeach; ?>
        <div class="border-t border-slate-100 my-1"></div>
        <p class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400">Other form tables</p>
        <a href="donations.php" role="menuitem" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors">
          <i class="fa-solid fa-hand-holding-dollar w-3.5 text-center text-[10px] text-slate-300"></i> Donation Pledges
        </a>
        <a href="newsletter.php" role="menuitem" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors">
          <i class="fa-solid fa-mail-bulk w-3.5 text-center text-[10px] text-slate-300"></i> Newsletter Subscribers
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6">
  <form method="GET" class="flex flex-col sm:flex-row gap-3">
    <?php if ($filterForm !== ''): ?>
    <input type="hidden" name="form" value="<?= htmlspecialchars($filterForm) ?>">
    <?php endif; ?>
    <div class="flex-1">
      <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Status</label>
      <select name="status" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brandRed/20 focus:border-brandRed transition-colors">
        <option value="">All Statuses</option>
        <option value="new" <?= $filterStatus === 'new' ? 'selected' : '' ?>>New</option>
        <option value="read" <?= $filterStatus === 'read' ? 'selected' : '' ?>>Read</option>
        <option value="replied" <?= $filterStatus === 'replied' ? 'selected' : '' ?>>Replied</option>
        <option value="shortlisted" <?= $filterStatus === 'shortlisted' ? 'selected' : '' ?>>Shortlisted</option>
        <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        <option value="archived" <?= $filterStatus === 'archived' ? 'selected' : '' ?>>Archived</option>
      </select>
    </div>
    <div class="flex-1">
      <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Inquiry Type</label>
      <select name="inquiry_type" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brandRed/20 focus:border-brandRed transition-colors">
        <option value="">All Types</option>
        <option value="general" <?= $filterType === 'general' ? 'selected' : '' ?>>General</option>
        <option value="program" <?= $filterType === 'program' ? 'selected' : '' ?>>Program</option>
        <option value="donation" <?= $filterType === 'donation' ? 'selected' : '' ?>>Donation</option>
        <option value="partnership" <?= $filterType === 'partnership' ? 'selected' : '' ?>>Partnership</option>
        <option value="media" <?= $filterType === 'media' ? 'selected' : '' ?>>Media</option>
        <option value="career" <?= $filterType === 'career' ? 'selected' : '' ?>>Career / Jobs</option>
        <option value="volunteer" <?= $filterType === 'volunteer' ? 'selected' : '' ?>>Volunteer</option>
        <option value="membership" <?= $filterType === 'membership' ? 'selected' : '' ?>>Membership</option>
      </select>
    </div>
    <div class="flex items-end gap-2">
      <button type="submit" class="bg-brandRed text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-brandRed-hover transition-colors shadow-sm">
        <i class="fa-solid fa-filter mr-1"></i> Filter
      </button>
      <?php if ($filterStatus !== '' || $filterType !== ''): ?>
      <a href="submissions.php<?= $filterForm !== '' ? '?form=' . urlencode($filterForm) : '' ?>" class="bg-slate-100 text-slate-600 px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-slate-200 transition-colors">
        Clear
      </a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Table -->
<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead>
        <tr class="bg-slate-50 border-b border-slate-200">
          <th class="text-left px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">ID</th>
          <th class="text-left px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Name</th>
          <th class="text-left px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Email</th>
          <th class="text-left px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Subject</th>
          <th class="text-left px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Type</th>
          <th class="text-left px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Status</th>
          <th class="text-left px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Submitted</th>
          <th class="text-right px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Actions</th>
        </tr>
      </thead>
      <tbody id="tableBody">
        <?php if (empty($submissions)): ?>
        <tr>
          <td colspan="8" class="px-5 py-12 text-center text-slate-400">
            <i class="fa-solid fa-inbox text-3xl mb-3 block text-slate-300"></i>
            No submissions found.
          </td>
        </tr>
        <?php else: ?>
        <?php foreach ($submissions as $i => $sub): ?>
        <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors cursor-pointer submission-row <?= $i % 2 === 0 ? '' : 'bg-slate-50/50' ?>" data-id="<?= $sub['id'] ?>">
          <td class="px-5 py-3 text-slate-500 font-mono text-xs"><?= $sub['id'] ?></td>
          <td class="px-5 py-3 font-semibold text-slate-900"><?= htmlspecialchars($sub['full_name']) ?></td>
          <td class="px-5 py-3 text-slate-500 text-xs"><?= htmlspecialchars($sub['email']) ?></td>
          <td class="px-5 py-3 text-slate-700 max-w-[200px] truncate" title="<?= htmlspecialchars($sub['subject']) ?>"><?= htmlspecialchars($sub['subject']) ?></td>
          <td class="px-5 py-3">
            <?php $typeLabel = trim((string) ($sub['inquiry_label'] ?? '')) ?: ucfirst((string) $sub['inquiry_type']); ?>
            <span class="inline-flex whitespace-nowrap text-[11px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full <?= $typeColors[$sub['inquiry_type']] ?? 'bg-slate-50 text-slate-600' ?>"><?= htmlspecialchars($typeLabel) ?></span>
          </td>
          <td class="px-5 py-3">
            <span class="inline-flex text-[11px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full <?= $statusColors[$sub['status']] ?? 'bg-slate-50 text-slate-600' ?>"><?= htmlspecialchars($sub['status']) ?></span>
          </td>
          <td class="px-5 py-3 text-slate-500 text-xs"><?= date('M d, Y g:i A', strtotime($sub['submitted_at'])) ?></td>
          <td class="px-5 py-3 text-right" onclick="event.stopPropagation()">
            <div class="flex items-center justify-end gap-1">
              <?php if (!empty($sub['attachment'])): ?>
              <a href="view-cv.php?id=<?= (int) $sub['id'] ?>" target="_blank" rel="noopener"
                 class="inline-flex items-center gap-1.5 bg-brandRed/10 text-brandRed hover:bg-brandRed hover:text-white transition-colors px-2.5 py-1.5 rounded-lg text-[11px] font-bold"
                 title="Open attachment">
                <i class="fa-solid fa-file-pdf text-xs"></i> <?= $sub['inquiry_type'] === 'career' ? 'CV' : 'File' ?>
              </a>
              <?php endif; ?>
              <?php if ($sub['inquiry_type'] === 'career' && $sub['status'] !== 'shortlisted'): ?>
              <form method="POST" class="inline">
                <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">
                <input type="hidden" name="new_status" value="shortlisted">
                <button type="submit" class="text-slate-400 hover:text-emerald-600 transition-colors p-1.5 rounded-lg hover:bg-emerald-50" title="Shortlist">
                  <i class="fa-solid fa-user-check text-xs"></i>
                </button>
              </form>
              <?php endif; ?>
              <?php if ($sub['inquiry_type'] === 'career' && $sub['status'] !== 'rejected'): ?>
              <form method="POST" class="inline">
                <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">
                <input type="hidden" name="new_status" value="rejected">
                <button type="submit" class="text-slate-400 hover:text-rose-600 transition-colors p-1.5 rounded-lg hover:bg-rose-50" title="Reject">
                  <i class="fa-solid fa-user-xmark text-xs"></i>
                </button>
              </form>
              <?php endif; ?>
              <?php if ($sub['status'] !== 'read'): ?>
              <form method="POST" class="inline">
                <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">
                <input type="hidden" name="new_status" value="read">
                <button type="submit" class="text-slate-400 hover:text-blue-500 transition-colors p-1.5 rounded-lg hover:bg-blue-50" title="Mark as Read">
                  <i class="fa-solid fa-envelope-open text-xs"></i>
                </button>
              </form>
              <?php endif; ?>
              <?php if ($sub['status'] !== 'replied'): ?>
              <form method="POST" class="inline">
                <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">
                <input type="hidden" name="new_status" value="replied">
                <button type="submit" class="text-slate-400 hover:text-purple-500 transition-colors p-1.5 rounded-lg hover:bg-purple-50" title="Mark as Replied">
                  <i class="fa-solid fa-reply text-xs"></i>
                </button>
              </form>
              <?php endif; ?>
              <?php if ($sub['status'] !== 'archived'): ?>
              <form method="POST" class="inline">
                <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">
                <input type="hidden" name="new_status" value="archived">
                <button type="submit" class="text-slate-400 hover:text-slate-600 transition-colors p-1.5 rounded-lg hover:bg-slate-100" title="Archive">
                  <i class="fa-solid fa-box-archive text-xs"></i>
                </button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <!-- Detail row (hidden by default) -->
        <tr class="detail-row hidden" id="detail-<?= $sub['id'] ?>">
          <td colspan="8" class="px-5 py-5 bg-slate-50 border-b border-slate-200">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
              <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Phone</span>
                <p class="text-slate-700 mt-1"><?= !empty($sub['phone']) ? htmlspecialchars($sub['phone']) : '<span class="text-slate-300">—</span>' ?></p>
              </div>
              <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Organization</span>
                <p class="text-slate-700 mt-1"><?= !empty($sub['organization'] ?? '') ? htmlspecialchars($sub['organization']) : '<span class="text-slate-300">—</span>' ?></p>
              </div>
              <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Inquiry Type</span>
                <p class="text-slate-700 mt-1"><?= htmlspecialchars(trim((string) ($sub['inquiry_label'] ?? '')) ?: ucfirst((string) $sub['inquiry_type'])) ?></p>
              </div>
              <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Submitted At</span>
                <p class="text-slate-700 mt-1"><?= date('F d, Y \a\t g:i:s A', strtotime($sub['submitted_at'])) ?></p>
              </div>
              <?php $ratingValue = (int) ($sub['rating'] ?? 0); ?>
              <?php if ($ratingValue > 0): ?>
              <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Rating</span>
                <p class="mt-1 text-sm"><span class="text-yellow-500 tracking-wide"><?= str_repeat('&#9733;', $ratingValue) . str_repeat('&#9734;', 5 - $ratingValue) ?></span> <span class="text-slate-500 font-semibold"><?= $ratingValue ?>/5</span></p>
              </div>
              <?php endif; ?>
              <?php if (!empty($sub['is_anonymous'])): ?>
              <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Reporting</span>
                <p class="mt-1"><span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200"><i class="fa-solid fa-user-secret"></i> Submitted Anonymously</span></p>
              </div>
              <?php endif; ?>
              <?php if (!empty($sub['volunteer_interest'])): ?>
              <div>
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Application</span>
                <p class="mt-1"><span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-teal-50 text-teal-700 border border-teal-200"><i class="fa-solid fa-hands-holding-circle"></i> Volunteer Application</span></p>
              </div>
              <?php endif; ?>
            </div>
            <?php if (!empty($sub['attachment'])): ?>
            <div class="mt-4">
              <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Attachment</span>
              <p class="mt-1.5">
                <a href="view-cv.php?id=<?= (int) $sub['id'] ?>" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 bg-white border border-slate-200 rounded-xl px-4 py-2 text-sm font-semibold text-brandRed hover:bg-brandRed hover:text-white transition-colors">
                  <i class="fa-solid fa-file-pdf text-xs"></i> Open <?= $sub['inquiry_type'] === 'career' ? 'CV' : 'Attachment' ?> (<?= htmlspecialchars(basename($sub['attachment'])) ?>)
                </a>
              </p>
            </div>
            <?php endif; ?>
            <div class="mt-4">
              <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Message</span>
              <div class="mt-1.5 p-4 bg-white rounded-xl border border-slate-200 text-slate-700 text-sm leading-relaxed whitespace-pre-wrap"><?= nl2br(htmlspecialchars($sub['message'])) ?></div>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.querySelectorAll('.submission-row').forEach(function(row) {
  row.addEventListener('click', function() {
    var id = this.dataset.id;
    var detail = document.getElementById('detail-' + id);
    if (detail) {
      detail.classList.toggle('hidden');
    }
  });
});

// Form selector dropdown
(function() {
  var btn = document.getElementById('form-tab-btn');
  var menu = document.getElementById('form-tab-menu');
  if (!btn || !menu) return;
  function close() { menu.classList.add('hidden'); btn.setAttribute('aria-expanded', 'false'); }
  btn.addEventListener('click', function(e) {
    e.stopPropagation();
    var open = menu.classList.toggle('hidden');
    btn.setAttribute('aria-expanded', open ? 'false' : 'true');
  });
  document.addEventListener('click', function(e) {
    if (!menu.classList.contains('hidden') && !menu.contains(e.target) && e.target !== btn) close();
  });
  document.addEventListener('keydown', function(e) { if (e.key === 'Escape') close(); });
})();

// Status actions must return to the active form tab.
(function() {
  var tab = <?= json_encode($filterForm) ?>;
  if (!tab) return;
  document.querySelectorAll('form[method="POST"]').forEach(function(form) {
    if (form.querySelector('input[name="return_form"]')) return;
    var input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'return_form';
    input.value = tab;
    form.appendChild(input);
  });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
