-- Equivalente manual de 2026_10_23_000001_add_costos_v03.php
-- MySQL 8 / MariaDB compatible. Ejecutar dentro de db_facturacion2.

-- MySQL confirma cada ALTER TABLE de forma implícita. Realiza un respaldo antes
-- de ejecutar este archivo en producción.

ALTER TABLE `tb_facturas`
    ADD COLUMN `costo_ing_rampa` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ADD COLUMN `costo_ing_montacarga` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ADD COLUMN `estado_manual` TINYINT(1) NULL DEFAULT NULL;

ALTER TABLE `tb_facturas_salida`
    ADD COLUMN `costo_sal_rampa` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ADD COLUMN `costo_sal_montacarga` DECIMAL(10,2) NOT NULL DEFAULT 0.00;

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

CREATE TABLE `tb_facturas_auditoria` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_factura` BIGINT UNSIGNED NOT NULL,
    `id_usuario` BIGINT UNSIGNED NULL,
    `usuario` VARCHAR(255) NOT NULL,
    `tipo` VARCHAR(255) NOT NULL,
    `antes` JSON NOT NULL,
    `despues` JSON NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `tb_facturas_auditoria_id_factura_index` (`id_factura`),
    INDEX `tb_facturas_auditoria_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- No se actualizan filas existentes: los nuevos importes parten de 0.00.
-- estado_manual queda NULL para conservar el estado actual hasta que la factura
-- sea editada explícitamente desde la nueva interfaz.
