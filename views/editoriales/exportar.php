<?php
require_once __DIR__.'/../../includes/bootstrap.php';
require_once __DIR__.'/../../includes/catalog.php';
$m=new Editorial(connection()); $f=storeFilters();
exportCatalog('editoriales.csv',['id_pub'=>'Código','nombre_pub'=>'Editorial','ciudad'=>'Ciudad','estado'=>'Estado'],fn($page)=>$m->getPage($f['q'],$f['city'],$page,50,$f['sort'],$f['dir']));
