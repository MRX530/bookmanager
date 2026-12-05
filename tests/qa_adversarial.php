<?php
declare(strict_types=1);
require __DIR__.'/../models/Auth.php';
require __DIR__.'/../models/Importador.php';
require __DIR__.'/../models/Tienda.php';
require __DIR__.'/../models/Editorial.php';
require __DIR__.'/../models/Titulo.php';
require __DIR__.'/../models/Activity.php';
require __DIR__.'/../config/database.php';
if(getenv('BOOKMANAGER_TEST')!=='1')throw new RuntimeException('Solo CI aislado');
session_start();
$results=[];
function checkQA(string $id,bool $ok,string $detail):void{
    global $results;$results[]=['id'=>$id,'pass'=>$ok,'detail'=>$detail];
}
$a=new Auth(password_hash('old-test-credential',PASSWORD_DEFAULT));
$a->login('old-test-credential');
$b=new Auth(password_hash('new-test-credential',PASSWORD_DEFAULT));
checkQA('QA-01',!$b->active(),'Cambiar contraseña debe invalidar sesión previa.');
$a->logout();
$stream=fopen('php://temp','w+');
fwrite($stream,"id_pub,nombre_pub,ciudad,estado\nQA90,Editorial,Boston,\"MA");
rewind($stream);
try{$rows=Importador::parse('editoriales',$stream);checkQA('QA-04',false,'CSV con comilla sin cerrar aceptado: '.count($rows).' fila.');}
catch(InvalidArgumentException $ex){checkQA('QA-04',true,'CSV malformado rechazado.');}
finally{fclose($stream);}
$valid=fopen('php://temp','w+');
fwrite($valid,"\xEF\xBB\xBFid_pub,nombre_pub,ciudad,estado\r\nQA91,\"Editorial \"\"Cita\"\", nueva\",Boston,MA\r\n");
rewind($valid);
try{$rows=Importador::parse('editoriales',$valid);checkQA('QA-04B',count($rows)===1&&$rows[0]['nombre_pub']==='Editorial "Cita", nueva','CSV válido con BOM y comillas escapadas.');}
catch(Throwable $ex){checkQA('QA-04B',false,$ex->getMessage());}
finally{fclose($valid);}
$invalid=fopen('php://temp','w+');
fwrite($invalid,"id_pub,nombre_pub,ciudad,estado\nQA92,\"Editorial\" basura,Boston,MA");
rewind($invalid);
try{Importador::parse('editoriales',$invalid);checkQA('QA-04C',false,'Texto después de cierre aceptado.');}
catch(InvalidArgumentException $ex){checkQA('QA-04C',true,'Texto después de comillas rechazado.');}
finally{fclose($invalid);}
$db=(new Database())->connect();$m=new Tienda($db);$id='QUTF';
if($m->getById($id))throw new RuntimeException('ID ocupado');
try{
    $db->exec("SET SESSION sql_mode=''");
    try {
      $m->create(['id_tienda'=>$id,'nombre_tienda'=>'Prueba 📚']);
      $stored=$m->getById($id)['nombre_tienda']??null;
      checkQA('QA-05',$stored==='Prueba 📚','Modo no estricto latin1: el dato recuperado '.json_encode($stored,JSON_UNESCAPED_UNICODE).' debe conservar el original o rechazarse.');
    } catch(InvalidArgumentException|PDOException $ex) {checkQA('QA-05',true,'Caracter no representable rechazado.');}
}finally{if($m->getById($id))$m->delete($id);}
$audit=new Activity($db);
$id='QH01';
try{
    $audit->run('tiendas','create',$id,null,fn()=>$m->create(['id_tienda'=>$id,'nombre_tienda'=>'Primera identidad']));
    $audit->run('tiendas','delete',$id,$m->getById($id),fn()=>$m->delete($id));
    $old=(string)$audit->recent(true)[0]['id'];
    $audit->run('tiendas','create',$id,null,fn()=>$m->create(['id_tienda'=>$id,'nombre_tienda'=>'Segunda identidad']));
    $audit->run('tiendas','delete',$id,$m->getById($id),fn()=>$m->delete($id));
    try{$audit->restore($old);checkQA('QA-06',false,'Se permite recuperar una versión anterior de un código reutilizado sin advertir que hay otra eliminación posterior.');}
    catch(InvalidArgumentException $ex){checkQA('QA-06',true,'Recuperación antigua bloqueada.');}
    $latest=array_values(array_filter($audit->recent(true),fn($r)=>$r['record_id']===$id&&$r['entity']==='tiendas'));
    checkQA('QA-06B',count($latest)===1&&(string)$latest[0]['id']!==$old,'La papelera muestra únicamente la eliminación más reciente.');
    if(count($latest)===1){$audit->restore((string)$latest[0]['id']);checkQA('QA-06C',$m->getById($id)['nombre_tienda']==='Segunda identidad','La versión actual puede recuperarse.');}
}finally{if($m->getById($id))$m->delete($id);}
$second=(new Database())->connect();
$key='bm:'.substr(hash('sha256',(string)$db->query('SELECT DATABASE()')->fetchColumn()),0,60);
$locked=$audit->synchronized(function()use($second,$key){
    $s=$second->prepare('SELECT GET_LOCK(?,0)');$s->execute([$key]);return (int)$s->fetchColumn()===0;
});
checkQA('QA-02B',$locked,'Una segunda conexión no adquiere el bloqueo durante una escritura.');
foreach($results as $r)echo ($r['pass']?'PASS ':'BUG ').$r['id'].': '.$r['detail']."\n";
file_put_contents(__DIR__.'/../test-artifacts/qa-php.json',json_encode($results,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
