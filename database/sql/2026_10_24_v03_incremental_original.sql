-- Actualizacion incremental V03 para una instalacion existente.
-- Ejecutar solo despues de revisar el respaldo y el resultado de las
-- consultas de preflight. No recrea tablas de negocio ni modifica importes
-- historicos.
--
-- Antes de ejecutar:
--   1. seleccionar explicitamente la base objetivo;
--   2. confirmar que no es una base temporal ni una base distinta;
--   3. detener las escrituras de la aplicacion;
--   4. conservar un mysqldump verificable.
--
-- Las operaciones DDL pueden confirmar implicitamente. La recuperacion debe
-- hacerse restaurando el respaldo, no con ROLLBACK.

SET @v03_db = DATABASE();

SELECT 'V03_PREFLIGHT_DATABASE' AS etapa, @v03_db AS base_actual;

SELECT table_name, table_rows
FROM information_schema.tables
WHERE table_schema = @v03_db
  AND table_name IN (
      'tb_facturas',
      'tb_facturas_salida',
      'tb_facturas_almacenaje',
      'tb_facturas_pagos',
      'tb_usuarios',
      'tb_clientes',
      'tb_configuracion'
  )
ORDER BY table_name;

SELECT 'V03_PREFLIGHT_ORPHANS' AS etapa,
       (SELECT COUNT(*) FROM tb_facturas f
        LEFT JOIN tb_clientes c ON c.id_cliente = f.id_cliente
        WHERE c.id_cliente IS NULL) AS facturas_sin_cliente,
       (SELECT COUNT(*) FROM tb_facturas f
        LEFT JOIN tb_usuarios u ON u.id_usuario = f.id_usuario_creador
        WHERE u.id_usuario IS NULL) AS facturas_sin_usuario,
       (SELECT COUNT(*) FROM tb_facturas_salida s
        LEFT JOIN tb_facturas f ON f.id_factura = s.id_factura
        WHERE f.id_factura IS NULL) AS salidas_sin_factura,
       (SELECT COUNT(*) FROM tb_facturas_almacenaje a
        LEFT JOIN tb_facturas f ON f.id_factura = a.id_factura
        WHERE f.id_factura IS NULL) AS almacenajes_sin_factura,
       (SELECT COUNT(*) FROM tb_facturas_pagos p
        LEFT JOIN tb_facturas f ON f.id_factura = p.id_factura
        WHERE f.id_factura IS NULL) AS pagos_sin_factura;

DROP PROCEDURE IF EXISTS v03_apply_incremental;

DELIMITER //

