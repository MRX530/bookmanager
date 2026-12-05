<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$root='../../'; $section='editoriales'; $pageTitle='Detalle de editorial';
$m=new Editorial(connection()); $id=idFromRequest(4); $row=$m->getById($id);
if(!$row){http_response_code(404);exit('Registro no encontrado.');}
$count=$m->titleCount($id); require __DIR__.'/../../includes/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Detalle del registro</div><h1><?=e($row['nombre_pub'])?></h1></div><a class="btn btn-outline-secondary" href="index.php">Volver al listado</a></div>
<div class="panel"><dl class="row"><?php foreach(['id_pub'=>'Código','nombre_pub'=>'Editorial','ciudad'=>'Ciudad','estado'=>'Estado'] as $key=>$label): ?><dt class="col-sm-4"><?=e($label)?></dt><dd class="col-sm-8"><?=e($row[$key])?></dd><?php endforeach; ?><dt class="col-sm-4">Títulos asociados</dt><dd class="col-sm-8"><?=e($count)?></dd></dl>
<a class="btn btn-primary" href="../titulos/index.php?publisher=<?=e(rawurlencode($id))?>">Ver títulos asociados</a>
<?php if(auth()->active()): ?><a class="btn btn-outline-secondary" href="editar.php?id=<?=e(rawurlencode($id))?>">Editar registro</a><?php endif; ?>
</div><?php require __DIR__.'/../../includes/footer.php'; ?>
