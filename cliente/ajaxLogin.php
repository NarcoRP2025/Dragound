<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    auth_json(0, 405);
}

$login = trim((string)($_POST['u'] ?? ''));
$password = (string)($_POST['p'] ?? '');
$remember = ((string)($_POST['r'] ?? '0') === '1');

if ($login === '' || $password === '' || strlen($login) > 190 || strlen($password) > 72) {
    auth_json(0);
}

try {
    $pdo = auth_db();
    $stmt = $pdo->prepare(
        'SELECT id, rank, password_hash
           FROM users
          WHERE Name = :username OR email = :email
          ORDER BY id ASC
          LIMIT 1'
    );
    $stmt->execute(array(':username' => $login, ':email' => $login));
    $user = $stmt->fetch();

    if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
        auth_json(0);
    }

    $token = auth_create_game_token($pdo, (int)$user['id'], $remember);
    auth_json(auth_game_payload($pdo, (int)$user['id'], $token));
} catch (Throwable $e) {
    error_log('[ajaxLogin] ' . $e->getMessage());
    auth_json(0, 500);
}
