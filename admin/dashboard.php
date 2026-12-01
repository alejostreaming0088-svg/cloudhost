<?php
require_once dirname(__DIR__) . '/app/Helpers/Bootstrap.php';
$user = requireAdmin();
$pdo = forjaDatabase();
$stats = [
  'clientes' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role_id=2")->fetchColumn(),
  'servicios' => (int)$pdo->query("SELECT COUNT(*) FROM hosting_services")->fetchColumn(),
  'dominios' => (int)$pdo->query("SELECT COUNT(*) FROM domains")->fetchColumn(),
  'bases' => (int)$pdo->query("SELECT COUNT(*) FROM `databases` WHERE status='active'")->fetchColumn(),
];
$activity = $pdo->query('SELECT action,entity_type,ip_address,created_at FROM activity_logs ORDER BY created_at DESC LIMIT 8')->fetchAll();
$title = 'Dashboard';
require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/sidebar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h3 mb-1">Dashboard administrativo</h1><p class="text-secondary mb-0">Resumen general de FORJA HOSTING</p></div></div>
<div class="row g-3 mb-4">
<?php
$cards = [['Clientes',$stats['clientes'],'people'],['Servicios',$stats['servicios'],'hdd-stack'],['Dominios',$stats['dominios'],'globe2'],['Bases de datos',$stats['bases'],'database']];
foreach($cards as [$label,$value,$icon]): ?>
<div class="col-sm-6 col-xl-3"><div class="card stat-card"><div class="card-body d-flex align-items-center gap-3"><div class="stat-icon"><i class="bi bi-<?=e($icon)?>"></i></div><div><small class="text-secondary"><?=e($label)?></small><h2 class="h4 mb-0"><?=e($value)?></h2></div></div></div></div>
<?php endforeach ?>
</div>
<div class="row g-3"><div class="col-xl-8"><div class="card table-card"><div class="card-header bg-transparent"><strong>Actividad reciente</strong></div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Acción</th><th>Entidad</th><th>IP</th><th>Fecha</th></tr></thead><tbody><?php foreach($activity as $row): ?><tr><td><?=e($row['action'])?></td><td><?=e($row['entity_type'] ?: '-')?></td><td><?=e($row['ip_address'] ?: '-')?></td><td><?=e($row['created_at'])?></td></tr><?php endforeach ?></tbody></table></div></div></div>
<div class="col-xl-4"><div class="card table-card h-100"><div class="card-body"><strong>Estado del sistema</strong><hr><div class="d-flex justify-content-between"><span>Web</span><span class="badge text-bg-success">Operativo</span></div><div class="d-flex justify-content-between mt-3"><span>MariaDB</span><span class="badge text-bg-success">Conectado</span></div><div class="d-flex justify-content-between mt-3"><span>Nginx</span><span class="badge text-bg-success">Activo</span></div></div></div></div></div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
