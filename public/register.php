<?php
require_once dirname(__DIR__) . '/app/Helpers/Bootstrap.php';
if (isLoggedIn()) redirect('/cliente/dashboard.php');
$error = null;
$plans = forjaDatabase()->query('SELECT id,name,price,disk_mb FROM hosting_plans WHERE active=1 ORDER BY price')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $planId = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
    if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
        $error = 'Completa los datos y usa una contraseña de al menos 10 caracteres.';
    } elseif (!$planId) {
        $error = 'Selecciona un plan válido.';
    } else {
        $pdo = forjaDatabase();
        $exists = $pdo->prepare('SELECT id FROM users WHERE email=?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $error = 'Este correo ya está registrado.';
        } else {
            $plan = $pdo->prepare('SELECT * FROM hosting_plans WHERE id=? AND active=1');
            $plan->execute([$planId]);
            $plan = $plan->fetch();
            if (!$plan) { $error = 'El plan seleccionado no está disponible.'; }
            else {
                try {
                    $pdo->beginTransaction();
                    $insert = $pdo->prepare('INSERT INTO users (role_id,name,email,password_hash,status) VALUES (2,?,?,?,\'active\')');
                    $insert->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
                    $userId = (int) $pdo->lastInsertId();
                    $slug = strtolower(preg_replace('/[^a-z0-9]+/i','-',substr($name,0,30)) ?? 'cliente');
                    $slug = trim($slug,'-');
                    $servicePath = '/srv/forja/clientes/' . $slug . '-' . $userId;
                    $insertService = $pdo->prepare('INSERT INTO hosting_services (user_id,plan_id,name,filesystem_path,status) VALUES (?,?,?, ?,\'active\')');
                    $insertService->execute([$userId,$planId,'Hosting principal',$servicePath]);
                    $pdo->commit();
                    $hostPath = dirname(__DIR__) . '/clientes/' . $slug . '-' . $userId;
                    if (!is_dir($hostPath)) mkdir($hostPath,0750,true);
                    file_put_contents($hostPath . '/index.php', "<?php echo '<h1>FORJA HOSTING</h1><p>Tu proyecto PHP está listo.</p>'; ?>\n");
                    logActivity($userId,'auth.register','user',$userId);
                    flash('success','Cuenta creada correctamente.');
                    redirect('/login.php');
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $error = 'No se pudo completar el registro.';
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="es" data-bs-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Crear cuenta - FORJA HOSTING</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="auth-layout"><main class="card auth-card p-4 p-md-5"><h1 class="h4 mb-1">Crear cuenta</h1><p class="text-secondary mb-4">Comienza con FORJA HOSTING</p>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><form method="post"><?= csrfField() ?>
<div class="mb-3"><label class="form-label">Nombre</label><input class="form-control" name="name" maxlength="100" required></div>
<div class="mb-3"><label class="form-label">Correo electrónico</label><input class="form-control" type="email" name="email" maxlength="190" required></div>
<div class="mb-3"><label class="form-label">Contraseña</label><input class="form-control" type="password" name="password" minlength="10" required></div>
<div class="mb-3"><label class="form-label">Plan</label><select class="form-select" name="plan_id" required><option value="">Selecciona...</option><?php foreach($plans as $plan): ?><option value="<?= (int)$plan['id'] ?>"><?= e($plan['name']) ?> - $<?= e($plan['price']) ?>/mes</option><?php endforeach ?></select></div>
<button class="btn btn-primary w-100">Crear cuenta</button></form><p class="small text-center mt-3 mb-0"><a href="/login.php">Ya tengo una cuenta</a></p></main></body></html>
