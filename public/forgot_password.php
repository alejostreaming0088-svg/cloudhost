<?php
require_once dirname(__DIR__) . '/app/Helpers/Bootstrap.php';
$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $token = bin2hex(random_bytes(32));
    $stmt = forjaDatabase()->prepare('UPDATE users SET reset_token=?,reset_expires_at=DATE_ADD(NOW(),INTERVAL 1 HOUR) WHERE email=?');
    $stmt->execute([hash('sha256',$token),$email]);
    if ((getenv('APP_ENV') ?: 'production') !== 'production') {
        file_put_contents(dirname(__DIR__) . '/storage/logs/password-reset.log', ($GLOBALS['baseUrl'] ?? '') . '/reset_password.php?token=' . $token . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
    $message = 'Si la cuenta existe, se generó un enlace de recuperación válido por una hora.';
    logActivity(null,'auth.password_reset_requested');
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Recuperar contraseña</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="bg-light d-grid place-items-center" style="min-height:100vh"><main class="card shadow p-4" style="width:min(430px,92vw)"><h1 class="h4">Recuperar contraseña</h1><?php if($message): ?><div class="alert alert-success"><?=e($message)?></div><?php endif ?><form method="post"><?=csrfField()?><label class="form-label">Correo electrónico</label><input class="form-control mb-3" type="email" name="email" required><button class="btn btn-primary w-100">Enviar recuperación</button></form><a class="small d-block mt-3" href="/login.php">Volver al inicio de sesión</a></main></body></html>
