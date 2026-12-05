-- Migración aditiva e idempotente. Seleccionar la base existente. No borra ni modifica tablas del profesor.
CREATE TABLE IF NOT EXISTS bm_activity (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 entity VARCHAR(20) NOT NULL,
 operation VARCHAR(10) NOT NULL,
 record_id VARCHAR(11) NOT NULL,
 snapshot MEDIUMTEXT NULL,
 status VARCHAR(10) NOT NULL DEFAULT 'pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 restored_at DATETIME NULL DEFAULT NULL,
 KEY entity_record (entity,record_id),
 KEY status_operation (status,operation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bm_login_rate (
 client_key CHAR(64) NOT NULL PRIMARY KEY,
 attempts INT UNSIGNED NOT NULL,
 window_start DATETIME NOT NULL,
 KEY window_start (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=ascii;
