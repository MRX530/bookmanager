<?php
declare(strict_types=1);
require_once __DIR__.'/Repositorio.php';

/** Consultas sobre las tablas complementarias originales, sin alterar sus datos. */
final class ArchivoLibreria {
    public function __construct(private PDO $db) {}
    private function query(string $sql,array $params=[]): PDOStatement {
        $stmt=$this->db->prepare($sql);$stmt->execute($params);return $stmt;
    }
    public function available(array $tables): bool {
        foreach($tables as $table){
            if(!(int)$this->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',[$table])->fetchColumn())return false;
        }
        return true;
    }
    public function authors(string $q=''): array {
        $pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
        return $this->query("SELECT id_autor,nombre,apellido,ciudad,estado,pais FROM autores WHERE CONCAT(nombre,' ',apellido) LIKE ? ESCAPE '!' OR CONCAT(apellido,' ',nombre) LIKE ? ESCAPE '!' ORDER BY apellido,nombre",[$pattern,$pattern])->fetchAll();
    }
    public function author(string $id): ?array {
        return $this->query('SELECT id_autor,nombre,apellido,ciudad,estado,pais FROM autores WHERE id_autor=?',[$id])->fetch()?:null;
    }
    public function authorBooks(string $id): array {
        if(!$this->available(['titulo_autor']))return [];
        return $this->query('SELECT r.id_titulo,t.titulo,r.ord_au,r.derechos FROM titulo_autor r LEFT JOIN titulos t ON t.id_titulo=r.id_titulo WHERE r.id_autor=? ORDER BY r.ord_au,t.titulo',[$id])->fetchAll();
    }
    public function biography(string $id): string {
        if(!$this->available(['biografias']))return '';
        return (string)$this->query('SELECT biografia FROM biografias WHERE id_autor=?',[$id])->fetchColumn();
    }
    public function orders(string $store='',string $q=''): array {
        $conditions=[];$params=[];
        if($store!==''){$conditions[]='v.id_tienda=?';$params[]=$store;}
        if($q!==''){$conditions[]="v.num_orden LIKE ? ESCAPE '!'";$params[]='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';}
        $sql='SELECT v.id_tienda,v.num_orden,MAX(v.fecha) AS fecha,s.nombre_tienda,COUNT(d.id_titulo) AS lineas,COALESCE(SUM(d.cantidad),0) AS unidades FROM (SELECT DISTINCT id_tienda,num_orden,fecha FROM ventas) v LEFT JOIN tiendas s ON s.id_tienda=v.id_tienda LEFT JOIN detalle_venta d ON d.id_tienda=v.id_tienda AND d.num_orden=v.num_orden';
        // La tabla ventas original carece de PK; agrupar antes de unir evita duplicar cantidades.
        $sql=str_replace('SELECT DISTINCT id_tienda,num_orden,fecha FROM ventas','SELECT id_tienda,num_orden,MAX(fecha) AS fecha FROM ventas GROUP BY id_tienda,num_orden',$sql);
        return $this->query($sql.($conditions?' WHERE '.implode(' AND ',$conditions):'').' GROUP BY v.id_tienda,v.num_orden,s.nombre_tienda ORDER BY fecha DESC,v.id_tienda,v.num_orden',$params)->fetchAll();
    }
    public function orderLines(string $store,string $order): array {
        return $this->query('SELECT d.id_titulo,t.titulo,d.cantidad,d.descuento FROM detalle_venta d LEFT JOIN titulos t ON t.id_titulo=d.id_titulo WHERE d.id_tienda=? AND d.num_orden=? ORDER BY d.id_titulo',[$store,$order])->fetchAll();
    }
    public function discounts(): array {
        return $this->query('SELECT d.id_tienda,t.nombre_tienda,d.tipo_descuento,d.cant_min,d.cant_max,d.descuento FROM descuento d LEFT JOIN tiendas t ON t.id_tienda=d.id_tienda ORDER BY d.id_tienda,d.cant_min,d.tipo_descuento')->fetchAll();
    }
    public function royalties(): array {
        return $this->query('SELECT r.id_titulo,t.titulo,r.rango_bajo,r.rango_alto,r.derechos FROM derechos r LEFT JOIN titulos t ON t.id_titulo=r.id_titulo ORDER BY r.id_titulo,r.rango_bajo')->fetchAll();
    }
}
