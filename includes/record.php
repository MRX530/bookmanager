<?php
$root='../../'; requireAdmin($root); header('Cache-Control: no-store'); $data=[]; $error=null; $id=null; $version=''; $conflict=false; $activity=new Activity(connection());
if(!$activity->available()){http_response_code(409);exit('Importa database/bm-extension.sql en la base existente antes de modificar registros.');}
$pageTitle=ucfirst($action).' '.$singular;
if ($action !== 'crear') {
    $id=idFromRequest($section==='titulos'?6:4); try { [$data,$version]=$activity->capture($model,$section,$id); }
    catch(RecordConflict $ex){http_response_code(409);exit(e($ex->getMessage()));}
    if (!$data) { http_response_code(isPost()?409:404); exit('Registro no encontrado.'); }
}
if($action==='crear'&&!isPost()&&isset($_GET['copy'])){
    $copy=filterText('copy',$section==='titulos'?6:4);
    if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/D',$copy)){http_response_code(400);exit('Código de copia inválido.');}
    $source=$model->getById($copy);
    if(!$source){http_response_code(404);exit('Registro para duplicar no encontrado.');}
    $data=$source;unset($data[$idKey]);
    $pageTitle='Duplicar '.$singular;
}
if (isPost()) {
    verifyCsrf();

    if ($action !== 'eliminar') $data=array_replace($data,$_POST);
    try {
        if ($action==='crear') { $activity->run($section,'create',is_string($_POST[$idKey]??null)?substr($_POST[$idKey],0,11):'?',null,fn()=>$model->create($_POST)); go('Registro creado correctamente.'); }
        if ($action==='editar') { $activity->guarded($model,$section,'update',$id,$_POST['version']??null,fn($canonical)=>$model->update($canonical,$_POST)); go('Registro actualizado correctamente.'); }
        if ($action==='eliminar') { $activity->guarded($model,$section,'delete',$id,$_POST['version']??null,fn($canonical)=>$model->delete($canonical)); go('Registro eliminado correctamente.'); }
    } catch (RecordConflict $ex) { $conflict=true; $error=$ex->getMessage(); http_response_code(409); }
      catch (InvalidArgumentException $ex) { $error=$ex->getMessage(); http_response_code(422); }
      catch (PDOException $ex) { $error=friendlyError($ex); http_response_code(409); }
}
if ($section==='titulos' && $action!=='eliminar') $editoriales=$model->getEditoriales();
require __DIR__.'/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Administración / <?=e($section)?></div><h1><?=e($pageTitle)?></h1><p class="sub"><?= $action==='eliminar'?'Revisa el registro antes de confirmar.':'Completa los campos marcados con *.' ?></p></div><a class="btn btn-outline-secondary" href="index.php">Volver al listado</a></div>
<div class="panel" style="max-width:950px">
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?=e($error)?></div><?php endif; ?>
<?php if($conflict): ?><a class="btn btn-primary" href="<?=e($action.'.php?id='.rawurlencode($id??''))?>">Recargar registro</a><?php else: ?>
<form method="post" class="record-form" id="record-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php if($action!=='crear'): ?><input type="hidden" name="version" value="<?=e($version)?>"><?php endif; ?>
<?php if ($action==='eliminar'): ?><div class="alert alert-warning">¿Deseas eliminar <strong id="record-name"><?=e($data[$nameKey])?></strong> (<?=e($id)?>)? Si está instalado el historial, podrás intentar recuperar el registro desde la papelera.</div><button class="btn btn-danger" type="submit">Confirmar eliminación</button>
<?php else: ?><div class="row g-3"><div class="col-12"><h2 class="form-section">Identificación del registro</h2></div>
<?php if ($action==='crear'): field($idKey,'Código',$data,'text',true,$section==='titulos'?6:4); else: ?><div class="col-md-6"><label class="form-label">Código</label><input class="form-control" value="<?=e($id)?>" disabled></div><?php endif; ?>
<?php if ($section==='editoriales'): field('nombre_pub','Nombre de la editorial',$data,'text',true,30); field('ciudad','Ciudad',$data,'text',false,15); field('estado','Estado (2 letras)',$data,'text',false,2);
elseif ($section==='tiendas'): field('nombre_tienda','Nombre de la tienda',$data,'text',true,40); ?><div class="col-12"><h2 class="form-section">Ubicación y contacto</h2></div><?php field('direcc_tienda','Dirección',$data,'text',false,40); field('ciudad','Ciudad',$data,'text',false,15); field('estado','Estado (2 caracteres)',$data,'text',false,2); field('pais','País (código de 3 caracteres)',$data,'text',false,3); field('cod_postal','Código postal',$data,'text',false,5); field('terminos','Términos de pago',$data,'text',false,6);
else: field('titulo','Título del libro',$data,'text',true,60); field('tipo','Categoría o tipo',$data,'text',true,15); ?>
<div class="col-md-6"><label class="form-label" for="id_pub">Editorial *</label><select class="form-select" id="id_pub" name="id_pub" required><option value="">Selecciona una editorial</option><?php foreach($editoriales as $pub): ?><option value="<?=e($pub['id_pub'])?>" <?=($data['id_pub']??null)===$pub['id_pub']?'selected':''?>><?=e($pub['nombre_pub'])?></option><?php endforeach; ?></select><?php if(!$editoriales): ?><small class="text-danger">No existen editoriales en la base de datos.</small><?php endif; ?></div>
<div class="col-12"><h2 class="form-section">Información comercial</h2></div><?php field('precio','Precio',$data,'number',false,0,'min="0" max="99999999.99" step="0.01"'); field('avance','Anticipo',$data,'number',false,0,'min="0" max="99999999.99" step="0.01"'); field('total_ventas','Total de ventas',$data,'number',false,0,'min="0" max="2147483647" step="1"'); $dateData=$data; $dateData['fecha_pub']=is_string($data['fecha_pub']??null)?str_replace(' ','T',$data['fecha_pub']):''; field('fecha_pub','Fecha y hora de publicación',$dateData,'datetime-local',true,0,'step="1"'); ?><div class="col-md-6"><label class="form-label" for="contrato">Contrato *</label><select class="form-select" name="contrato" id="contrato" required><option value="0" <?=($data['contrato']??'0')==='0'?'selected':''?>>Sin contrato</option><option value="1" <?=($data['contrato']??'0')==='1'?'selected':''?>>Con contrato</option></select></div><div class="col-12"><label class="form-label" for="notas">Notas</label><textarea class="form-control" id="notas" name="notas" rows="3" maxlength="255"><?=e(is_scalar($data['notas']??null)?$data['notas']:'')?></textarea></div><?php endif; ?></div><div class="mt-4"><button type="submit" class="btn btn-primary">Guardar <?=e($singular)?></button>
<?php endif; ?><a class="btn btn-outline-secondary ms-2" href="index.php">Cancelar</a><?= $action==='eliminar'?'':'</div>' ?></form><?php endif; ?></div>
<?php require __DIR__.'/footer.php'; ?>
