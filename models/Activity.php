<?php
declare(strict_types=1);
final class RecordConflict extends RuntimeException {}
final class Activity {
    private int $depth=0;
    public function __construct(private PDO $db) {}
    private function query(string $sql,array $args=[]): PDOStatement {
        $s=$this->db->prepare($sql);$s->execute($args);return $s;
    }
    public function available(): bool {
        return (int)$this->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='bm_activity'")->fetchColumn()>0;
    }
    private function idKey(string $entity): string {
        return match($entity){'tiendas'=>'id_tienda','titulos'=>'id_titulo','editoriales'=>'id_pub','autores'=>'id_autor',default=>throw new InvalidArgumentException('Entidad no soportada.')};
    }
    /** Serializa las mutaciones de BookManager sobre la misma base; no incluye escrituras externas. */
    public function synchronized(callable $work): mixed {
        if($this->depth>0)return $work();
        $database=(string)$this->query('SELECT DATABASE()')->fetchColumn();
        $key='bm:'.substr(hash('sha256',$database),0,60);
        if((int)$this->query('SELECT GET_LOCK(?,5)',[$key])->fetchColumn()!==1)throw new RecordConflict('Otro cambio está en curso. Vuelve a intentarlo.');
        $this->depth++;
        try{return $work();}
        finally{$this->depth--;try{$this->query('SELECT RELEASE_LOCK(?)',[$key]);}catch(Throwable $ex){error_log('BookManager lock: '.$ex->getMessage());}}
    }
    private function latest(string $entity,string $id): string {
        if(!$this->available())return '0';
        return (string)($this->query("SELECT MAX(id) FROM bm_activity WHERE entity=? AND record_id=? AND status IN ('done','pending')",[$entity,$id])->fetchColumn()??'0');
    }
    private function version(string $entity,array $data): string {
        $id=(string)$data[$this->idKey($entity)];
        ksort($data);
        return hash('sha256',serialize([$entity,$id,$this->latest($entity,$id),$data]));
    }
    public function capture(Repositorio $model,string $entity,string $id): array {
        return $this->synchronized(function()use($model,$entity,$id){
            $data=$model->getById($id);
            return [$data,$data===null?'':$this->version($entity,$data)];
        });
    }
    public function guarded(Repositorio $model,string $entity,string $operation,string $id,mixed $expected,callable $change): void {
        $this->synchronized(function()use($model,$entity,$operation,$id,$expected,$change){
            $current=$model->getById($id);
            if($current===null||!is_string($expected)||!hash_equals($this->version($entity,$current),$expected))
                throw new RecordConflict('El registro cambió o ya no existe. Recarga el formulario antes de continuar.');
            $canonical=(string)$current[$this->idKey($entity)];
            $this->run($entity,$operation,$canonical,$current,fn()=>$change($canonical));
        });
    }
    /** MyISAM no permite transacción conjunta: un evento pending requiere revisión manual. */
    public function run(string $entity,string $operation,string $id,?array $snapshot,callable $change): void {
        $this->idKey($entity);
        if(!in_array($operation,['create','update','delete','restore'],true))throw new InvalidArgumentException('Operación no soportada.');
        $this->synchronized(function()use($entity,$operation,$id,$snapshot,$change){
            if(!$this->available())throw new RecordConflict('Importa database/bm-extension.sql antes de modificar datos.');
            $id=trim($id);
            if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,10}$/D',$id))$id='?';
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
        });
    }
    public function recent(bool $trash=false): array {
        return $this->query("SELECT a.id,a.entity,a.operation,a.record_id,a.status,a.created_at,a.restored_at FROM bm_activity a".($trash?" WHERE a.operation='delete' AND a.status='done' AND a.restored_at IS NULL AND NOT EXISTS (SELECT 1 FROM bm_activity b WHERE b.entity=a.entity AND b.record_id=a.record_id AND b.id>a.id AND b.status IN ('done','pending'))":"").' ORDER BY a.id DESC LIMIT 200')->fetchAll();
    }
    public function restore(string $event): void {
        $this->synchronized(function()use($event){
            $row=$this->query("SELECT * FROM bm_activity WHERE id=? AND operation='delete' AND status='done' AND restored_at IS NULL",[$event])->fetch();
            if(!$row||$this->latest($row['entity'],$row['record_id'])!==(string)$row['id'])throw new InvalidArgumentException('La eliminación ya no es la versión más reciente o no está disponible.');
            $idKey=$this->idKey($row['entity']);
            $model=match($row['entity']){'tiendas'=>new Tienda($this->db),'titulos'=>new Titulo($this->db),'editoriales'=>new Editorial($this->db),'autores'=>new Autor($this->db)};
            if($model->getById($row['record_id']))throw new InvalidArgumentException('El código está ocupado. No se sobrescribirá ningún registro.');
            $data=json_decode($row['snapshot'],true,512,JSON_THROW_ON_ERROR);
            if(!is_array($data)||($data[$idKey]??null)!==$row['record_id'])throw new RuntimeException('Copia no coincide con el código.');
            foreach($data as $key=>$value)$data[$key]=$value===null?'':(string)$value;
            $this->run($row['entity'],'restore',$row['record_id'],null,fn()=>$model->create($data));
            $this->query('UPDATE bm_activity SET restored_at=CURRENT_TIMESTAMP WHERE id=? AND restored_at IS NULL',[$event]);
        });
    }
}
