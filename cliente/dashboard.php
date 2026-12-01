<?php
require_once dirname(__DIR__) . '/app/Helpers/Bootstrap.php';
$user = requireLogin();
if ($user['role'] !== 'client') redirect('/admin/dashboard.php');
$pdo = forjaDatabase();
$service = $pdo->prepare('SELECT hs.*,hp.name AS plan_name,hp.disk_mb,hp.max_domains,hp.max_databases FROM hosting_services hs JOIN hosting_plans hp ON hp.id=hs.plan_id WHERE hs.user_id=? LIMIT 1');
$service->execute([$user['id']]); $service = $service->fetch();
$counts = [
 'domains' => $pdo->prepare('SELECT COUNT(*) FROM domains WHERE user_id=?'), 'databases' => $pdo->prepare('SELECT COUNT(*) FROM `databases` WHERE user_id=? AND status=\'active\''),
];
$domainsCount=0;$dbCount=0;$counts['domains']->execute([$user['id']]);$domainsCount=(int)$counts['domains']->fetchColumn();$counts['databases']->execute([$user['id']]);$dbCount=(int)$counts['databases']->fetchColumn();
$title='Dashboard';
require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/sidebar.php';
?>
<div class="mb-4"><h1 class="h3 mb-1">Hola, <?=e($user['name'])?></h1><p class="text-secondary mb-0">Administra tu alojamiento desde aquí.</p></div>
<div class="row g-3 mb-4">
<div class="col-md-4"><div class="card stat-card"><div class="card-body"><small class="text-secondary">Plan activo</small><h2 class="h5 mt-2 mb-0"><?=e($service['plan_name'] ?? 'Sin plan')?></h2></div></div></div>
<div class="col-md-4"><div class="card stat-card"><div class="card-body"><small class="text-secondary">Dominios</small><h2 class="h4 mt-2 mb-0"><?=$domainsCount?></h2></div></div></div>
<div class="col-md-4"><div class="card stat-card"><div class="card-body"><small class="text-secondary">Bases de datos</small><h2 class="h4 mt-2 mb-0"><?=$dbCount?></h2></div></div></div>
</div>
<div class="card table-card"><div class="card-body"><h2 class="h5">Servicio principal</h2><?php if($service): ?><dl class="row mb-0"><dt class="col-sm-3">Estado</dt><dd class="col-sm-9"><span class="badge text-bg-success"><?=e($service['status'])?></span></dd><dt class="col-sm-3">Espacio asignado</dt><dd class="col-sm-9"><?=e($service['disk_mb'])?> MB</dd><dt class="col-sm-3">Ruta</dt><dd class="col-sm-9"><code><?=e($service['filesystem_path'])?></code></dd></dl><?php else:?><p class="text-secondary mb-0">No tienes servicios asignados.</p><?php endif ?></div></div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
