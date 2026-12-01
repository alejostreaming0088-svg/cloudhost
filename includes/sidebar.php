<?php
$base = $user['role'] === 'admin' ? '/admin' : '/cliente';
$current = $_SERVER['REQUEST_URI'] ?? '';
?>
<aside class="sidebar">
  <a class="brand" href="<?= e($base) ?>/dashboard.php"><span>FH</span><strong>FORJA</strong></a>
  <nav class="sidebar-nav">
    <a class="<?= str_contains($current,'dashboard') ? 'active' : '' ?>" href="<?= e($base) ?>/dashboard.php"><i class="bi bi-grid"></i><span>Dashboard</span></a>
    <?php if ($user['role'] === 'admin'): ?>
      <a href="/admin/clientes.php"><i class="bi bi-people"></i><span>Clientes</span></a>
      <a href="/admin/planes.php"><i class="bi bi-box-seam"></i><span>Planes</span></a>
      <a href="/admin/servicios.php"><i class="bi bi-hdd-stack"></i><span>Servicios</span></a>
      <a href="/admin/dominios.php"><i class="bi bi-globe2"></i><span>Dominios</span></a>
      <a href="/admin/bases_datos.php"><i class="bi bi-database"></i><span>Bases de datos</span></a>
      <a href="/admin/contenedores.php"><i class="bi bi-box"></i><span>Contenedores</span></a>
      <a href="/admin/respaldos.php"><i class="bi bi-clock-history"></i><span>Respaldos</span></a>
      <a href="/admin/configuracion.php"><i class="bi bi-gear"></i><span>Configuración</span></a>
    <?php else: ?>
      <a href="/cliente/mi_hosting.php"><i class="bi bi-hdd-stack"></i><span>Mi hosting</span></a>
      <a href="/cliente/mis_dominios.php"><i class="bi bi-globe2"></i><span>Dominios</span></a>
      <a href="/cliente/mis_bases_datos.php"><i class="bi bi-database"></i><span>Bases de datos</span></a>
      <a href="/cliente/administrador_archivos.php"><i class="bi bi-folder2-open"></i><span>Archivos</span></a>
      <a href="/cliente/respaldos.php"><i class="bi bi-clock-history"></i><span>Respaldos</span></a>
      <a href="/cliente/perfil.php"><i class="bi bi-person"></i><span>Perfil</span></a>
    <?php endif; ?>
  </nav>
</aside>
<main class="main-panel">
  <header class="topbar">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
    <div class="ms-auto d-flex align-items-center gap-2">
      <button class="btn btn-sm btn-outline-secondary" id="themeToggle" title="Cambiar tema"><i class="bi bi-moon-stars"></i></button>
      <span class="small text-secondary"><?= e($user['name']) ?></span>
      <a class="btn btn-sm btn-outline-danger" href="/logout.php"><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </header>
  <div class="content">
