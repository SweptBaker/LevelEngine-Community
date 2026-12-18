<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

function lgb_users_reply(int $status, array $result): never
{
    http_response_code($status);
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    require __DIR__.'/../lib/bootstrap.php';
    start_session();
    $admin = current_user();
    if (!$admin) lgb_users_reply(401, ['ok' => false]);
    if (lg_site_profile() !== 'network' || ($admin['status'] ?? '') !== 'active' || empty($admin['can_access_admin']) || !has_permission('manage_settings', $admin)) {
        lgb_users_reply(403, ['ok' => false]);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        header('Allow: GET');
        lgb_users_reply(405, ['ok' => false]);
    }
    $query = $_GET['q'] ?? '';
    if (!is_string($query) || !preg_match('/\A[A-Za-z0-9_]{2,50}\z/', $query)) {
        lgb_users_reply(200, ['ok' => true, 'usernames' => []]);
    }
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $prefix = str_replace('_', '!_', $query).'%';
    $statement = db()->prepare("SELECT username FROM users WHERE status='active' AND username LIKE ? ESCAPE '!' ORDER BY username ASC LIMIT 10");
    $statement->execute([$prefix]);
    lgb_users_reply(200, ['ok' => true, 'usernames' => $statement->fetchAll(PDO::FETCH_COLUMN)]);
} catch (Throwable $error) {
    error_log('Game badge username lookup: '.get_class($error));
    lgb_users_reply(503, ['ok' => false]);
}
