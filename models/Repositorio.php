<?php
declare(strict_types=1);
abstract class Repositorio {
    public function __construct(private PDO $db) {}
    protected function query(string $sql, array $params = []): PDOStatement {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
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
