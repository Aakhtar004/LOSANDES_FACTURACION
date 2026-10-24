CREATE TABLE audits (
`id` INTEGER PRIMARY KEY AUTOINCREMENT,
`user_type` varchar(255) DEFAULT NULL,
`user_id` INTEGER DEFAULT NULL,
`event` varchar(255) NOT NULL,
`auditable_type` varchar(255) NOT NULL,
`auditable_id` INTEGER NOT NULL,
`old_values` text DEFAULT NULL,
`new_values` text DEFAULT NULL,
`url` text DEFAULT NULL,
`ip_address` varchar(45) DEFAULT NULL,
`user_agent` varchar(1023) DEFAULT NULL,
`tags` varchar(255) DEFAULT NULL,
`created_at` timestamp NULL DEFAULT NULL,
`updated_at` timestamp NULL DEFAULT NULL
);

CREATE TABLE cache (
`key` varchar(255) NOT NULL,
`value` mediumtext NOT NULL,
`expiration` INTEGER NOT NULL,
PRIMARY KEY (`key`)
);

CREATE TABLE cache_locks (
`key` varchar(255) NOT NULL,
`owner` varchar(255) NOT NULL,
`expiration` INTEGER NOT NULL,
PRIMARY KEY (`key`)
);

CREATE TABLE failed_jobs (
`id` INTEGER PRIMARY KEY AUTOINCREMENT,
`uuid` varchar(255) NOT NULL,
`connection` text NOT NULL,
`queue` text NOT NULL,
`payload` longtext NOT NULL,
`exception` longtext NOT NULL,
`failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE jobs (
`id` INTEGER PRIMARY KEY AUTOINCREMENT,
`queue` varchar(255) NOT NULL,
`payload` longtext NOT NULL,
`attempts` INTEGER NOT NULL,
`reserved_at` INTEGER DEFAULT NULL,
`available_at` INTEGER NOT NULL,
`created_at` INTEGER NOT NULL
);

CREATE TABLE job_batches (
`id` varchar(255) NOT NULL,
`name` varchar(255) NOT NULL,
`total_jobs` INTEGER NOT NULL,
`pending_jobs` INTEGER NOT NULL,
`failed_jobs` INTEGER NOT NULL,
`failed_job_ids` longtext NOT NULL,
`options` mediumtext DEFAULT NULL,
`cancelled_at` INTEGER DEFAULT NULL,
`created_at` INTEGER NOT NULL,
`finished_at` INTEGER DEFAULT NULL,
PRIMARY KEY (`id`)
);

CREATE TABLE migrations (
`id` INTEGER PRIMARY KEY AUTOINCREMENT,
`migration` varchar(255) NOT NULL,
`batch` INTEGER NOT NULL
);

CREATE TABLE model_has_permissions (
`permission_id` INTEGER NOT NULL,
`model_type` varchar(255) NOT NULL,
`model_id` INTEGER NOT NULL,
PRIMARY KEY (`permission_id`,`model_id`,`model_type`)
);

CREATE TABLE model_has_roles (
`role_id` INTEGER NOT NULL,
`model_type` varchar(255) NOT NULL,
`model_id` INTEGER NOT NULL,
PRIMARY KEY (`role_id`,`model_id`,`model_type`)
);

CREATE TABLE password_reset_tokens (
`email` varchar(255) NOT NULL,
`token` varchar(255) NOT NULL,
`created_at` timestamp NULL DEFAULT NULL,
PRIMARY KEY (`email`)
);

CREATE TABLE permissions (
`id` INTEGER PRIMARY KEY AUTOINCREMENT,
`name` varchar(255) NOT NULL,
`guard_name` varchar(255) NOT NULL,
`created_at` timestamp NULL DEFAULT NULL,
`updated_at` timestamp NULL DEFAULT NULL
);

CREATE TABLE roles (
`id` INTEGER PRIMARY KEY AUTOINCREMENT,
`name` varchar(255) NOT NULL,
`guard_name` varchar(255) NOT NULL,
`created_at` timestamp NULL DEFAULT NULL,
`updated_at` timestamp NULL DEFAULT NULL
);

CREATE TABLE role_has_permissions (
`permission_id` INTEGER NOT NULL,
`role_id` INTEGER NOT NULL,
PRIMARY KEY (`permission_id`,`role_id`)
);

CREATE TABLE sessions (
`id` varchar(255) NOT NULL,
`user_id` INTEGER DEFAULT NULL,
`ip_address` varchar(45) DEFAULT NULL,
`user_agent` text DEFAULT NULL,
`payload` longtext NOT NULL,
`last_activity` INTEGER NOT NULL,
PRIMARY KEY (`id`)
);

CREATE TABLE sys_logs (
`id` INTEGER PRIMARY KEY AUTOINCREMENT,
`tipo` varchar(50) NOT NULL,
`mensaje` text NOT NULL,
`id_usuario` INTEGER DEFAULT NULL,
`created_at` timestamp NULL DEFAULT NULL,
`updated_at` timestamp NULL DEFAULT NULL
);

CREATE TABLE tb_clientes (
`id_cliente` INTEGER PRIMARY KEY AUTOINCREMENT,
`nombre_cliente` varchar(255) NOT NULL,
`ruc_cliente` varchar(20) NOT NULL,
`estado` INTEGER NOT NULL DEFAULT 1,
`created_at` timestamp NULL DEFAULT NULL,
`updated_at` timestamp NULL DEFAULT NULL
);

CREATE TABLE tb_configuracion (
`id_config` INTEGER NOT NULL DEFAULT 0,
`llave` varchar(50) DEFAULT NULL,
`valor` TEXT DEFAULT NULL,
`updated_at` datetime DEFAULT NULL,
PRIMARY KEY (`id_config`)
);

CREATE TABLE tb_facturas (
`id_factura` INTEGER PRIMARY KEY AUTOINCREMENT,
`id_usuario_creador` INTEGER NOT NULL,
`id_cliente` INTEGER NOT NULL,
`mic_referencia` varchar(255) DEFAULT NULL,
`nro_ingreso` varchar(255) DEFAULT NULL,
`cant_bulto` INTEGER DEFAULT NULL,
`nota` longtext DEFAULT NULL,
`almacenaje_modo_compartido` INTEGER NOT NULL DEFAULT 0,
`fecha_emision` date NOT NULL,
`costo_ing_balanza` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_ing_zofra` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_ing_formato` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_ing_descarga` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_ing_hora_extra` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_ing_tramite` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_ing_tarja` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_ing_almacenaje` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_sal_balanza` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_sal_zofra` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_sal_formato` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_sal_carga` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_sal_hora_extra` decimal(10,2) NOT NULL DEFAULT 0.00,
`costo_sal_tramite` decimal(10,2) NOT NULL DEFAULT 0.00,
`monto_total_calculado` decimal(10,2) NOT NULL DEFAULT 0.00,
`estado_sunat` varchar(50) NOT NULL DEFAULT 'Pendiente',
`estado_sistema` INTEGER NOT NULL DEFAULT 1,
`estado_factura` TEXT DEFAULT 'PENDIENTE',
`deleted_at` timestamp NULL DEFAULT NULL,
`created_at` timestamp NULL DEFAULT NULL,
`updated_at` timestamp NULL DEFAULT NULL
);

CREATE TABLE tb_facturas_almacenaje (
`id_almacenaje` INTEGER PRIMARY KEY AUTOINCREMENT,
`id_factura` INTEGER NOT NULL,
`fecha_inicio` date NOT NULL,
`fecha_fin` date NOT NULL,
`moneda` TEXT NOT NULL DEFAULT 'PEN',
`tipo_cambio` decimal(10,4) NOT NULL DEFAULT 1.0000,
`monto_original` decimal(10,2) NOT NULL,
`monto_base` decimal(10,2) NOT NULL,
`created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
`updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE tb_facturas_pagos (
`id_pago` INTEGER PRIMARY KEY AUTOINCREMENT,
`id_factura` INTEGER NOT NULL,
`monto` decimal(10,2) NOT NULL DEFAULT 0.00,
`fecha` date NOT NULL,
`moneda` varchar(3) NOT NULL DEFAULT 'PEN',
`tipo_cambio` decimal(10,4) NOT NULL DEFAULT 1.0000,
`monto_pen` decimal(10,2) GENERATED ALWAYS AS (case when `moneda` = 'USD' then `monto` * `tipo_cambio` else `monto` end) STORED,
`notas` varchar(255) DEFAULT NULL,
`created_at` timestamp NULL DEFAULT NULL,
`updated_at` timestamp NULL DEFAULT NULL
);

CREATE TABLE tb_facturas_salida (
`id_salida` INTEGER PRIMARY KEY AUTOINCREMENT,
`id_factura` INTEGER NOT NULL,
`nro_salida` varchar(50) DEFAULT NULL,
`costo_sal_balanza` decimal(10,2) DEFAULT 0.00,
`costo_sal_zofra` decimal(10,2) DEFAULT 0.00,
`costo_sal_formato` decimal(10,2) DEFAULT 0.00,
`costo_sal_carga` decimal(10,2) DEFAULT 0.00,
`costo_sal_hora_extra` decimal(10,2) DEFAULT 0.00,
`costo_sal_tramite` decimal(10,2) DEFAULT 0.00,
`subtotal` decimal(10,2) GENERATED ALWAYS AS (`costo_sal_balanza` + `costo_sal_zofra` + `costo_sal_formato` + `costo_sal_carga` + `costo_sal_hora_extra` + `costo_sal_tramite`) STORED,
`created_at` timestamp NULL DEFAULT NULL,
`updated_at` timestamp NULL DEFAULT NULL
);

CREATE TABLE tb_usuarios (
`id_usuario` INTEGER PRIMARY KEY AUTOINCREMENT,
`nombre` varchar(255) NOT NULL,
`email` varchar(255) NOT NULL,
`email_verified_at` timestamp NULL DEFAULT NULL,
`password` varchar(255) NOT NULL,
`remember_token` varchar(100) DEFAULT NULL,
`created_at` timestamp NULL DEFAULT NULL,
`updated_at` timestamp NULL DEFAULT NULL
);