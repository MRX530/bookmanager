<?php
declare(strict_types=1);
require __DIR__.'/../models/Tienda.php';
require __DIR__.'/../models/Titulo.php';
final class TestStatement extends PDOStatement {
    public function __construct(private TestPDO $owner, private string $sql) {}
    public function execute(?array $params=null): bool { $this->owner->calls[]=[$this->sql,$params]; return true; }
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed { return $this->owner->hasPublisher ? ['id_pub'=>'0736'] : false; }
    public function fetchColumn(int $column=0): mixed { return 0; }
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array { return []; }
}
final class TestPDO extends PDO {
    public array $calls=[];
    public bool $hasPublisher=true;
    public function __construct() {}
    public function prepare(string $query,array $options=[]): PDOStatement|false {return new TestStatement($this,$query);}
}
function check(bool $condition,string $name): void { if (!$condition) throw new RuntimeException('FAIL '.$name); echo 'OK '.$name.PHP_EOL; }
function invalid(callable $f,string $name): void { try {$f();} catch(InvalidArgumentException $e){check(true,$name);return;} check(false,$name); }
$db=new TestPDO(); $t=new Tienda($db); $b=new Titulo($db);
$store=['id_tienda'=>'T123','nombre_tienda'=>"O'Reilly <script>",'ciudad'=>'Santo Domingo'];
$t->create($store); check($db->calls[0][1][1]===$store['nombre_tienda'] && !str_contains($db->calls[0][0],$store['nombre_tienda']),'Tienda: entrada enviada como parámetro');
$t->getAll();$t->getById('T123');$t->update('T123',$store);$t->delete('T123');
check(count($db->calls)===8,'Tienda: CRUD y comprobación de referencias');
invalid(fn()=>$t->create(array_replace($store,['nombre_tienda'=>' '])),'Tienda: nombre obligatorio');
invalid(fn()=>$t->create(array_replace($store,['id_tienda'=>['x']])),'Tienda: rechaza arrays');
invalid(fn()=>$t->create(array_replace($store,['nombre_tienda'=>str_repeat('á',41)])),'Tienda: longitud UTF-8');
$book=['id_titulo'=>'LTEST','titulo'=>'Libro','tipo'=>'Historia','id_pub'=>'0736','precio'=>'12.50','fecha_pub'=>'2026-01-10T12:00:00','contrato'=>'1'];
$b->create($book);$b->getAll();$b->getById('LTEST');$b->update('LTEST',$book);$b->delete('LTEST');$b->getEditoriales();
check(count($db->calls)===19,'Título: CRUD, editoriales y validación de relación');
foreach ([['precio','-2'],['precio','1.234'],['precio','1e4'],['fecha_pub','2026-02-30T12:00:00'],['contrato','2'],['total_ventas','-3'],['avance','-1'],['titulo',''],['id_pub','']] as [$key,$value]) invalid(fn()=>$b->create(array_replace($book,[$key=>$value])), 'Título: rechaza '.$key.'='.var_export($value,true));
$b->create(array_replace($book,['precio'=>'','avance'=>'','total_ventas'=>'','notas'=>'','fecha_pub'=>'2000-01-10T12:19:59','contrato'=>'0']));
$last=end($db->calls)[1]; check($last[4]===null && $last[5]===null && $last[6]===null && $last[7]==='' && $last[8]==='2000-01-10 12:19:59' && $last[9]==='0','Título: nulos y hora original conservados');
invalid(fn()=>$t->create(array_replace($store,['id_tienda'=>'12345'])),'Tienda: ID máximo 4');
invalid(fn()=>$b->create(array_replace($book,['id_titulo'=>'1234567'])),'Título: ID máximo 6');
$db->hasPublisher=false;invalid(fn()=>$b->create($book),'Título: editorial inexistente');
invalid(fn()=>$t->create(array_replace($store,['id_tienda'=>'A B'])),'Tienda: código inválido');
invalid(fn()=>$t->create(array_replace($store,['estado'=>'A'])),'Tienda: estado de dos letras');
invalid(fn()=>$t->create(array_replace($store,['pais'=>'123'])),'Tienda: país de tres letras');
invalid(fn()=>$b->create(array_replace($book,['id_titulo'=>'L/T'])),'Título: código inválido');
echo "Pruebas con doble PDO; no equivalen a pruebas MySQL.\n";
