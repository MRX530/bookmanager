<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$root='../../'; $section='titulos'; $pageTitle='Detalle de título';
$model=new Titulo(connection()); $id=idFromRequest(6); $data=$model->getById($id);
if(!$data){http_response_code(404);exit('Registro no encontrado.');}
$pubs=array_column($model->getEditoriales(),'nombre_pub','id_pub'); $data['editorial']=$pubs[$data['id_pub']]??'—'; $data['precio']=formatPrice($data['precio']); $data['avance']=formatPrice($data['avance']); $data['contrato']=$data['contrato']==='1'?'Con contrato':'Sin contrato'; $labels=['id_titulo'=>'Código','titulo'=>'Título','tipo'=>'Categoría','editorial'=>'Editorial','precio'=>'Precio','avance'=>'Anticipo','total_ventas'=>'Ventas','fecha_pub'=>'Fecha de publicación','contrato'=>'Contrato','notas'=>'Notas'];
require __DIR__.'/../../includes/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Detalle del registro</div><h1><?=e($data['titulo'])?></h1></div><a href="index.php" class="btn btn-outline-secondary">Volver al listado</a></div>
<div class="panel"><dl class="row mb-0"><?php foreach($labels as $key=>$label): ?><dt class="col-sm-4"><?=e($label)?></dt><dd class="col-sm-8 text-break"><?=e(($data[$key]??'')===''?'—':$data[$key])?></dd><?php endforeach; ?></dl>
<?php if(auth()->active()): ?><a class="btn btn-primary" href="editar.php?id=<?=e(rawurlencode($id))?>">Editar registro</a><?php endif; ?></div>
<?php require __DIR__.'/../../includes/footer.php'; ?>
