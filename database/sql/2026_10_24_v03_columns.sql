-- Actualización de columnas y auditoría V03 para una instalación anterior.
-- Ejecutar en una base de prueba o con respaldo verificado, nunca sobre db_facturacion2
-- sin revisar previamente el esquema y la tabla migrations.
--
-- Este script no repara una tabla tb_facturas_almacenaje legacy incompleta.
-- Para esa situación utiliza la migración Laravel de reconciliación, que se
-- detiene si encuentra datos que requieran una conversión manual.
-- No debe ejecutarse después de importar schema.sql final, que ya contiene
-- estas estructuras.

SET @db_name = DATABASE();
SET FOREIGN_KEY_CHECKS = 0;

SET @sql = IF(
    EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = @db_name AND table_name = 'tb_facturas' AND column_name = 'costo_ing_rampa'),
    'SELECT 1',
    'ALTER TABLE tb_facturas ADD COLUMN costo_ing_rampa DECIMAL(10,2) NOT NULL DEFAULT 0.00'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = @db_name AND table_name = 'tb_facturas' AND column_name = 'costo_ing_montacarga'),
    'SELECT 1',
    'ALTER TABLE tb_facturas ADD COLUMN costo_ing_montacarga DECIMAL(10,2) NOT NULL DEFAULT 0.00'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = @db_name AND table_name = 'tb_facturas' AND column_name = 'estado_manual'),
    'SELECT 1',
    'ALTER TABLE tb_facturas ADD COLUMN estado_manual TINYINT(1) NULL DEFAULT NULL'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = @db_name AND table_name = 'tb_facturas_salida' AND column_name = 'costo_sal_rampa'),
    'SELECT 1',
    'ALTER TABLE tb_facturas_salida ADD COLUMN costo_sal_rampa DECIMAL(10,2) NOT NULL DEFAULT 0.00'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = @db_name AND table_name = 'tb_facturas_salida' AND column_name = 'costo_sal_montacarga'),
    'SELECT 1',
    'ALTER TABLE tb_facturas_salida ADD COLUMN costo_sal_montacarga DECIMAL(10,2) NOT NULL DEFAULT 0.00'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE `tb_facturas_salida`
    MODIFY COLUMN `subtotal` DECIMAL(10,2)
    GENERATED ALWAYS AS (
        COALESCE(`costo_sal_balanza`, 0) +
        COALESCE(`costo_sal_zofra`, 0) +
        COALESCE(`costo_sal_formato`, 0) +
        COALESCE(`costo_sal_carga`, 0) +
        COALESCE(`costo_sal_hora_extra`, 0) +
        COALESCE(`costo_sal_tramite`, 0) +
        `costo_sal_rampa` +
        `costo_sal_montacarga`
    ) STORED;

CREATE TABLE IF NOT EXISTS tb_facturas_auditoria (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_factura BIGINT UNSIGNED NOT NULL,
    id_usuario BIGINT UNSIGNED NULL,
    usuario VARCHAR(255) NOT NULL,
    tipo VARCHAR(255) NOT NULL,
    antes JSON NOT NULL,
    despues JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY tb_facturas_auditoria_id_factura_index (id_factura),
    KEY tb_facturas_auditoria_id_usuario_index (id_usuario),
    KEY tb_facturas_auditoria_created_at_index (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
