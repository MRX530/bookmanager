<?php
declare(strict_types=1);
require __DIR__.'/../config/database.php';
require __DIR__.'/../models/Tienda.php';
require __DIR__.'/../models/Titulo.php';
require __DIR__.'/../models/Editorial.php';
if (getenv('BOOKMANAGER_TEST')!=='1') exit("Usa BOOKMANAGER_TEST=1 únicamente con una base de pruebas.\n");
$db=(new Database())->connect();$t=new Tienda($db);$b=new Titulo($db);$id='Q'.strtoupper(bin2hex(random_bytes(2))); $id=substr($id,0,4); $storeCreated=false; $bookCreated=false;
function expect(bool $ok,string $label):void {if(!$ok)throw new RuntimeException($label);echo "OK $label\n";}
if ($t->getById($id) || $b->getById($id)) throw new RuntimeException('ID de prueba ocupado; ejecutar de nuevo.');
try {
 $e=new Editorial($db);$eid='E'.substr($id,1);
 if($e->getById($eid))throw new RuntimeException('Editorial de prueba ocupada');
 $e->create(['id_pub'=>$eid,'nombre_pub'=>'Editorial de prueba','ciudad'=>'Boston','estado'=>'MA']);
 try {
    expect($e->getById($eid)['nombre_pub']==='Editorial de prueba','Crear editorial');
    $e->update($eid,['nombre_pub'=>'Editorial actualizada','ciudad'=>'Boston','estado'=>'MA']);
    expect($e->getById($eid)['nombre_pub']==='Editorial actualizada','Editar editorial');
    expect($e->getPage($eid,'Boston')['total']===1,'Buscar editorial');
 } finally { $e->delete($eid); }
 expect($e->getById($eid)===null,'Eliminar editorial');
 try {$e->delete('0736'); throw new RuntimeException('Borrado de editorial asociada permitido');} catch(InvalidArgumentException $ex){expect(true,'Bloqueo editorial con títulos');}
 expect($b->getPage('%')['total']===0,'Comodín de búsqueda literal');
 $publishers=$b->getEditoriales(); expect(count($publishers)>0,'Editoriales existentes');
 $p=$t->getPage('', '', 999, 2); expect($p['page']===$p['pages'] && count($p['rows'])<=2,'Paginación de tiendas');
 $p=$b->getPage('', $publishers[0]['id_pub'], '',1,2); expect(count($p['rows'])<=2 && $p['total']>=count($p['rows']),'Filtro editorial y paginación');
 $store=['id_tienda'=>$id,'nombre_tienda'=>'Prueba CRUD','ciudad'=>'Santo Domingo'];
 $t->create($store); $storeCreated=true; expect($t->getById($id)['nombre_tienda']==='Prueba CRUD','Crear y consultar tienda');
 expect(in_array($id,array_column($t->getAll(),'id_tienda'),true),'Listar tienda');
 expect(in_array($id,array_column($t->getPage($id,'Santo Domingo')['rows'],'id_tienda'),true),'Búsqueda y filtro de tienda');
 $t->update($id,array_replace($store,['nombre_tienda'=>'Actualizada'])); expect($t->getById($id)['nombre_tienda']==='Actualizada','Editar tienda');
 // Simular una instalación completa con una referencia real; exclusivamente CI.
 $db->exec('CREATE TABLE ventas (id_tienda VARCHAR(4) NOT NULL, num_orden VARCHAR(18) NOT NULL, fecha DATETIME NOT NULL) ENGINE=MyISAM');
 try {
   $stmt=$db->prepare('INSERT INTO ventas VALUES (?, ?, ?)');$stmt->execute([$id,'QA-ORDER','2026-01-10 12:00:00']);
   try {$t->delete($id);throw new RuntimeException('Se permitió eliminar tienda referenciada');}catch(InvalidArgumentException $ex){expect(true,'Bloqueo de tienda con ventas');}
 } finally { $db->exec('DROP TABLE ventas'); }
 $t->delete($id); $storeCreated=false; expect($t->getById($id)===null,'Eliminar tienda');
 $book=['id_titulo'=>$id,'titulo'=>'Prueba libro','tipo'=>'Historia','id_pub'=>$publishers[0]['id_pub'],'precio'=>'12.50','fecha_pub'=>'2026-01-10T12:19:59','contrato'=>'1'];
 $b->create($book); $bookCreated=true;expect($b->getById($id)['titulo']==='Prueba libro','Crear y consultar título');
 expect(in_array($id,array_column($b->getAll(),'id_titulo'),true),'Listar título');
 expect(in_array($id,array_column($b->getPage($id,$publishers[0]['id_pub'],'Historia')['rows'],'id_titulo'),true),'Búsqueda y filtros de título');
 expect($b->getPage($id,'','',1,10,'name','asc',['min_price'=>'10','max_price'=>'13','contract'=>'1'])['total']===1,'Filtro combinado precio y contrato');
 expect($b->getPage($id,'','',1,10,'name','asc',['min_price'=>'13'])['total']===0,'Precio fuera de rango');
 $b->update($id,array_replace($book,['precio'=>'15.75']));expect((float)$b->getById($id)['precio']===15.75,'Editar título');
 $db->exec('CREATE TABLE derechos (id_titulo VARCHAR(6) NOT NULL, rango_bajo INT NOT NULL, rango_alto INT NOT NULL, derechos INT NOT NULL) ENGINE=MyISAM');
 try {
    $stmt=$db->prepare('INSERT INTO derechos VALUES (?,0,100,10)');$stmt->execute([$id]);
    try {$b->delete($id);throw new RuntimeException('Se permitió eliminar título referenciado');}catch(InvalidArgumentException $ex){expect(true,'Bloqueo de título con derechos');}
 } finally { $db->exec('DROP TABLE derechos'); }
 $b->delete($id); $bookCreated=false;expect($b->getById($id)===null,'Eliminar título');
} finally {if($bookCreated)$b->delete($id); if($storeCreated)$t->delete($id);}
