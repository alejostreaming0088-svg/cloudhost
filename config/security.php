<?php
declare(strict_types=1);

function forjaSessionStart(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name(getenv('SESSION_NAME') ?: 'forja_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (getenv('SESSION_SECURE') ?: 'false') === 'true',
        'httponly' => true,
        'samesite' => getenv('SESSION_SAMESITE') ?: 'Lax',
    ]);
    session_start();
}

function csrfToken(): string
{
    forjaSessionStart();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    forjaSessionStart();
    $valid = isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals((string) $_SESSION['csrf_token'], (string) $_POST['csrf_token']);
    if (!$valid) {
        http_response_code(419);
        exit('Solicitud inválida');
    }
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function encryptSecret(string $plaintext): string
{
    $app = require dirname(__DIR__) . '/config/app.php';
    $key = hash('sha256', (string) $app['key'], true);
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) {
        throw new RuntimeException('No se pudo proteger la credencial.');
    }
    return base64_encode($iv . $tag . $cipher);
}

function decryptSecret(string $encoded): string
{
    $app = require dirname(__DIR__) . '/config/app.php';
    $key = hash('sha256', (string) $app['key'], true);
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) < 28) {
        throw new RuntimeException('Credencial inválida.');
    }
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($plain === false) {
        throw new RuntimeException('No se pudo descifrar la credencial.');
    }
    return $plain;
}

function secureRandom(int $bytes = 24): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}
