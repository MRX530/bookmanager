<?php
declare(strict_types=1);
require_once __DIR__.'/Repositorio.php';
final class Autor extends Repositorio {
    public function available(): bool {return $this->tableExists('autores');}
    public function getAll(): array {return $this->query('SELECT id_autor,nombre,apellido,ciudad,estado,pais FROM autores ORDER BY apellido,nombre')->fetchAll();}
    public function getById(string $id): ?array {return $this->query('SELECT * FROM autores WHERE id_autor=?',[$id])->fetch()?:null;}
    private function values(array $d): array {
        return [$this->text($d,'apellido',15,true),$this->text($d,'nombre',15,true),$this->text($d,'telefono',12)??'',$this->text($d,'direccion',20)??'',$this->text($d,'ciudad',15)??'',$this->region($d,'estado',2),$this->region($d,'pais',3),$this->integer($d,'cod_postal',99999)??0];
    }
    public function create(array $datos): void {
        $id=$this->identifier($datos,'id_autor',11);
        $this->query('INSERT INTO autores (id_autor,apellido,nombre,telefono,direccion,ciudad,estado,pais,cod_postal) VALUES (?,?,?,?,?,?,?,?,?)',[$id,...$this->values($datos)]);
    }
    public function update(string $id,array $datos): void {
        $this->query('UPDATE autores SET apellido=?,nombre=?,telefono=?,direccion=?,ciudad=?,estado=?,pais=?,cod_postal=? WHERE id_autor=?',[...$this->values($datos),$id]);
    }
    public function delete(string $id): void {
        $this->assertUnreferenced($id,[['titulo_autor','id_autor','títulos asociados'],['biografias','id_autor','biografías'],['fotografias','id_autor','fotografías']]);
        $this->query('DELETE FROM autores WHERE id_autor=?',[$id]);
    }
}
