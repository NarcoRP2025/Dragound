<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    auth_json('Solicitud no permitida.', 405);
}

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$gender = strtolower((string)($_POST['gender'] ?? 'm'));

if (!preg_match('/^[A-Za-z0-9_]{3,15}$/D', $name)) {
    auth_json('El usuario debe tener entre 3 y 15 caracteres: letras, numeros o guion bajo.');
}
if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    auth_json('Ingresa un correo electronico valido.');
}
if (strlen($password) < 8 || strlen($password) > 72) {
    auth_json('La contraseña debe tener entre 8 y 72 caracteres.');
}
if (!in_array($gender, array('m', 'f'), true)) {
    $gender = 'm';
}

try {
    $pdo = auth_db();

    $check = $pdo->prepare('SELECT id FROM users WHERE Name = :username OR email = :email LIMIT 1');
    $check->execute(array(':username' => $name, ':email' => $email));
    if ($check->fetch()) {
        auth_json('Ese nombre de usuario o correo ya esta registrado.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare(
        'INSERT INTO users (Name, email, password_hash, gender)
         VALUES (:username, :email, :password_hash, :gender)'
    );
    $insert->execute(array(
        ':username' => $name,
        ':email' => $email,
        ':password_hash' => $hash,
        ':gender' => $gender
    ));

    $userId = (int)$pdo->lastInsertId();
    $token = auth_create_game_token($pdo, $userId, true);
    auth_json(auth_game_payload($pdo, $userId, $token));
} catch (Throwable $e) {
    error_log('[ajaxRegister] ' . $e->getMessage());
    auth_json('No se pudo crear la cuenta. Revisa la conexion y la estructura de la base de datos.', 500);
}
