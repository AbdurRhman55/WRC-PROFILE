<?php
/**
 * Admin notification bell data (AJAX / JSON).
 *
 * GET  ?action=count        -> { unread }
 * GET  ?action=list         -> { unread, notifications: [...] }
 * POST action=mark_read     -> mark one notification read
 * POST action=mark_all     -> mark every notification read
 */
require_once __DIR__ . '/config.php';
requireLogin();

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

global $pdo;

function notifJson(array $payload): void
{
    echo json_encode($payload);
    exit;
}

/** Latest notifications, unread count first. Safe on pre-migration DBs. */
function notifState(int $limit = 20): array
{
    global $pdo;
    $unread = 0;
    $rows = [];
    try {
        $unread = (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications WHERE is_read = 0')->fetchColumn();
        $stmt = $pdo->query('SELECT id, type, title, message, link, is_read, created_at FROM admin_notifications ORDER BY id DESC LIMIT ' . max(1, min(50, $limit)));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        // Age is computed here (PHP/MySQL share the host clock) so the
        // browser never has to guess the server's timezone.
        foreach ($rows as $i => $row) {
            $rows[$i]['age'] = max(0, time() - strtotime((string) $row['created_at']));
        }
    } catch (Throwable $e) {
        // Table not migrated yet - the bell simply stays quiet.
        $unread = 0;
        $rows = [];
    }
    return ['unread' => $unread, 'notifications' => $rows];
}

$action = $_REQUEST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRF($_POST['csrf_token'])) {
        notifJson(['success' => false, 'message' => 'Invalid security token.']);
    }
    if ($action === 'mark_read') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare('UPDATE admin_notifications SET is_read = 1 WHERE id = ?');
            $stmt->execute([$id]);
        } catch (Throwable $e) {
            notifJson(['success' => false, 'message' => 'Notifications unavailable.']);
        }
        notifJson(['success' => true] + notifState());
    }
    if ($action === 'mark_all') {
        try {
            $pdo->exec('UPDATE admin_notifications SET is_read = 1 WHERE is_read = 0');
        } catch (Throwable $e) {
            notifJson(['success' => false, 'message' => 'Notifications unavailable.']);
        }
        notifJson(['success' => true] + notifState());
    }
    notifJson(['success' => false, 'message' => 'Unknown action.']);
}

if ($action === 'count') {
    $state = notifState(1);
    notifJson(['unread' => $state['unread']]);
}
if ($action === 'list') {
    notifJson(['success' => true] + notifState());
}

notifJson(['success' => false, 'message' => 'Unknown action.']);
