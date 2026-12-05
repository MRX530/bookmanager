<?php
declare(strict_types=1);
require_once __DIR__.'/Repositorio.php';
final class Tienda extends Repositorio {
    public function getAll(): array { return $this->query('SELECT * FROM tiendas ORDER BY nombre_tienda,id_tienda')->fetchAll(); }
    public function getById(string $id): ?array { return $this->query('SELECT * FROM tiendas WHERE id_tienda = ?', [$id])->fetch() ?: null; }
    private function values(array $d): array {
        return [$this->text($d,'nombre_tienda',40,true),$this->text($d,'direcc_tienda',40)??'',$this->text($d,'ciudad',15)??'',$this->text($d,'estado',2)??'',$this->text($d,'pais',3)??'',$this->text($d,'cod_postal',5)??'',$this->text($d,'terminos',6)??''];
    }
    public function create(array $datos): void {
        $this->query('INSERT INTO tiendas (id_tienda,nombre_tienda,direcc_tienda,ciudad,estado,pais,cod_postal,terminos) VALUES (?,?,?,?,?,?,?,?)', [$this->text($datos,'id_tienda',4,true),...$this->values($datos)]);
    }
    public function update(string $id, array $datos): void {
        $this->query('UPDATE tiendas SET nombre_tienda=?,direcc_tienda=?,ciudad=?,estado=?,pais=?,cod_postal=?,terminos=? WHERE id_tienda=?', [...$this->values($datos),$id]);
    }
    public function delete(string $id): void { $this->query('DELETE FROM tiendas WHERE id_tienda = ?', [$id]); }
}
