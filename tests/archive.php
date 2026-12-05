<?php
declare(strict_types=1);
require __DIR__.'/../config/database.php';
require __DIR__.'/../models/ArchivoLibreria.php';
require __DIR__.'/../models/Tienda.php';
require __DIR__.'/../models/Titulo.php';
if(getenv('BOOKMANAGER_TEST')!=='1')throw new RuntimeException('Solo CI');
$db=(new Database())->connect();$m=new ArchivoLibreria($db);
function verifyArchive(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK $label\n";}
verifyArchive($m->available(['autores','ventas','detalle_venta']),'Tablas complementarias presentes');
verifyArchive(count($m->authors('Autor'))===1,'Buscar autor');
verifyArchive(count($m->authors('%'))===0,'Comodines literales');
verifyArchive(!array_key_exists('telefono',$m->author('QA-01')),'No seleccionar datos personales innecesarios');
verifyArchive($m->biography('QA-01')==='Biografia de prueba','Biografia');
verifyArchive(count($m->authorBooks('QA-01'))===1,'Relaciones autor-titulo');
$orders=$m->orders('7066','ORD-QA');
verifyArchive(count($orders)===1&&(int)$orders[0]['unidades']===4,'Agrupar orden duplicada sin duplicar unidades');
verifyArchive(count($m->orderLines('7066','ORD-QA'))===1,'Detalle de orden');
verifyArchive((float)$m->discounts()[0]['descuento']===10.5,'Descuentos');
verifyArchive(count($m->royalties())===1,'Derechos');
foreach([[(new Tienda($db)),'7066'],[(new Titulo($db)),'BU1032']] as [$model,$id]){
    try{$model->delete($id);throw new RuntimeException('Se permitió borrado con relaciones');}catch(InvalidArgumentException $ex){verifyArchive(true,'Protección de referencia '.$id);}
}
