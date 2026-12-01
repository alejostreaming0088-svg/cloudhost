<?php
require_once dirname(__DIR__) . '/app/Helpers/Bootstrap.php';
if (isLoggedIn()) redirect(currentUser()['role'] === 'admin' ? '/admin/dashboard.php' : '/cliente/dashboard.php');

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $stmt = forjaDatabase()->prepare('SELECT u.*, r.name AS role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.email=?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'active' || !password_verify($password, $user['password_hash'])) {
        $error = 'Credenciales incorrectas o cuenta inactiva.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role'],
        ];
        $update = forjaDatabase()->prepare('UPDATE users SET last_login_at=CURRENT_TIMESTAMP WHERE id=?');
        $update->execute([$user['id']]);
        logActivity((int) $user['id'], 'auth.login');
        redirect($user['role'] === 'admin' ? '/admin/dashboard.php' : '/cliente/dashboard.php');
    }
}
?>
<!doctype html>
<html lang="es" data-bs-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Iniciar sesión - FORJA HOSTING</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="auth-layout"><main class="card auth-card p-4 p-md-5"><div class="d-flex align-items-center gap-3 mb-4"><div class="auth-card brand-auth">FH</div><div><h1 class="h4 mb-0">FORJA HOSTING</h1><small class="text-secondary">Acceso al panel</small></div></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrfField() ?><div class="mb-3"><label class="form-label">Correo electrónico</label><input class="form-control" type="email" name="email" maxlength="190" required autocomplete="email"></div>
<div class="mb-3"><label class="form-label">Contraseña</label><input class="form-control" type="password" name="password" minlength="8" required autocomplete="current-password"></div>
<button class="btn btn-primary w-100">Entrar</button></form><div class="d-flex justify-content-between mt-3 small"><a href="/register.php">Crear cuenta</a><a href="/forgot_password.php">Recuperar contraseña</a></div></main></body></html>
