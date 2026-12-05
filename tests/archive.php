<?php
declare(strict_types=1);
require __DIR__.'/../config/database.php';
require __DIR__.'/../models/ArchivoLibreria.php';
require __DIR__.'/../models/Tienda.php';
require __DIR__.'/../models/Titulo.php';
require __DIR__.'/../models/Autor.php';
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
$author=new Autor($db);$code='QA-NEW';
if($author->getById($code))throw new RuntimeException('Autor de prueba ocupado');
try {
 $data=['id_autor'=>$code,'nombre'=>'Nuevo','apellido'=>'Autor','cod_postal'=>'12345'];
 $author->create($data);
 verifyArchive($author->getById($code)['nombre']==='Nuevo','Crear autor');
 $author->update($code,array_replace($data,['nombre'=>'Actualizado']));
 verifyArchive($author->getById($code)['nombre']==='Actualizado','Editar autor');
 $author->delete($code);verifyArchive($author->getById($code)===null,'Eliminar autor');
 try{$author->delete('QA-01');throw new RuntimeException('Borrado relacionado permitido');}catch(InvalidArgumentException $ex){verifyArchive(true,'Proteger autor relacionado');}
}finally{if($author->getById($code))$author->delete($code);}
foreach([[(new Tienda($db)),'7066'],[(new Titulo($db)),'BU1032']] as [$model,$id]){
    try{$model->delete($id);throw new RuntimeException('Se permitió borrado con relaciones');}catch(InvalidArgumentException $ex){verifyArchive(true,'Protección de referencia '.$id);}
}
