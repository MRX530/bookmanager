<?php
require_once __DIR__.'/../../includes/bootstrap.php';
require_once __DIR__.'/../../includes/catalog.php';
$m=new Titulo(connection()); $f=bookFilters();
exportCatalog('titulos.csv',['id_titulo'=>'Código','titulo'=>'Título','tipo'=>'Categoría','nombre_pub'=>'Editorial','precio'=>'Precio','avance'=>'Anticipo','total_ventas'=>'Ventas','notas'=>'Notas','fecha_pub'=>'Fecha de publicación','contrato'=>'Contrato'],fn($page)=>$m->getPage($f['q'],$f['publisher'],$f['type'],$page,50,$f['sort'],$f['dir'],$f));
