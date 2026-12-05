<?php
declare(strict_types=1);
require __DIR__.'/../config/database.php';
require __DIR__.'/../models/Tienda.php';
require __DIR__.'/../models/Titulo.php';
require __DIR__.'/../models/Editorial.php';
require __DIR__.'/../models/Activity.php';
if(getenv('BOOKMANAGER_TEST')!=='1')throw new RuntimeException('Solo CI');
$db=(new Database())->connect();$a=new Activity($db);$t=new Tienda($db);
function activityExpect(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK $label\n";}
$id='QA90';$data=['id_tienda'=>$id,'nombre_tienda'=>'Tienda recuperación'];
if($t->getById($id))throw new RuntimeException('ID ocupado');
activityExpect($a->available(),'Historial instalado');
try {
 $a->run('tiendas','create',$id,null,fn()=>$t->create($data));
 $a->run('tiendas','delete',$id,$t->getById($id),fn()=>$t->delete($id));
 activityExpect($t->getById($id)===null,'Eliminación');
 $trash=$a->recent(true);$event=(string)$trash[0]['id'];
 $t->create($data);
 try{$a->restore($event);throw new RuntimeException('Sobrescritura permitida');}catch(InvalidArgumentException $ex){activityExpect(true,'Protección de código ocupado');}
 $t->delete($id);$a->restore($event);
 activityExpect($t->getById($id)['nombre_tienda']==='Tienda recuperación','Recuperación real');
 activityExpect(count(array_filter($a->recent(true),fn($row)=>$row['record_id']===$id&&$row['entity']==='tiendas'))===0,'Registro recuperado sale de papelera');
 try{$a->restore($event);throw new RuntimeException('Evento recuperado dos veces');}catch(InvalidArgumentException $ex){activityExpect(true,'No recuperar dos veces');}
} finally {if($t->getById($id))$t->delete($id);}
