<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$root='../../'; $section='tiendas'; $pageTitle='Detalle de tienda';
$model=new Tienda(connection()); $id=idFromRequest(4); $data=$model->getById($id);
if(!$data){http_response_code(404);exit('Registro no encontrado.');}
$labels=['id_tienda'=>'Código','nombre_tienda'=>'Nombre','direcc_tienda'=>'Dirección','ciudad'=>'Ciudad','estado'=>'Estado','pais'=>'País','cod_postal'=>'Código postal','terminos'=>'Términos de pago'];
require __DIR__.'/../../includes/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Detalle del registro</div><h1><?=e($data['nombre_tienda'])?></h1></div><a href="index.php" class="btn btn-outline-secondary">Volver al listado</a></div>
<div class="panel"><dl class="row mb-0"><?php foreach($labels as $key=>$label): ?><dt class="col-sm-4"><?=e($label)?></dt><dd class="col-sm-8 text-break"><?=e(($data[$key]??'')===''?'—':$data[$key])?></dd><?php endforeach; ?></dl>
<?php if(auth()->active()): ?><a class="btn btn-primary" href="editar.php?id=<?=e(rawurlencode($id))?>">Editar registro</a><?php endif; ?></div>
<?php require __DIR__.'/../../includes/footer.php'; ?>
