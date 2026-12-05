<?php
declare(strict_types=1);
require_once __DIR__.'/Repositorio.php';
final class Titulo extends Repositorio {
    private string $id_titulo;
    private string $titulo;
    private string $tipo;
    private string $id_pub;
    private ?string $precio;
    private ?string $avance;
    private ?int $total_ventas;
    private string $notas;
    private string $fecha_pub;
    private string $contrato;

    public function getPage(string $search='',string $publisher='',string $type='',int $page=1,int $size=10,string $sort='name',string $dir='asc',array $advanced=[]): array {
        $conditions=[]; $params=[];
        if ($search!=='') { $conditions[]='(t.id_titulo LIKE ? ESCAPE \'!\' OR t.titulo LIKE ? ESCAPE \'!\')'; $params[]=$this->pattern($search); $params[]=$this->pattern($search); }
        if ($publisher!=='') { $conditions[]='t.id_pub = ?'; $params[]=$publisher; }
        if ($type!=='') { $conditions[]='t.tipo = ?'; $params[]=$type; }
        if(($advanced['min_price']??'')!==''){$conditions[]='t.precio >= ?';$params[]=$advanced['min_price'];}
        if(($advanced['max_price']??'')!==''){$conditions[]='t.precio <= ?';$params[]=$advanced['max_price'];}
        if(($advanced['from']??'')!==''){$conditions[]='t.fecha_pub >= ?';$params[]=$advanced['from'].' 00:00:00';}
        if(($advanced['to']??'')!==''){$conditions[]='t.fecha_pub <= ?';$params[]=$advanced['to'].' 23:59:59';}
        if(in_array($advanced['contract']??'',['0','1'],true)){$conditions[]='t.contrato = ?';$params[]=$advanced['contract'];}
        $col=['name'=>'t.titulo','code'=>'t.id_titulo','type'=>'t.tipo','price'=>'t.precio','sales'=>'t.total_ventas','publisher'=>'p.nombre_pub'][$sort]??'t.titulo';
        $order=$col.($dir==='desc'?' DESC':' ASC').',t.id_titulo';
        return $this->paginate('titulos t LEFT JOIN publicadores p ON p.id_pub=t.id_pub',$order,$conditions,$params,$page,$size,'t.*,p.nombre_pub');
    }
    public function getTipos(): array { return $this->query('SELECT DISTINCT tipo FROM titulos ORDER BY tipo')->fetchAll(); }
    public function getAll(): array { return $this->query('SELECT t.*, p.nombre_pub FROM titulos t LEFT JOIN publicadores p ON p.id_pub=t.id_pub ORDER BY t.titulo,t.id_titulo')->fetchAll(); }
    public function getById(string $id): ?array { return $this->query('SELECT * FROM titulos WHERE id_titulo = ?', [$id])->fetch() ?: null; }
    public function getEditoriales(): array { return $this->query('SELECT id_pub,nombre_pub FROM publicadores ORDER BY nombre_pub')->fetchAll(); }
    private function values(array $d): array {
        $title=$this->text($d,'titulo',60,true);
        $type=$this->text($d,'tipo',15,true);
        $pub=$this->text($d,'id_pub',4,true);
        $date=$this->text($d,'fecha_pub',19,true);
        $date=str_replace('T',' ',$date);
        if (strlen($date)===16) $date.=':00';
        $parsed=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$date);
        if (!$parsed || $parsed->format('Y-m-d H:i:s')!==$date || $date<'1000-01-01') throw new InvalidArgumentException('Fecha de publicación inválida.');
        $contract=$this->text($d,'contrato',1,true);
        if (!in_array($contract,['0','1'],true)) throw new InvalidArgumentException('Selecciona el estado del contrato.');
        if (!$this->query('SELECT id_pub FROM publicadores WHERE id_pub = ?',[$pub])->fetch()) throw new InvalidArgumentException('Selecciona una editorial existente.');
        $this->titulo=$title; $this->tipo=$type; $this->id_pub=$pub;
        $this->precio=$this->decimal($d,'precio');
        $this->avance=$this->decimal($d,'avance');
        $this->total_ventas=$this->integer($d,'total_ventas');
        $this->notas=$this->text($d,'notas',255)??'';
        $this->fecha_pub=$date; $this->contrato=$contract;
        return [$this->titulo,$this->tipo,$this->id_pub,$this->precio,$this->avance,$this->total_ventas,$this->notas,$this->fecha_pub,$this->contrato];
    }
    public function create(array $datos): void {
        $this->id_titulo=$this->identifier($datos,'id_titulo',6);
        $this->query('INSERT INTO titulos (id_titulo,titulo,tipo,id_pub,precio,avance,total_ventas,notas,fecha_pub,contrato) VALUES (?,?,?,?,?,?,?,?,?,?)',[$this->id_titulo,...$this->values($datos)]);
    }
    public function update(string $id,array $datos): void { $this->query('UPDATE titulos SET titulo=?,tipo=?,id_pub=?,precio=?,avance=?,total_ventas=?,notas=?,fecha_pub=?,contrato=? WHERE id_titulo=?',[...$this->values($datos),$id]); }
    public function delete(string $id): void {
        $this->assertUnreferenced($id,[['detalle_venta','id_titulo','detalle de ventas'],['titulo_autor','id_titulo','autores por título'],['derechos','id_titulo','derechos de autor']]);
        $this->query('DELETE FROM titulos WHERE id_titulo = ?',[$id]); }
}
