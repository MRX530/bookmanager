<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
requireAdmin('');header('Cache-Control: no-store');
$root='';$section='archivo';$model=new Autor(connection());$action=$_GET['action']??'crear';
if(!is_string($action)||!in_array($action,['crear','editar','eliminar'],true)){http_response_code(400);exit('Operación inválida.');}
if(!$model->available()){http_response_code(409);exit('La tabla autores no está instalada.');}
$activity=new Activity(connection());if(!$activity->available()){http_response_code(409);exit('Importa database/bm-extension.sql antes de modificar autores.');}$id=$action==='crear'?null:idFromRequest(11);try { [$data,$version]=$id===null?[[],'']:$activity->capture($model,'autores',$id); }
catch(RecordConflict $ex){http_response_code(409);exit(e($ex->getMessage()));}
if($data===null){http_response_code(isPost()?409:404);exit('Autor no encontrado.');}
$error=null;$conflict=false;$pageTitle=ucfirst($action).' autor';
if(isPost()){
    verifyCsrf();

    if($action!=='eliminar')$data=array_replace($data,$_POST);
    try{
        if($action==='crear')$activity->run('autores','create',is_string($_POST['id_autor']??null)?substr($_POST['id_autor'],0,11):'?',null,fn()=>$model->create($_POST));
        elseif($action==='editar')$activity->guarded($model,'autores','update',$id,$_POST['version']??null,fn($canonical)=>$model->update($canonical,$_POST));
        else $activity->guarded($model,'autores','delete',$id,$_POST['version']??null,fn($canonical)=>$model->delete($canonical));
        $_SESSION['flash']='Registro '.(['crear'=>'creado','editar'=>'actualizado','eliminar'=>'eliminado'][$action]).' correctamente.';
        header('Location: archivo.php?tab=autores',true,303);exit;
    }catch(RecordConflict $ex){$conflict=true;$error=$ex->getMessage();http_response_code(409);}
     catch(InvalidArgumentException $ex){$error=$ex->getMessage();http_response_code(422);}
     catch(PDOException $ex){$error=friendlyError($ex);http_response_code(409);}
}
require __DIR__.'/includes/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Autores · Acceso administrativo</div><h1><?=e($pageTitle)?></h1><p class="sub">Los datos de contacto no se muestran en el catálogo público.</p></div><a class="btn btn-outline-secondary" href="archivo.php?tab=autores">Volver al listado</a></div>
<div class="panel" style="max-width:950px">
<?php if($error): ?><div class="alert alert-danger" role="alert"><?=e($error)?></div><?php endif; ?>
<?php if($conflict): ?><a class="btn btn-primary" href="<?=e('autor.php?action='.$action.'&id='.rawurlencode($id??''))?>">Recargar registro</a><?php else: ?>
<form method="post" class="record-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php if($id!==null): ?><input type="hidden" name="version" value="<?=e($version)?>"><?php endif; ?>
<?php if($action==='eliminar'): ?><p>¿Eliminar a <strong><?=e($data['nombre'].' '.$data['apellido'])?></strong>? Si existen relaciones, se bloqueará la operación.</p><button class="btn btn-danger" type="submit">Confirmar eliminación</button>
<?php else: ?><div class="row g-3"><div class="col-12"><h2 class="form-section">Identificación</h2></div>
<?php if($action==='crear')field('id_autor','Código interno',$data,'text',true,11);else { ?><div class="col-md-6"><label class="form-label" for="author-code">Código</label><input id="author-code" class="form-control" value="<?=e($id)?>" disabled></div><?php }
field('nombre','Nombre',$data,'text',true,15);field('apellido','Apellido',$data,'text',true,15); ?>
<div class="col-12"><h2 class="form-section">Contacto y ubicación</h2></div>
<?php field('telefono','Teléfono',$data,'text',false,12);field('direccion','Dirección',$data,'text',false,20);field('ciudad','Ciudad',$data,'text',false,15);field('estado','Estado (2 letras)',$data,'text',false,2);field('pais','País (3 letras)',$data,'text',false,3);field('cod_postal','Código postal',$data,'number',false,0,'min="0" max="99999" step="1"'); ?></div><div class="mt-4"><button class="btn btn-primary" type="submit">Guardar autor</button></div><?php endif; ?>
<a class="btn btn-outline-secondary mt-2" href="archivo.php?tab=autores">Cancelar</a></form><?php endif; ?></div>
<?php require __DIR__.'/includes/footer.php'; ?>
