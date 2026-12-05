<?php
declare(strict_types=1);
abstract class Repositorio {
    public function __construct(private PDO $db) {}
    protected function query(string $sql, array $params = []): PDOStatement {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
    /** Paginación con SQL definido por el modelo; los valores nunca forman parte del SQL. */
    protected function paginate(string $from, string $order, array $conditions, array $params, int $page, int $size, string $columns='*'): array {
        $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
        $total=(int)$this->query('SELECT COUNT(*) FROM '.$from.$where,$params)->fetchColumn();
        $size=max(1,min(50,$size));
        $pages=max(1,(int)ceil($total/$size));
        $page=max(1,min($pages,$page));
        $stmt=$this->db->prepare('SELECT '.$columns.' FROM '.$from.$where.' ORDER BY '.$order.' LIMIT ? OFFSET ?');
        foreach($params as $i=>$value) $stmt->bindValue($i+1,$value,PDO::PARAM_STR);
        $stmt->bindValue(count($params)+1,$size,PDO::PARAM_INT);
        $stmt->bindValue(count($params)+2,($page-1)*$size,PDO::PARAM_INT);
        $stmt->execute();
        return ['rows'=>$stmt->fetchAll(),'total'=>$total,'page'=>$page,'pages'=>$pages,'size'=>$size];
    }
    protected function pattern(string $value): string {
        return '%'.str_replace(['!','%','_'],['!!','!%','!_'],$value).'%';
    }
    protected function tableExists(string $table): bool {
        return (int)$this->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',[$table])->fetchColumn()>0;
    }
    protected function assertUnreferenced(string $id,array $references): void {
        foreach($references as [$table,$column,$label]) {
            if($this->tableExists($table) && $this->query('SELECT 1 FROM '.$table.' WHERE '.$column.'=? LIMIT 1',[$id])->fetchColumn()) {
                throw new InvalidArgumentException('No se puede eliminar: existen registros relacionados en '.$label.'.');
            }
        }
    }
    protected function identifier(array $data,string $key,int $max): string {
        $value=$this->text($data,$key,$max,true);
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/D',$value)) throw new InvalidArgumentException('El código debe contener letras, números, guiones o guiones bajos.');
        return $value;
    }
    protected function region(array $data,string $key,int $length): string {
        $value=$this->text($data,$key,$length);
        if ($value!==null && !preg_match('/^[A-Za-z]{'.$length.'}$/D',$value)) throw new InvalidArgumentException('El campo '.$key.' debe contener '.$length.' letras.');
        return strtoupper($value??'');
    }
    abstract public function getAll(): array;
    abstract public function getById(string $id): ?array;
    abstract public function create(array $datos): void;
    abstract public function update(string $id, array $datos): void;
    abstract public function delete(string $id): void;
    protected function text(array $data, string $key, int $max, bool $required = false): ?string {
        $value = $data[$key] ?? '';
        if (!is_string($value)) { throw new InvalidArgumentException('Valor inválido: '.$key); }
        $value = trim($value);
        if ($value === '') {
            if ($required) throw new InvalidArgumentException('Campo obligatorio: '.str_replace('_',' ',$key));
            return null;
        }
        if (preg_match('//u', $value) !== 1 || preg_match_all('/./us', $value) > $max) throw new InvalidArgumentException('Campo demasiado largo o inválido: '.$key);
        return $value;
    }
    protected function decimal(array $data, string $key): ?string {
        $value = $this->text($data, $key, 12);
        if ($value !== null && !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value)) throw new InvalidArgumentException('El campo '.$key.' debe ser un número no negativo (máximo 2 decimales).');
        return $value;
    }
    protected function integer(array $data, string $key, int $max = 2147483647): ?int {
        $value = $this->text($data, $key, 10);
        if ($value === null) return null;
        if (!ctype_digit($value) || (float)$value > $max) throw new InvalidArgumentException('El campo '.$key.' debe ser un entero entre 0 y '.$max.'.');
        return (int)$value;
    }
}
