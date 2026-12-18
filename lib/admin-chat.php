<?php
declare(strict_types=1);

require_once __DIR__.'/levelgame-team.php';

function lgh_adminchat_route(): bool
{
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: private, no-store, max-age=0, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

    $viewer = current_user();
    if (lg_site_profile() !== 'network' || !$viewer || ($viewer['status'] ?? '') !== 'active' || (int)($viewer['id'] ?? 0) <= 0 || !lg_team_adminchat($viewer)) {
        http_response_code(404);
        echo 'Nie znaleziono strony.';
        return true;
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
        header('Allow: GET, HEAD, POST');
        http_response_code(405);
        return true;
    }
    if ($method === 'HEAD') return true;

    $adminChatDraft = '';
    $adminChatError = '';
    if ($method === 'POST') {
        if (!is_string($_POST['csrf'] ?? null) || !csrf_ok()) {
            http_response_code(403);
            echo 'Sesja formularza wygasła. Wróć do AdminChatu i spróbuj ponownie.';
            return true;
        }
        $body = $_POST['body'] ?? '';
        if (is_string($body) && strlen($body) <= 6000) {
            $body = str_replace(["\r\n", "\r"], "\n", $body);
            $body = trim($body);
            if (preg_match('/\A.{1,1500}\z/su', $body) === 1 && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $body) === 0 && preg_match('/[^\p{Z}\s]/u', $body) === 1) {
                try {
                    $stmt = db()->prepare('INSERT INTO lgh_adminchat_messages (author_id, body, sent_at) VALUES (?, ?, ?)');
                    $stmt->execute([(int)$viewer['id'], $body, time()]);
                    header('Location: /hub/adminchat#adminchat-recent', true, 303);
                    return true;
                } catch (Throwable $error) {
                    error_log('AdminChat write: '.get_class($error));
                    http_response_code(503);
                    $adminChatDraft = $body;
                    $adminChatError = 'Wiadomość nie została zapisana. Spróbuj ponownie później.';
                }
            }
        }
        if ($adminChatError === '') {
            http_response_code(422);
            $adminChatError = 'Wpisz wiadomość (od 1 do 1500 znaków).';
        }
    }

    $cursor = $_GET['before'] ?? null;
    $adminChatBefore = ($method !== 'POST' && is_string($cursor) &&
        preg_match('/\A[1-9][0-9]{0,18}\z/', $cursor) === 1 && filter_var($cursor, FILTER_VALIDATE_INT) !== false)
        ? (int)$cursor : null;
    $adminChatRows = [];
    $adminChatOlder = null;
    try {
        $statement = db()->prepare(
            'SELECT m.id, m.body, m.sent_at, u.username FROM lgh_adminchat_messages m '.
            'LEFT JOIN users u ON u.id = m.author_id '.
            ($adminChatBefore === null ? '' : 'WHERE m.id < ? ').
            'ORDER BY m.id DESC LIMIT 51'
        );
        $statement->execute($adminChatBefore === null ? [] : [$adminChatBefore]);
        $adminChatRows = $statement->fetchAll(PDO::FETCH_ASSOC);
        if (count($adminChatRows) > 50) {
            array_pop($adminChatRows);
            $adminChatOlder = (int)end($adminChatRows)['id'];
        }
        $adminChatRows = array_reverse($adminChatRows);
    } catch (Throwable $error) {
        error_log('AdminChat history: '.get_class($error));
        if ($adminChatError === '') $adminChatError = 'Historia jest chwilowo niedostępna.';
        http_response_code(503);
    }
    require dirname(__DIR__).'/templates/default/admin-chat.php';
    return true;
}
