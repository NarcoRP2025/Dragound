<?php
declare(strict_types=1);

/*
 * Autenticacion local para XAMPP + MariaDB.
 * Cambia estos datos si tu instalacion usa otra configuracion.
 */
const AUTH_DB_HOST = '127.0.0.1';
const AUTH_DB_PORT = 3306;
const AUTH_DB_NAME = 'db_clone';
const AUTH_DB_USER = 'root';
const AUTH_DB_PASS = '';

function auth_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . AUTH_DB_HOST . ';port=' . AUTH_DB_PORT .
           ';dbname=' . AUTH_DB_NAME . ';charset=utf8mb4';

    $pdo = new PDO($dsn, AUTH_DB_USER, AUTH_DB_PASS, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ));

    return $pdo;
}

function auth_json($value, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function auth_create_game_token(PDO $pdo, int $userId, bool $remember): string
{
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expires = (new DateTimeImmutable('now'))
        ->add($remember ? new DateInterval('P30D') : new DateInterval('PT12H'))
        ->format('Y-m-d H:i:s');

    $pdo->prepare('DELETE FROM account_sessions WHERE expires_at <= NOW()')->execute();

    $stmt = $pdo->prepare(
        'INSERT INTO account_sessions (user_id, token_hash, expires_at)
         VALUES (:user_id, :token_hash, :expires_at)'
    );
    $stmt->execute(array(
        ':user_id' => $userId,
        ':token_hash' => $tokenHash,
        ':expires_at' => $expires
    ));

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['game_user_id'] = $userId;
    $_SESSION['game_token_hash'] = $tokenHash;

    return $token;
}

function auth_game_payload(PDO $pdo, int $userId, string $token): array
{
    $stmt = $pdo->prepare('SELECT id, rank FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(array(':id' => $userId));
    $user = $stmt->fetch();

    if (!$user) {
        throw new RuntimeException('La cuenta ya no existe.');
    }

    $online = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE online = 1')->fetchColumn();

    // El cliente espera: [user_id, user_rank, players_online, auth_key, country].
    return array((int)$user['id'], (int)$user['rank'], $online, $token, 'US');
}
