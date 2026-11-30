<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pageTitle = 'Newsletter Subscribers';

if (isPost()) {
    if (!isset($_POST['csrf_token']) || !verifyCSRF($_POST['csrf_token'])) {
        setFlash('error', 'Invalid security token.');
        redirect('newsletter.php');
    }

    global $pdo;

    if (isset($_POST['toggle_status'])) {
        $id = (int) $_POST['subscriber_id'];
        $stmt = $pdo->prepare("UPDATE newsletter_subscribers SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?");
        $stmt->execute([$id]);
        setFlash('success', "Subscriber #$id status updated.");
        redirect('newsletter.php');
    }

    if (isset($_POST['delete_subscriber'])) {
        $id = (int) $_POST['subscriber_id'];
        $stmt = $pdo->prepare("DELETE FROM newsletter_subscribers WHERE id = ?");
        $stmt->execute([$id]);
        setFlash('success', "Subscriber #$id removed.");
        redirect('newsletter.php');
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$conditions = [];
$params = [];
if ($search !== '') {
    $conditions[] = "email LIKE ?";
    $params[] = '%' . $search . '%';
}

global $pdo;
$sql = "SELECT * FROM newsletter_subscribers";
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}
$sql .= " ORDER BY subscribed_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subscribers = $stmt->fetchAll();

$totalActive = 0;
$totalAll = count($subscribers);
foreach ($subscribers as $sub) {
    if ((int) ($sub['is_active'] ?? 0) === 1) {
        $totalActive++;
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
  <div>
    <h1 class="text-2xl font-bold text-slate-900 font-heading">Newsletter Subscribers</h1>
    <p class="text-slate-500 text-sm mt-1">People who subscribed to newsletter and impact updates from the website footer.</p>
  </div>
  <div class="flex items-center gap-3 text-sm text-slate-500">
    <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-xl px-4 py-2 font-semibold">
      <i class="fa-solid fa-user-check"></i>
      <?= $totalActive ?> active
    </span>
    <span class="inline-flex items-center gap-1.5 bg-white border border-slate-200 rounded-xl px-4 py-2 font-semibold">
      <i class="fa-solid fa-envelope text-brandRed"></i>
      <?= $totalAll ?> total
    </span>
  </div>
</div>

<!-- Search -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6">
  <form method="GET" class="flex flex-col sm:flex-row gap-3">
    <div class="flex-1">
      <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Search by email</label>
      <input type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="someone@example.com"
             class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brandRed/20 focus:border-brandRed transition-colors">
    </div>
    <div class="flex items-end gap-2">
      <button type="submit" class="bg-brandRed text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-brandRed-hover transition-colors shadow-sm">
        <i class="fa-solid fa-magnifying-glass mr-1"></i> Search
      </button>
      <?php if ($search !== ''): ?>
      <a href="newsletter.php" class="bg-slate-100 text-slate-600 px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-slate-200 transition-colors">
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
          <th class="text-left px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Email Address</th>
          <th class="text-left px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Status</th>
          <th class="text-left px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Subscribed</th>
          <th class="text-right px-5 py-3 font-semibold text-slate-600 text-xs uppercase tracking-wider">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($subscribers)): ?>
        <tr>
          <td colspan="5" class="px-5 py-12 text-center text-slate-400">
            <i class="fa-solid fa-mail-bulk text-3xl mb-3 block text-slate-300"></i>
            <?= $search !== '' ? 'No subscribers match your search.' : 'No newsletter subscribers yet.' ?>
          </td>
        </tr>
        <?php else: ?>
        <?php foreach ($subscribers as $i => $sub): ?>
        <tr class="border-b border-slate-100 transition-colors <?= $i % 2 === 0 ? '' : 'bg-slate-50/50' ?>">
          <td class="px-5 py-3 text-slate-500 font-mono text-xs"><?= (int) $sub['id'] ?></td>
          <td class="px-5 py-3 font-semibold text-slate-900">
            <span class="inline-flex items-center gap-2">
              <i class="fa-solid fa-envelope text-slate-300 text-xs"></i>
              <?= htmlspecialchars($sub['email']) ?>
            </span>
          </td>
          <td class="px-5 py-3">
            <?php if ((int) ($sub['is_active'] ?? 0) === 1): ?>
            <span class="inline-flex text-[11px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200">Active</span>
            <?php else: ?>
            <span class="inline-flex text-[11px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 border border-slate-200">Unsubscribed</span>
            <?php endif; ?>
          </td>
          <td class="px-5 py-3 text-slate-500 text-xs"><?= !empty($sub['subscribed_at']) ? date('M d, Y g:i A', strtotime($sub['subscribed_at'])) : '—' ?></td>
          <td class="px-5 py-3 text-right">
            <div class="flex items-center justify-end gap-1">
              <form method="POST" class="inline">
                <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                <input type="hidden" name="toggle_status" value="1">
                <input type="hidden" name="subscriber_id" value="<?= (int) $sub['id'] ?>">
                <button type="submit" class="text-slate-400 hover:text-blue-500 transition-colors p-1.5 rounded-lg hover:bg-blue-50"
                        title="<?= (int) ($sub['is_active'] ?? 0) === 1 ? 'Deactivate' : 'Reactivate' ?>">
                  <i class="fa-solid <?= (int) ($sub['is_active'] ?? 0) === 1 ? 'fa-user-slash' : 'fa-user-check' ?> text-xs"></i>
                </button>
              </form>
              <form method="POST" class="inline" onsubmit="return confirm('Remove this subscriber permanently?')">
                <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                <input type="hidden" name="delete_subscriber" value="1">
                <input type="hidden" name="subscriber_id" value="<?= (int) $sub['id'] ?>">
                <button type="submit" class="text-slate-400 hover:text-rose-600 transition-colors p-1.5 rounded-lg hover:bg-rose-50" title="Delete">
                  <i class="fa-solid fa-trash text-xs"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
