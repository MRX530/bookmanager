<?php
declare(strict_types=1);
require_once __DIR__.'/Repositorio.php';
final class Editorial extends Repositorio {
    private string $id_pub;
    private string $nombre_pub;
    private string $ciudad;
    private string $estado;
    public function getAll(): array { return $this->query('SELECT * FROM publicadores ORDER BY nombre_pub,id_pub')->fetchAll(); }
    public function getById(string $id): ?array { return $this->query('SELECT * FROM publicadores WHERE id_pub=?',[$id])->fetch()?:null; }
    public function getPage(string $search='',string $city='',int $page=1,int $size=10,string $sort='name',string $dir='asc'): array {
        $conditions=[];$params=[];
        if($search!=='') { $conditions[]="(id_pub LIKE ? ESCAPE '!' OR nombre_pub LIKE ? ESCAPE '!')";$params=[$this->pattern($search),$this->pattern($search)]; }
        if($city!==''){ $conditions[]='ciudad=?';$params[]=$city; }
        $col=['name'=>'nombre_pub','code'=>'id_pub','city'=>'ciudad','state'=>'estado'][$sort]??'nombre_pub';
        $order=$col.($dir==='desc'?' DESC':' ASC').',id_pub';
        return $this->paginate('publicadores',$order,$conditions,$params,$page,$size);
    }
    public function getCiudades(): array { return $this->query("SELECT DISTINCT ciudad FROM publicadores WHERE ciudad<>'' ORDER BY ciudad")->fetchAll(); }
    public function titleCount(string $id): int { return (int)$this->query('SELECT COUNT(*) FROM titulos WHERE id_pub=?',[$id])->fetchColumn(); }
    private function values(array $data): array {
        $this->nombre_pub=$this->text($data,'nombre_pub',30,true);
        $this->ciudad=$this->text($data,'ciudad',15)??'';
        $this->estado=$this->region($data,'estado',2);
        return [$this->nombre_pub,$this->ciudad,$this->estado];
    }
    public function create(array $datos): void {
        $this->id_pub=$this->identifier($datos,'id_pub',4);
        $this->query('INSERT INTO publicadores (id_pub,nombre_pub,ciudad,estado) VALUES (?,?,?,?)',[$this->id_pub,...$this->values($datos)]);
    }
    public function update(string $id,array $datos): void {
        $this->query('UPDATE publicadores SET nombre_pub=?,ciudad=?,estado=? WHERE id_pub=?',[...$this->values($datos),$id]);
    }
    public function delete(string $id): void {
        if($this->titleCount($id)>0) throw new InvalidArgumentException('No se puede eliminar una editorial con títulos asociados.');
        $this->query('DELETE FROM publicadores WHERE id_pub=?',[$id]);
    }
}
