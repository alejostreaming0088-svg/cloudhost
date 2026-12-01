<?php
declare(strict_types=1);

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function requireLogin(): array
{
    if (!isLoggedIn()) {
        redirect('/login.php');
    }
    return currentUser();
}

function requireAdmin(): array
{
    $user = requireLogin();
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Acceso denegado');
    }
    return $user;
}

function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }
    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $message;
}

function logActivity(?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, array $details = []): void
{
    $pdo = forjaDatabase();
    $statement = $pdo->prepare(
        'INSERT INTO activity_logs (user_id,action,entity_type,entity_id,ip_address,details) VALUES (?,?,?,?,?,?)'
    );
    $statement->execute([
        $userId,
        $action,
        $entityType,
        $entityId,
        $_SERVER['REMOTE_ADDR'] ?? null,
        json_encode($details, JSON_UNESCAPED_UNICODE),
    ]);
}
