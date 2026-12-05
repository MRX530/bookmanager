<?php
declare(strict_types=1);
require_once __DIR__.'/Repositorio.php';
final class Titulo extends Repositorio {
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
        return [$title,$type,$pub,$this->decimal($d,'precio'),$this->decimal($d,'avance'),$this->integer($d,'total_ventas'),$this->text($d,'notas',255)??'',$date,$contract];
    }
    public function create(array $datos): void {
        $id=$this->text($datos,'id_titulo',6,true);
        $this->query('INSERT INTO titulos (id_titulo,titulo,tipo,id_pub,precio,avance,total_ventas,notas,fecha_pub,contrato) VALUES (?,?,?,?,?,?,?,?,?,?)',[$id,...$this->values($datos)]);
    }
    public function update(string $id,array $datos): void { $this->query('UPDATE titulos SET titulo=?,tipo=?,id_pub=?,precio=?,avance=?,total_ventas=?,notas=?,fecha_pub=?,contrato=? WHERE id_titulo=?',[...$this->values($datos),$id]); }
    public function delete(string $id): void { $this->query('DELETE FROM titulos WHERE id_titulo = ?',[$id]); }
}
