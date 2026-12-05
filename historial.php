<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
requireAdmin('');
header('Cache-Control: no-store');
$root='';$section='historial';$pageTitle='Historial';
$activity=new Activity(connection());$available=$activity->available();$trash=($_GET['tab']??'')==='papelera';$error=null;
if(isPost()){
    verifyCsrf();
    if(!$available){http_response_code(409);exit('Historial no instalado.');}
    $event=$_POST['event']??null;
    if(!is_string($event)||!preg_match('/^[1-9][0-9]{0,19}$/D',$event)){http_response_code(400);exit('Evento inválido.');}
    try{$activity->restore($event);$_SESSION['flash']='Registro recuperado correctamente.';header('Location: historial.php?tab=papelera',true,303);exit;}
    catch(InvalidArgumentException $ex){$error=$ex->getMessage();http_response_code(422);}
    catch(PDOException $ex){$error=friendlyError($ex);http_response_code(409);}
}
$rows=$available?$activity->recent($trash):[];
require __DIR__.'/includes/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Administración</div><h1>Historial y papelera</h1><p class="sub">Últimos 200 eventos del catálogo desde la instalación del historial.</p></div><a class="btn btn-outline-secondary" href="respaldo.php">Copias de seguridad</a></div>
<?php if(!$available): ?><section class="panel"><h2 class="h5">Historial no instalado</h2><p>Importa únicamente database/bm-extension.sql en la base existente desde phpMyAdmin. El archivo no altera las tablas originales.</p></section>
<?php else: ?><nav class="nav nav-tabs mb-3" aria-label="Historial"><a class="nav-link <?=!$trash?'active':''?>" href="historial.php">Actividad</a><a class="nav-link <?=$trash?'active':''?>" href="historial.php?tab=papelera">Papelera</a></nav>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<p class="sub mb-3">Los registros pendientes requieren revisión manual. La recuperación no sobrescribe códigos existentes ni elimina datos relacionados.</p>
<section class="panel"><div class="table-responsive catalog-table"><table class="table"><thead><tr><th>Fecha</th><th>Módulo</th><th>Código</th><th>Operación</th><th>Estado</th><?php if($trash): ?><th>Acciones</th><?php endif; ?></tr></thead><tbody>
<?php foreach($rows as $row): ?><tr><td><?=e($row['created_at'])?></td><td><?=e(ucfirst($row['entity']))?></td><td><?=e($row['record_id'])?></td><td><?=e(['create'=>'Creación','update'=>'Edición','delete'=>'Eliminación','restore'=>'Recuperación'][$row['operation']]??$row['operation'])?></td><td><?=e($row['restored_at']?'Recuperado':(['pending'=>'Pendiente','done'=>'Completado','failed'=>'Fallido'][$row['status']]??$row['status']))?></td><?php if($trash): ?><td><form method="post" class="record-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="event" value="<?=e($row['id'])?>"><button class="btn btn-sm btn-primary" type="submit">Recuperar</button></form></td><?php endif; ?></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="<?=$trash?6:5?>" class="empty">No hay eventos disponibles.</td></tr><?php endif; ?></tbody></table></div></section><?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
