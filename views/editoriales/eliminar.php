<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$section='editoriales'; $model=new Editorial(connection()); $action='eliminar'; $idKey='id_pub'; $nameKey='nombre_pub'; $singular='editorial';
require __DIR__.'/../../includes/record.php';
