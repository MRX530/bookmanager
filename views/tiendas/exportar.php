<?php
require_once __DIR__.'/../../includes/bootstrap.php';
require_once __DIR__.'/../../includes/catalog.php';
$m=new Tienda(connection()); $f=storeFilters();
exportCatalog('tiendas.csv',['id_tienda'=>'Código','nombre_tienda'=>'Nombre','direcc_tienda'=>'Dirección','ciudad'=>'Ciudad','estado'=>'Estado','pais'=>'País','cod_postal'=>'Código postal','terminos'=>'Términos'],fn($page)=>$m->getPage($f['q'],$f['city'],$page,50,$f['sort'],$f['dir']));
