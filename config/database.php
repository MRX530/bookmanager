<?php
declare(strict_types=1);
final class Database {
    private array $config;
    public function __construct(?array $config = null) {
        $local = __DIR__ . '/database.local.php';
        $this->config = $config ?? (is_file($local) ? require $local : [
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'dbname' => getenv('DB_NAME') ?: 'dblibreria',
            'user' => getenv('DB_USER') ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: '',
        ]);
    }
    public function connect(): PDO {
        $c = $this->config;
        return new PDO('mysql:host='.$c['host'].';dbname='.$c['dbname'].';charset=utf8mb4', $c['user'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
