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
    $m->create(['id_tienda'=>$id,'nombre_tienda'=>'Primera identidad']);
    $audit->run('tiendas','delete',$id,$m->getById($id),fn()=>$m->delete($id));
    $old=(string)$audit->recent(true)[0]['id'];
    $m->create(['id_tienda'=>$id,'nombre_tienda'=>'Segunda identidad']);
    $audit->run('tiendas','delete',$id,$m->getById($id),fn()=>$m->delete($id));
    try{$audit->restore($old);checkQA('QA-06',false,'Se permite recuperar una versión anterior de un código reutilizado sin advertir que hay otra eliminación posterior.');}
    catch(InvalidArgumentException $ex){checkQA('QA-06',true,'Recuperación antigua bloqueada.');}
}finally{if($m->getById($id))$m->delete($id);}
foreach($results as $r)echo ($r['pass']?'PASS ':'BUG ').$r['id'].': '.$r['detail']."\n";
file_put_contents(__DIR__.'/../test-artifacts/qa-php.json',json_encode($results,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
