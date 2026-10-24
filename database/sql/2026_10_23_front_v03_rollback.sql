-- Reversión manual de 2026_10_23_front_v03.sql.
-- Eliminar tb_facturas_auditoria borra el historial generado por esta versión.

DROP TABLE IF EXISTS `tb_facturas_auditoria`;

ALTER TABLE `tb_facturas_salida`
    MODIFY COLUMN `subtotal` DECIMAL(10,2)
    GENERATED ALWAYS AS (
        COALESCE(`costo_sal_balanza`, 0) +
        COALESCE(`costo_sal_zofra`, 0) +
        COALESCE(`costo_sal_formato`, 0) +
        COALESCE(`costo_sal_carga`, 0) +
        COALESCE(`costo_sal_hora_extra`, 0) +
        COALESCE(`costo_sal_tramite`, 0)
    ) STORED;

ALTER TABLE `tb_facturas_salida`
    DROP COLUMN `costo_sal_rampa`,
    DROP COLUMN `costo_sal_montacarga`;

ALTER TABLE `tb_facturas`
    DROP COLUMN `costo_ing_rampa`,
    DROP COLUMN `costo_ing_montacarga`,
    DROP COLUMN `estado_manual`;
