<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
requireAdmin('');
header('Cache-Control: no-store');
$root='';$section='historial';$pageTitle='Copias de seguridad';
if(isPost()){
    verifyCsrf();
    $db=connection();
    $data=['format'=>'bookmanager-catalog-v1','created_at'=>gmdate('c'),'tables'=>[
      'publicadores'=>(new Editorial($db))->getAll(),
      'tiendas'=>(new Tienda($db))->getAll(),
      'titulos'=>$db->query('SELECT * FROM titulos ORDER BY id_titulo')->fetchAll()
    ]];
    $json=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="bookmanager-catalog-'.gmdate('Ymd-His').'.json"');
    echo $json;exit;
}
require __DIR__.'/includes/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Administración</div><h1>Copias de seguridad</h1><p class="sub">Exportación del catálogo en formato JSON.</p></div></div>
<section class="panel"><h2 class="h5">Descargar copia del catálogo</h2><p>Incluye tiendas, títulos y editoriales. No incluye contraseñas, sesiones ni tablas históricas.</p><p class="sub mb-3">No sustituye una copia SQL completa de phpMyAdmin. La exportación de las tablas MyISAM no es atómica si hay escrituras simultáneas.</p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button type="submit" class="btn btn-primary"><?=bmIcon('download')?> Descargar JSON</button></form></section>
<?php require __DIR__.'/includes/footer.php'; ?>
