<?php
require_once dirname(__DIR__) . '/app/Helpers/Bootstrap.php';
$token = (string) ($_GET['token'] ?? '');
$error = null;
$valid = false;
if ($token !== '') {
    $stmt = forjaDatabase()->prepare('SELECT id FROM users WHERE reset_token=? AND reset_expires_at>NOW()');
    $stmt->execute([hash('sha256',$token)]);
    $valid = (bool) $stmt->fetch();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $token = (string) ($_POST['token'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    if (strlen($password) < 10) $error = 'La contraseña debe tener al menos 10 caracteres.';
    else {
        $hash = hash('sha256',$token);
        $stmt = forjaDatabase()->prepare('SELECT id FROM users WHERE reset_token=? AND reset_expires_at>NOW()');
        $stmt->execute([$hash]);
        $user = $stmt->fetch();
        if (!$user) $error = 'El enlace no es válido o ha expirado.';
        else {
            $update = forjaDatabase()->prepare('UPDATE users SET password_hash=?,reset_token=NULL,reset_expires_at=NULL WHERE id=?');
            $update->execute([password_hash($password,PASSWORD_DEFAULT),(int)$user['id']]);
            logActivity((int)$user['id'],'auth.password_reset');
            flash('success','Contraseña restablecida.');
            redirect('/login.php');
        }
    }
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Restablecer contraseña</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="bg-light d-grid place-items-center"style="min-height:100vh"><main class="card shadow p-4"style="width:min(430px,92vw)"><h1 class="h4">Nueva contraseña</h1><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif?><?php if(!$valid&&!$_POST):?><div class="alert alert-warning">El enlace no es válido.</div><?php else:?><form method="post"><?=csrfField()?><input type="hidden"name="token"value="<?=e($token)?>"><input class="form-control mb-3"type="password"name="password"minlength="10"required><button class="btn btn-primary w-100">Restablecer</button></form><?php endif?></main></body></html>
