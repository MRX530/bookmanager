<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$section='tiendas'; $model=new Tienda(connection()); $action='eliminar'; $idKey='id_tienda'; $nameKey='nombre_tienda'; $singular='tienda';
require __DIR__.'/../../includes/record.php';
