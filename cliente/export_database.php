<?php
require_once dirname(__DIR__).'/app/Helpers/Bootstrap.php';$user=requireLogin();
$export=$_SESSION['db_export']??null;if(!$export||!preg_match('/^[a-z][a-z0-9_]{2,63}$/',$export['name'])||!preg_match('/^[a-z][a-z0-9_]{2,63}$/',$export['user']))exit('Exportación no disponible.');
$tmp=tempnam(sys_get_temp_dir(),'forja-db-');$descriptors=[1=>['file',$tmp,'w'],2=>['pipe','w']];$process=proc_open(['mariadb-dump','-h','mariadb','-u',$export['user'],'-p'.$export['password'],$export['name']],$descriptors,$pipes);if(!is_resource($process))exit('No se pudo crear el respaldo.');
$error=stream_get_contents($pipes[2]);$code=proc_close($process);if($code!==0){unlink($tmp);exit('Error al exportar: '.$error);}
header('Content-Type: application/sql');header('Content-Disposition: attachment; filename="'.$export['name'].'.sql"');header('Content-Length: '.filesize($tmp));readfile($tmp);unlink($tmp);unset($_SESSION['db_export']);
