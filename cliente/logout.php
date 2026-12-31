<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

try {
    if (!empty($_SESSION['game_token_hash'])) {
        $stmt = auth_db()->prepare('DELETE FROM account_sessions WHERE token_hash = :token_hash');
        $stmt->execute(array(':token_hash' => $_SESSION['game_token_hash']));
    }
} catch (Throwable $e) {
    error_log('[logout] ' . $e->getMessage());
}

$_SESSION = array();
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

header('Location: /');
exit;
