<?php
declare(strict_types=1);
final class Activity {
    public function __construct(private PDO $db) {}
    private function query(string $sql,array $args=[]): PDOStatement {
        $s=$this->db->prepare($sql);$s->execute($args);return $s;
    }
    public function available(): bool {
        return (int)$this->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='bm_activity'")->fetchColumn()>0;
    }
    private function validateEntity(string $entity): void {
        if(!in_array($entity,['tiendas','titulos','editoriales','autores'],true))throw new InvalidArgumentException('Entidad no soportada.');
    }
    /**
     * Registro previo a la mutación. MyISAM no permite transacción conjunta:
     * si se interrumpe PHP, pending requiere revisión manual.
     */
    public function run(string $entity,string $operation,string $id,?array $snapshot,callable $change): void {
        $this->validateEntity($entity);
        if(!in_array($operation,['create','update','delete','restore'],true))throw new InvalidArgumentException('Operación no soportada.');
        if(!$this->available()){$change();return;}
        $json=$snapshot===null?null:json_encode($snapshot,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        $this->query('INSERT INTO bm_activity (entity,operation,record_id,snapshot,status) VALUES (?,?,?,?,?)',[$entity,$operation,$id,$json,'pending']);
        $event=$this->db->lastInsertId();
        try{$change();}
        catch(Throwable $ex){
            try{$this->query("UPDATE bm_activity SET status='failed' WHERE id=?",[$event]);}catch(Throwable $log){error_log('BookManager audit status: '.$log->getMessage());}
            throw $ex;
        }
        try{$this->query("UPDATE bm_activity SET status='done' WHERE id=?",[$event]);}
        catch(Throwable $ex){error_log('BookManager audit pending: '.$event.' '.$ex->getMessage());}
    }
    public function recent(bool $trash=false): array {
        return $this->query('SELECT id,entity,operation,record_id,status,created_at,restored_at FROM bm_activity'.($trash?" WHERE operation='delete' AND status='done' AND restored_at IS NULL":"").' ORDER BY id DESC LIMIT 200')->fetchAll();
    }
    public function restore(string $event): void {
        $row=$this->query("SELECT * FROM bm_activity WHERE id=? AND operation='delete' AND status='done' AND restored_at IS NULL",[$event])->fetch();
        if(!$row)throw new InvalidArgumentException('El registro no está disponible para recuperar.');
        $this->validateEntity($row['entity']);
        $model=match($row['entity']){
            'tiendas'=>new Tienda($this->db),'titulos'=>new Titulo($this->db),'editoriales'=>new Editorial($this->db),'autores'=>new Autor($this->db)
        };
        if($model->getById($row['record_id']))throw new InvalidArgumentException('El código está ocupado. No se sobrescribirá ningún registro.');
        $data=json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR);
        if(!is_array($data))throw new RuntimeException('Copia de registro inválida.');
        $idKey=match($row['entity']){'tiendas'=>'id_tienda','titulos'=>'id_titulo','editoriales'=>'id_pub','autores'=>'id_autor'};
        if(($data[$idKey]??null)!==$row['record_id'])throw new RuntimeException('Copia no coincide con el código.');
        foreach($data as $key=>$value)$data[$key]=$value===null?'':(string)$value;
        $this->run($row['entity'],'restore',$row['record_id'],null,fn()=>$model->create($data));
        $this->query('UPDATE bm_activity SET restored_at=CURRENT_TIMESTAMP WHERE id=? AND restored_at IS NULL',[$event]);
    }
}