CREATE PROCEDURE v03_apply_incremental()
BEGIN
    DECLARE missing_tables INT DEFAULT 0;
    DECLARE duplicate_config_keys INT DEFAULT 0;
    DECLARE needs_subtotal_update INT DEFAULT 0;
    DECLARE has_index INT DEFAULT 0;
    DECLARE has_fk_factura INT DEFAULT 0;
    DECLARE has_fk_usuario INT DEFAULT 0;
    DECLARE sql_text LONGTEXT;

    SELECT COUNT(*) INTO missing_tables
    FROM (
        SELECT 'tb_facturas' AS table_name
        UNION ALL SELECT 'tb_facturas_salida'
        UNION ALL SELECT 'tb_facturas_almacenaje'
        UNION ALL SELECT 'tb_facturas_pagos'
        UNION ALL SELECT 'tb_usuarios'
        UNION ALL SELECT 'tb_clientes'
        UNION ALL SELECT 'tb_configuracion'
    ) required_tables
    LEFT JOIN information_schema.tables t
      ON t.table_schema = DATABASE()
     AND t.table_name = required_tables.table_name
     AND t.table_type = 'BASE TABLE'
    WHERE t.table_name IS NULL;

    IF missing_tables > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Faltan tablas base requeridas para la actualizacion V03';
    END IF;

    SELECT COUNT(*) INTO duplicate_config_keys
    FROM (
        SELECT llave
        FROM tb_configuracion
        WHERE llave IS NOT NULL
        GROUP BY llave
        HAVING COUNT(*) > 1
    ) duplicate_keys;

    IF duplicate_config_keys > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'tb_configuracion contiene llaves duplicadas; no se puede crear el indice unico';
    END IF;

    SET @sql_text = IF(
        EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = 'tb_facturas'
              AND column_name = 'costo_ing_rampa'
        ),
        'SELECT 1',
        'ALTER TABLE tb_facturas ADD COLUMN costo_ing_rampa DECIMAL(10,2) NOT NULL DEFAULT 0.00'
    );
    PREPARE v03_stmt FROM @sql_text;
    EXECUTE v03_stmt;
    DEALLOCATE PREPARE v03_stmt;

    SET @sql_text = IF(
        EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = 'tb_facturas'
              AND column_name = 'costo_ing_montacarga'
        ),
        'SELECT 1',
        'ALTER TABLE tb_facturas ADD COLUMN costo_ing_montacarga DECIMAL(10,2) NOT NULL DEFAULT 0.00'
    );
    PREPARE v03_stmt FROM @sql_text;
    EXECUTE v03_stmt;
    DEALLOCATE PREPARE v03_stmt;

    SET @sql_text = IF(
        EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = 'tb_facturas'
              AND column_name = 'estado_manual'
        ),
        'SELECT 1',
        'ALTER TABLE tb_facturas ADD COLUMN estado_manual TINYINT(1) NULL DEFAULT NULL'
    );
    PREPARE v03_stmt FROM @sql_text;
    EXECUTE v03_stmt;
    DEALLOCATE PREPARE v03_stmt;

    SET @sql_text = IF(
        EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = 'tb_facturas_salida'
              AND column_name = 'costo_sal_rampa'
        ),
        'SELECT 1',
        'ALTER TABLE tb_facturas_salida ADD COLUMN costo_sal_rampa DECIMAL(10,2) NOT NULL DEFAULT 0.00'
    );
    PREPARE v03_stmt FROM @sql_text;
    EXECUTE v03_stmt;
    DEALLOCATE PREPARE v03_stmt;

    SET @sql_text = IF(
        EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = 'tb_facturas_salida'
              AND column_name = 'costo_sal_montacarga'
        ),
        'SELECT 1',
        'ALTER TABLE tb_facturas_salida ADD COLUMN costo_sal_montacarga DECIMAL(10,2) NOT NULL DEFAULT 0.00'
    );
    PREPARE v03_stmt FROM @sql_text;
    EXECUTE v03_stmt;
    DEALLOCATE PREPARE v03_stmt;

    SELECT COUNT(*) INTO needs_subtotal_update
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'tb_facturas_salida'
      AND column_name = 'subtotal'
      AND extra LIKE '%STORED GENERATED%'
      AND generation_expression NOT LIKE '%costo_sal_rampa%';

    IF needs_subtotal_update > 0 THEN
        ALTER TABLE tb_facturas_salida
            MODIFY COLUMN subtotal DECIMAL(10,2)
            GENERATED ALWAYS AS (
                COALESCE(costo_sal_balanza, 0) +
                COALESCE(costo_sal_zofra, 0) +
                COALESCE(costo_sal_formato, 0) +
                COALESCE(costo_sal_carga, 0) +
                COALESCE(costo_sal_hora_extra, 0) +
                COALESCE(costo_sal_tramite, 0) +
                COALESCE(costo_sal_rampa, 0) +
                COALESCE(costo_sal_montacarga, 0)
            ) STORED;
    END IF;

    SET @sql_text = IF(
        EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = 'tb_configuracion'
              AND column_name = 'id_config'
              AND column_type = 'bigint unsigned'
              AND extra LIKE '%auto_increment%'
        ),
        'SELECT 1',
        'ALTER TABLE tb_configuracion MODIFY COLUMN id_config BIGINT UNSIGNED NOT NULL AUTO_INCREMENT'
    );
    PREPARE v03_stmt FROM @sql_text;
    EXECUTE v03_stmt;
    DEALLOCATE PREPARE v03_stmt;

    SET @sql_text = IF(
        EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = 'tb_configuracion'
              AND column_name = 'valor'
              AND data_type = 'varchar'
        ),
        'SELECT 1',
        'ALTER TABLE tb_configuracion MODIFY COLUMN valor VARCHAR(255) NULL'
    );
    PREPARE v03_stmt FROM @sql_text;
    EXECUTE v03_stmt;
    DEALLOCATE PREPARE v03_stmt;

    SELECT COUNT(*) INTO has_index
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'tb_configuracion'
      AND index_name = 'tb_configuracion_llave_unique';

    IF has_index = 0 THEN
        ALTER TABLE tb_configuracion
            ADD UNIQUE KEY tb_configuracion_llave_unique (llave);
    END IF;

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

    SELECT COUNT(*) INTO has_fk_factura
    FROM information_schema.key_column_usage
    WHERE table_schema = DATABASE()
      AND table_name = 'tb_facturas_auditoria'
      AND constraint_name = 'tb_facturas_auditoria_id_factura_foreign';

    IF has_fk_factura = 0 THEN
        ALTER TABLE tb_facturas_auditoria
            ADD CONSTRAINT tb_facturas_auditoria_id_factura_foreign
            FOREIGN KEY (id_factura) REFERENCES tb_facturas (id_factura)
            ON DELETE RESTRICT;
    END IF;

    SELECT COUNT(*) INTO has_fk_usuario
    FROM information_schema.key_column_usage
    WHERE table_schema = DATABASE()
      AND table_name = 'tb_facturas_auditoria'
      AND constraint_name = 'tb_facturas_auditoria_id_usuario_foreign';

    IF has_fk_usuario = 0 THEN
        ALTER TABLE tb_facturas_auditoria
            ADD CONSTRAINT tb_facturas_auditoria_id_usuario_foreign
            FOREIGN KEY (id_usuario) REFERENCES tb_usuarios (id_usuario)
            ON DELETE SET NULL;
    END IF;

    SELECT 'V03_INCREMENTAL_APPLIED' AS etapa;
