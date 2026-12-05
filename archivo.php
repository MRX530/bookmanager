<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
require_once __DIR__.'/models/ArchivoLibreria.php';
requireAdmin('');
header('Cache-Control: no-store');
$root='';$section='archivo';$pageTitle='Archivo de librería';
$m=new ArchivoLibreria(connection());
$tab=$_GET['tab']??'autores';
if(!is_string($tab)||!in_array($tab,['autores','ventas','descuentos','derechos'],true)){http_response_code(400);exit('Módulo inválido.');}
$q=filterText('q');$store=filterText('store',4);
$required=['autores'=>['autores'],'ventas'=>['ventas','detalle_venta'],'descuentos'=>['descuento'],'derechos'=>['derechos']];
$available=$m->available($required[$tab]);$rows=[];$detail=null;$books=[];$bio='';$lines=[];$order='';
if($available){
    if($tab==='autores'){
        $rows=$m->authors($q);
        $id=filterText('author',11);
        if($id!==''){$detail=$m->author($id);if(!$detail){http_response_code(404);exit('Autor no encontrado.');}$books=$m->authorBooks($id);$bio=$m->biography($id);}
    }elseif($tab==='ventas'){
        $rows=$m->orders($store,$q);$order=filterText('order',18);
        if($store!==''&&$order!=='')$lines=$m->orderLines($store,$order);
    }elseif($tab==='descuentos')$rows=$m->discounts();
    else $rows=$m->royalties();
}
require __DIR__.'/includes/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Administración</div><h1>Archivo de librería</h1><p class="sub">Datos históricos de la base original. Consulta administrativa, Las órdenes y tramos históricos son de consulta; los autores pueden administrarse.</p></div><?php if($tab==='autores'&&$available): ?><a class="btn btn-primary" href="autor.php?action=crear">+ Nuevo autor</a><?php endif; ?></div>
<nav class="nav nav-tabs mb-3" aria-label="Módulos del archivo"><?php foreach(['autores'=>'Autores','ventas'=>'Ventas','descuentos'=>'Descuentos','derechos'=>'Derechos de autor'] as $key=>$label): ?><a class="nav-link <?=$tab===$key?'active':''?>" <?=$tab===$key?'aria-current="page"':''?> href="archivo.php?tab=<?=e($key)?>"><?=e($label)?></a><?php endforeach; ?></nav>
<?php if(!$available): ?><section class="panel"><h2 class="h5">Módulo no instalado</h2><p>Faltan tablas complementarias del SQL original. El catálogo principal sigue disponible. No vuelvas a importar las tablas existentes.</p></section>
<?php else: ?>
<?php if(in_array($tab,['autores','ventas'],true)): ?><form method="get" class="panel mb-3"><input type="hidden" name="tab" value="<?=e($tab)?>"><div class="d-flex flex-wrap align-items-end gap-2"><div><label class="form-label" for="archive-q"><?=$tab==='autores'?'Nombre o apellido':'Número de orden'?></label><input class="form-control" id="archive-q" name="q" maxlength="60" value="<?=e($q)?>"></div><?php if($tab==='ventas'): ?><div><label class="form-label" for="store">Código de tienda</label><input class="form-control" id="store" name="store" maxlength="4" value="<?=e($store)?>"></div><?php endif; ?><button class="btn btn-primary">Buscar</button><a class="btn btn-outline-secondary" href="archivo.php?tab=<?=e($tab)?>">Limpiar</a></div></form><?php endif; ?>
<?php if($detail): ?><section class="panel mb-3"><h2 class="h5"><?=e(trim($detail['nombre'].' '.$detail['apellido']))?></h2><p class="sub"><?=e($detail['ciudad'])?> · <?=e($detail['pais'])?></p><?php if($bio!==''): ?><p class="mt-3"><?=e($bio)?></p><?php endif; ?><h3 class="h6 mt-3">Títulos relacionados</h3><ul><?php foreach($books as $b): ?><li><?php if($b['titulo']!==null): ?><a href="views/titulos/detalle.php?id=<?=e(rawurlencode($b['id_titulo']))?>"><?=e($b['titulo'])?></a><?php else: ?>Título no disponible<?php endif; ?> · Participación <?=e($b['derechos'])?>%</li><?php endforeach; ?><?php if(!$books): ?><li>No hay relaciones registradas.</li><?php endif; ?></ul></section><?php endif; ?>
<?php if($tab==='ventas'&&$order!==''): ?><section class="panel mb-3"><h2 class="h5">Orden <?=e($order)?></h2><div class="table-responsive"><table class="table"><thead><tr><th>Título</th><th>Cantidad</th><th>Descuento registrado</th></tr></thead><tbody><?php foreach($lines as $line): ?><tr><td><?=e($line['titulo']??$line['id_titulo'])?></td><td><?=e($line['cantidad'])?></td><td><?=e($line['descuento'])?>%</td></tr><?php endforeach; ?><?php if(!$lines): ?><tr><td colspan="3">Sin detalles registrados.</td></tr><?php endif; ?></tbody></table></div></section><?php endif; ?>
<section class="panel"><h2 class="h5"><?=e(count($rows))?> registros</h2><div class="table-responsive catalog-table"><table class="table table-hover mb-0"><thead><tr>
<?php $columns=['autores'=>['Nombre','Apellido','Ciudad','País','Acciones'],'ventas'=>['Orden','Tienda','Fecha','Líneas','Unidades','Acciones'],'descuentos'=>['Tienda','Tipo','Mínimo','Máximo','Descuento'],'derechos'=>['Título','Desde','Hasta','Derechos']][$tab];foreach($columns as $label): ?><th scope="col"><?=e($label)?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach($rows as $row): ?><tr><?php if($tab==='autores'): ?><td><?=e(trim($row['nombre']))?></td><td><?=e($row['apellido'])?></td><td><?=e($row['ciudad'])?></td><td><?=e($row['pais'])?></td><td><a class="btn btn-sm btn-outline-secondary" href="archivo.php?<?=e(http_build_query(['tab'=>$tab,'author'=>$row['id_autor'],'q'=>$q]))?>">Ver títulos</a> <a class="btn btn-sm btn-outline-primary" href="autor.php?action=editar&amp;id=<?=e(rawurlencode($row['id_autor']))?>">Editar</a> <a class="btn btn-sm btn-outline-danger" href="autor.php?action=eliminar&amp;id=<?=e(rawurlencode($row['id_autor']))?>">Eliminar</a></td>
<?php elseif($tab==='ventas'): ?><td><?=e($row['num_orden'])?></td><td><?=e($row['nombre_tienda']??$row['id_tienda'])?></td><td><?=e($row['fecha'])?></td><td><?=e($row['lineas'])?></td><td><?=e($row['unidades'])?></td><td><a class="btn btn-sm btn-outline-secondary" href="archivo.php?<?=e(http_build_query(['tab'=>$tab,'store'=>$row['id_tienda'],'order'=>$row['num_orden']]))?>">Ver orden</a></td>
<?php elseif($tab==='descuentos'): ?><td><?=e($row['nombre_tienda']??($row['id_tienda']?:'General'))?></td><td><?=e($row['tipo_descuento'])?></td><td><?=e($row['cant_min'])?></td><td><?=e($row['cant_max']?:'Sin límite / no definido')?></td><td><?=e($row['descuento'])?>%</td>
<?php else: ?><td><?=e($row['titulo']??$row['id_titulo'])?></td><td><?=e($row['rango_bajo'])?></td><td><?=e($row['rango_alto'])?></td><td><?=e($row['derechos'])?>%</td><?php endif; ?></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="<?=count($columns)?>" class="empty">No hay coincidencias.</td></tr><?php endif; ?></tbody></table></div></section>
<?php endif;require __DIR__.'/includes/footer.php'; ?>
