<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$section='titulos'; $model=new Titulo(connection()); $action='eliminar'; $idKey='id_titulo'; $nameKey='titulo'; $singular='título';
require __DIR__.'/../../includes/record.php';