END//

DELIMITER ;

CALL v03_apply_incremental();
DROP PROCEDURE v03_apply_incremental;

SELECT 'V03_POSTCHECK_COLUMNS' AS etapa, table_name, column_name, column_type, is_nullable, column_default, extra
FROM information_schema.columns
WHERE table_schema = DATABASE()
  AND (
      (table_name = 'tb_facturas' AND column_name IN ('costo_ing_rampa', 'costo_ing_montacarga', 'estado_manual'))
      OR (table_name = 'tb_facturas_salida' AND column_name IN ('costo_sal_rampa', 'costo_sal_montacarga', 'subtotal'))
      OR (table_name = 'tb_configuracion' AND column_name IN ('id_config', 'valor'))
  )
ORDER BY table_name, column_name;

SELECT 'V03_POSTCHECK_COUNTS' AS etapa, 'tb_facturas' AS tabla, COUNT(*) AS filas FROM tb_facturas
UNION ALL SELECT 'V03_POSTCHECK_COUNTS', 'tb_facturas_salida', COUNT(*) FROM tb_facturas_salida
UNION ALL SELECT 'V03_POSTCHECK_COUNTS', 'tb_facturas_almacenaje', COUNT(*) FROM tb_facturas_almacenaje
UNION ALL SELECT 'V03_POSTCHECK_COUNTS', 'tb_facturas_pagos', COUNT(*) FROM tb_facturas_pagos
UNION ALL SELECT 'V03_POSTCHECK_COUNTS', 'tb_facturas_auditoria', COUNT(*) FROM tb_facturas_auditoria;
