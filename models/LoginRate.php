<?php
declare(strict_types=1);
/** Límite compartido entre sesiones. Usa solo REMOTE_ADDR, no cabeceras manipulables. */
final class LoginRate {
    public function __construct(private PDO $db) {}
    private function query(string $sql,array $args=[]): PDOStatement {$s=$this->db->prepare($sql);$s->execute($args);return $s;}
    public function available(): bool {
        return (int)$this->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='bm_login_rate'")->fetchColumn()>0;
    }
    public function consume(string $key): bool {
        $this->query('DELETE FROM bm_login_rate WHERE window_start < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)');
        $this->query("INSERT INTO bm_login_rate (client_key,attempts,window_start) VALUES (?,1,UTC_TIMESTAMP())
          ON DUPLICATE KEY UPDATE attempts=IF(window_start < DATE_SUB(UTC_TIMESTAMP(),INTERVAL 5 MINUTE),1,LEAST(attempts+1,1000000)),
          window_start=IF(window_start < DATE_SUB(UTC_TIMESTAMP(),INTERVAL 5 MINUTE),UTC_TIMESTAMP(),window_start)",[$key]);
        return (int)$this->query('SELECT attempts FROM bm_login_rate WHERE client_key=?',[$key])->fetchColumn()<=12;
    }
    public function clear(string $key): void {$this->query('DELETE FROM bm_login_rate WHERE client_key=?',[$key]);}
}
