<?php
declare(strict_types=1);
require __DIR__.'/../config/database.php';
require __DIR__.'/../models/Tienda.php';
require __DIR__.'/../models/Titulo.php';
require __DIR__.'/../models/Editorial.php';
require __DIR__.'/../models/Activity.php';
require __DIR__.'/../models/Importador.php';
if(getenv('BOOKMANAGER_TEST')!=='1')throw new RuntimeException('Solo CI');
function imp(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK $label\n";}
function csvRows(array $rows){$s=fopen('php://temp','w+');foreach($rows as $r)fputcsv($s,$r,',','"','');rewind($s);return $s;}
$header=Importador::COLUMNS['tiendas'];
$row=['IQ01','Tienda importada','','Boston','MA','USA','12345',''];
$stream=csvRows([$header,$row]);$rows=Importador::parse('tiendas',$stream);fclose($stream);
imp(count($rows)===1,'CSV parseado');
$stream=csvRows([$header,$row,$row]);try{Importador::parse('tiendas',$stream);throw new RuntimeException('Duplicado permitido');}catch(InvalidArgumentException $ex){imp(true,'Duplicados dentro de CSV rechazados');}finally{fclose($stream);}
$db=(new Database())->connect();$m=new Tienda($db);
if($m->getById('IQ01'))throw new RuntimeException('ID ocupado');
try{
 $result=Importador::execute($db,'tiendas',$rows);imp($result[0]['ok'],'Importación real');
 $result=Importador::execute($db,'tiendas',$rows);imp(!$result[0]['ok'],'No sobreescribe registros');
 imp($m->getById('IQ01')['nombre_tienda']==='Tienda importada','Persistencia');
}finally{if($m->getById('IQ01'))$m->delete('IQ01');}
