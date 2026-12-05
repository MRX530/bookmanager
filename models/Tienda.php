<?php
declare(strict_types=1);
require_once __DIR__.'/Repositorio.php';
final class Tienda extends Repositorio {
    private string $id_tienda;
    private string $nombre_tienda;
    private string $direcc_tienda;
    private string $ciudad;
    private string $estado;
    private string $pais;
    private string $cod_postal;
    private string $terminos;

    public function getPage(string $search='',string $city='',int $page=1,int $size=10,string $sort='name',string $dir='asc'): array {
        $conditions=[]; $params=[];
        if ($search!=='') { $conditions[]='(id_tienda LIKE ? ESCAPE \'!\' OR nombre_tienda LIKE ? ESCAPE \'!\')'; $params[]=$this->pattern($search); $params[]=$this->pattern($search); }
        if ($city!=='') { $conditions[]='ciudad = ?'; $params[]=$city; }
        $col=['name'=>'nombre_tienda','code'=>'id_tienda','city'=>'ciudad','country'=>'pais'][$sort]??'nombre_tienda';
        $order=$col.($dir==='desc'?' DESC':' ASC').',id_tienda';
        return $this->paginate('tiendas',$order,$conditions,$params,$page,$size);
    }
    public function getCiudades(): array { return $this->query("SELECT DISTINCT ciudad FROM tiendas WHERE ciudad <> '' ORDER BY ciudad")->fetchAll(); }
    public function getAll(): array { return $this->query('SELECT * FROM tiendas ORDER BY nombre_tienda,id_tienda')->fetchAll(); }
    public function getById(string $id): ?array { return $this->query('SELECT * FROM tiendas WHERE id_tienda = ?', [$id])->fetch() ?: null; }
    private function values(array $d): array {
        $this->nombre_tienda=$this->text($d,'nombre_tienda',40,true);
        $this->direcc_tienda=$this->text($d,'direcc_tienda',40)??'';
        $this->ciudad=$this->text($d,'ciudad',15)??'';
        $this->estado=$this->region($d,'estado',2);
        $this->pais=$this->region($d,'pais',3);
        $this->cod_postal=$this->text($d,'cod_postal',5)??'';
        $this->terminos=$this->text($d,'terminos',6)??'';
        return [$this->nombre_tienda,$this->direcc_tienda,$this->ciudad,$this->estado,$this->pais,$this->cod_postal,$this->terminos];
    }
    public function create(array $datos): void {
        $this->id_tienda=$this->identifier($datos,'id_tienda',4);
        $this->query('INSERT INTO tiendas (id_tienda,nombre_tienda,direcc_tienda,ciudad,estado,pais,cod_postal,terminos) VALUES (?,?,?,?,?,?,?,?)', [$this->id_tienda,...$this->values($datos)]);
    }
    public function update(string $id, array $datos): void {
        $this->query('UPDATE tiendas SET nombre_tienda=?,direcc_tienda=?,ciudad=?,estado=?,pais=?,cod_postal=?,terminos=? WHERE id_tienda=?', [...$this->values($datos),$id]);
    }
    public function delete(string $id): void {
        $this->assertUnreferenced($id,[['ventas','id_tienda','ventas'],['detalle_venta','id_tienda','detalle de ventas'],['descuento','id_tienda','descuentos']]);
        $this->query('DELETE FROM tiendas WHERE id_tienda = ?', [$id]); }
}
