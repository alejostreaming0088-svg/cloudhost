<?php
require_once dirname(__DIR__) . '/app/Helpers/Bootstrap.php';
?>
<!doctype html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>FORJA HOSTING - Hosting propio</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body class="hero">
  <nav class="navbar navbar-expand-lg px-4 px-lg-5 py-3">
    <a class="navbar-brand text-white fw-bold" href="/">FORJA HOSTING</a>
    <div class="ms-auto d-flex gap-2">
      <?php if (isLoggedIn()): ?>
        <a class="btn btn-light" href="<?= currentUser()['role'] === 'admin' ? '/admin/dashboard.php' : '/cliente/dashboard.php' ?>">Panel</a>
      <?php else: ?>
        <a class="btn btn-outline-light" href="/login.php">Iniciar sesión</a>
        <a class="btn btn-light" href="/register.php">Crear cuenta</a>
      <?php endif; ?>
    </div>
  </nav>
  <main class="container hero-copy">
    <span class="badge text-bg-light text-dark mb-3">Hosting web gestionado</span>
    <h1>Tu plataforma. Tus reglas.</h1>
    <p class="lead mt-4 text-white-50">Alojamiento PHP, dominios, bases MariaDB y respaldos administrados desde un panel profesional.</p>
    <a class="btn btn-primary btn-lg px-4 mt-3" href="/register.php">Comenzar ahora</a>
  </main>
</body>
</html>
