# Matriz de Trazabilidad y Cobertura — Playwright E2E

**Proyecto:** `LOSANDES_FACTURACION`  
**Referencia Git local:** commit `8038545` (rama `main`)  
**Entorno de ejecución:** MariaDB `10.4.32` aislado (`losandes_e2e_test`), servidor PHP `http://127.0.0.1:8015`, Chromium (Chrome del sistema), `workers: 1`.  
**Fuente de resultados:** `docs/evidencias-playwright/ejecucion.json` (`62` aprobadas, `0` fallidas, `0` omitidas, `0` flaky, duración `135.04 s`).

| ID | Módulo | Caso de uso | Actor | Tipo | Prioridad | Archivo de prueba | Estado | Evidencia / Nota |
|---|---|---|---|---|---|---|---|---|
| AUTH-001 | Autenticación | Login correcto como administrador (`@smoke`) | Admin | Positivo | Crítica | `tests/e2e/auth/auth.spec.ts` | Aprobado | Redirige a `/dashboard` |
| AUTH-002 | Autenticación | Rechazo de credenciales incorrectas | No autenticado | Negativo | Crítica | `tests/e2e/auth/auth.spec.ts` | Aprobado | Alerta en `/login` |
| AUTH-003 | Autenticación | Validación de campos obligatorios y correo inválido | No autenticado | Negativo | Alta | `tests/e2e/auth/auth.spec.ts` | Aprobado | Permanece en `/login` |
| AUTH-004 | Autenticación | Redirección de rutas protegidas sin sesión | No autenticado | Seguridad | Crítica | `tests/e2e/auth/auth.spec.ts` | Aprobado | 6 rutas protegidas redirigen a `/login` |
| AUTH-005 | Autenticación | Cierre de sesión invalida el acceso (`@smoke`) | Operador 1 | Positivo | Crítica | `tests/e2e/auth/auth.spec.ts` | Aprobado | Sesión propia aislada; `/facturas` redirige |
| AUTH-006 | Autenticación | Registro de usuario sintético y acceso | Invitado | Positivo | Media | `tests/e2e/auth/auth.spec.ts` | Aprobado | Acceso directo a `/dashboard` |
| AUTH-007 | Autenticación | Recuperación de contraseña accesible y valida correo | Invitado | Negativo | Media | `tests/e2e/auth/auth.spec.ts` | Aprobado | Muestra feedback en `/forgot-password` |
| AUTH-008 | Autenticación | Diferencias de menú por rol (admin vs operador) | Admin / Op 1 | Seguridad | Alta | `tests/e2e/auth/auth.spec.ts` | Aprobado | Solo admin ve Auditoría y Logs |
| DASH-001 | Dashboard | KPIs, hero corporativo y accesos rápidos (`@smoke`) | Admin | Positivo | Alta | `tests/e2e/dashboard/dashboard.spec.ts` | Aprobado | 5 barras históricas y contadores reales |
| DASH-002 | Dashboard | Operador no ve facturas ajenas ni enlaces admin | Operador 1 | Seguridad | Crítica | `tests/e2e/dashboard/dashboard.spec.ts` | Aprobado | Solo muestra `E2E-OP1-001` |
| DASH-003 | Dashboard | Buscador superior redirige a facturas (`sort_by=todos`) | Admin | Positivo | Media | `tests/e2e/dashboard/dashboard.spec.ts` | Aprobado | Encuentra `E2E-ING-003` |
| CLI-001 | Clientes | CRUD completo + desactivar/reactivar + disponibilidad en factura (`@smoke`) | Admin | Integración | Crítica | `tests/e2e/clientes/clientes.spec.ts` | Aprobado | Persistido en MariaDB |
| CLI-002 | Clientes | Rechazo de RUC duplicado | Admin | Negativo | Alta | `tests/e2e/clientes/clientes.spec.ts` | Aprobado | Muestra alerta de validación |
| CLI-003 | Clientes | Validación RUC inválido y razón social vacía | Admin | Negativo | Alta | `tests/e2e/clientes/clientes.spec.ts` | Aprobado | Permanece en `/clientes/create` |
| CLI-004 | Clientes | Búsqueda por nombre y ordenamiento | Admin | Positivo | Media | `tests/e2e/clientes/clientes.spec.ts` | Aprobado | Filtra `PACIFICO` |
| RUC-001 | Consulta RUC | Respuesta válida simulada autocompleta razón social | Admin | Integración (Mock) | Alta | `tests/e2e/clientes/clientes.spec.ts` | Aprobado | `page.route` determinista |
| RUC-002 | Consulta RUC | Error de servicio RUC permite ingreso manual | Admin | Negativo (Mock) | Alta | `tests/e2e/clientes/clientes.spec.ts` | Aprobado | Mantiene continuidad operativa |
| RUC-003 | Consulta RUC | Validación cliente RUC != 11 dígitos | Admin | Límite | Media | `tests/e2e/clientes/clientes.spec.ts` | Aprobado | Mensaje `"11 dígitos"` |
| RUC-004 | Consulta RUC | Backend `/api/ruc` rechaza RUC inválido con 422 | Admin | Negativo | Alta | `tests/e2e/clientes/clientes.spec.ts` | Aprobado | HTTP `422`, `success: false` |
| CMB-001 | Facturación (Combobox) | Búsqueda por nombre/RUC, `↑↓`, `Enter`, `Esc`, limpiar | Admin | Positivo | Crítica | `tests/e2e/facturas/crud-and-costs.spec.ts` | Aprobado | Combobox accesible en formulario |
| CMB-002 | Facturación (Combobox) | Previene guardar sin cliente válido seleccionado | Admin | Negativo | Crítica | `tests/e2e/facturas/crud-and-costs.spec.ts` | Aprobado | Alerta en cliente y bloqueo |
| FAC-001 | Facturación | CRUD + 9 costos de ingreso + recarga + borrado lógico (`@smoke`) | Admin | Integración | Crítica | `tests/e2e/facturas/crud-and-costs.spec.ts` | Aprobado | `250.00 -> 270.00`, borrado lógico verificado |
| FAC-002 | Facturación | Subtotal tarjeta ingreso no debe sumar salidas | Admin | Negativo / Precisión | Media | `tests/e2e/facturas/crud-and-costs.spec.ts` | Aprobado | Muestra `S/ 100.00` (HALL-002 corregido) |
| SAL-001 | Salidas | Múltiples salidas (8 conceptos), edición y eliminación parcial (`@smoke`) | Admin | Positivo | Crítica | `tests/e2e/facturas/salidas-almacenaje-pagos.spec.ts` | Aprobado | `210.00 -> 170.00` |
| SAL-002 | Salidas | Visualización de factura histórica legacy | Admin | Regresión | Alta | `tests/e2e/facturas/salidas-almacenaje-pagos.spec.ts` | Aprobado | Muestra campos `(registro anterior)` |
| ALM-001 | Almacenaje | Períodos tradicionales y cálculo USD→PEN | Admin | Positivo | Crítica | `tests/e2e/facturas/salidas-almacenaje-pagos.spec.ts` | Aprobado | 3 períodos, excluye 3.°, total `700.00` PEN (HALL-001 corregido) |
| ALM-002 | Almacenaje | Modo inicio compartido y fechas invertidas | Admin | Límite / Negativo | Alta | `tests/e2e/facturas/salidas-almacenaje-pagos.spec.ts` | Aprobado | Inicio compartido `30/01/2026` (HALL-001 corregido) |
| PAG-001 | Pagos y estados | Pagos parciales PEN/USD, saldo y transición `ADEUDADO → CANCELADO` | Admin | Positivo | Crítica | `tests/e2e/facturas/salidas-almacenaje-pagos.spec.ts` | Aprobado | `500.00 - 190.00 = 310.00 -> 0.00` |
| EST-001 | Pagos y estados | Override manual y retorno a automático | Admin | Positivo | Alta | `tests/e2e/facturas/salidas-almacenaje-pagos.spec.ts` | Aprobado | `PAGADO (Manual) -> PENDIENTE (Automático)` |
| FLT-001 | Filtros | Búsqueda general (`todos`) + RUC + comodines `%_` (`@smoke`) | Admin | Positivo / Seguridad | Crítica | `tests/e2e/facturas/filters.spec.ts` | Aprobado | Escapado `ESCAPE '!'` operativo |
| FLT-002 | Filtros | Combobox de cliente en filtro y persistencia URL | Admin | Positivo | Crítica | `tests/e2e/facturas/filters.spec.ts` | Aprobado | Mantiene nombre e ID en URL |
| FLT-003 | Filtros | Búsqueda parcial `nro_ingreso` y `mic_referencia` | Admin | Positivo | Alta | `tests/e2e/facturas/filters.spec.ts` | Aprobado | Coincidencias exactas/parciales |
| FLT-004 | Filtros | Filtro por `estado_factura` | Admin | Positivo | Alta | `tests/e2e/facturas/filters.spec.ts` | Aprobado | Solo devuelve `ADEUDADO` |
| FLT-005 | Filtros | Rango de fechas y rechazo de rango invertido | Admin | Límite / Negativo | Alta | `tests/e2e/facturas/filters.spec.ts` | Aprobado | Muestra error de validación |
| FLT-006 | Filtros | `updated_at` oculta inputs y `Limpiar` resetea | Admin | Positivo | Media | `tests/e2e/facturas/filters.spec.ts` | Aprobado | Sin huecos de layout |
| FLT-007 | Filtros | Cambio rápido entre tipos sin solapamiento | Admin | UX / Regresión | Media | `tests/e2e/facturas/filters.spec.ts` | Aprobado | Solo un bloque visible |
| FLT-008 | Filtros | Aislamiento por propietario en filtros | Admin | Seguridad | Crítica | `tests/e2e/facturas/filters.spec.ts` | Aprobado | No expone `E2E-OP2-001` |
| BLK-001 | Operaciones masivas | Selección, deshabilitado vacío, cambio estado lote, cancelar | Admin | Positivo | Alta | `tests/e2e/facturas/bulk-and-drafts.spec.ts` | Aprobado | Actualiza 2 facturas a `CANCELADO` |
| DRF-001 | Borradores | Guardado local, aviso, recuperación y descarte | Admin | Positivo | Alta | `tests/e2e/facturas/bulk-and-drafts.spec.ts` | Aprobado | Persiste en `localStorage` |
| DRF-002 | Borradores | Eliminación automática del borrador tras guardar | Admin | Positivo | Media | `tests/e2e/facturas/bulk-and-drafts.spec.ts` | Aprobado | Sin aviso tras volver a crear |
| PDF-001 | PDF | PDF individual A4 PEN válido y legible (`@smoke`) | Admin | Positivo | Crítica | `tests/e2e/pdf/pdf.spec.ts` | Aprobado | `pdf/e2e-individual-pen.pdf` (1 pág.) |
| PDF-002 | PDF | PDF individual A4 con almacenaje USD | Admin | Positivo | Crítica | `tests/e2e/pdf/pdf.spec.ts` | Aprobado | `pdf/e2e-individual-usd.pdf` |
| PDF-003 | PDF | PDF múltiple (4 en 1 hoja A4 y 5 en 2 hojas) | Admin | Positivo | Alta | `tests/e2e/pdf/pdf.spec.ts` | Aprobado | `pdf/e2e-multiple-*.pdf` |
| PDF-004 | PDF | Bloqueo de PDF ajeno (403) | Operador 1 | Seguridad | Crítica | `tests/e2e/pdf/pdf.spec.ts` | Aprobado | HTTP `403` |
| AUD-001 | Auditoría V05 | Consulta, filtro por tipo y despliegue de detalles (`@smoke`) | Admin | Positivo | Crítica | `tests/e2e/auditoria/auditoria.spec.ts` | Aprobado | Eventos y `<details>` visibles |
| AUD-002 | Auditoría V05 | Operador sin `ROL_ADMIN` recibe 403 | Operador 1 | Seguridad | Crítica | `tests/e2e/auditoria/auditoria.spec.ts` | Aprobado | HTTP `403` |
| AUD-003 | Auditoría V05 | Selector desplegable filtrable encuentra factura | Admin | Positivo | Alta | `tests/e2e/auditoria/auditoria.spec.ts` | Aprobado | Filtra `id_factura` en URL |
| AUD-004 | Auditoría V05 | Edición con motivo persiste detalle campo a campo y eliminación | Admin | Integración | Crítica | `tests/e2e/auditoria/auditoria.spec.ts` | Aprobado | Detalle `montacarga` y `Eliminación` |
| AUD-005 | Auditoría V05 | Guardar sin cambios no genera evento duplicado | Admin | Negativo / Límite | Alta | `tests/e2e/auditoria/auditoria.spec.ts` | Aprobado | 0 eventos `Actualización` |
| LOG-001 | Logs | Consulta, filtro y ausencia de credenciales (`@smoke`) | Admin | Positivo / Seguridad | Alta | `tests/e2e/logs/logs.spec.ts` | Aprobado | Sin claves ni hashes `$2y$` |
| LOG-002 | Logs | Operador sin `ROL_ADMIN` recibe 403 | Operador 1 | Seguridad | Alta | `tests/e2e/logs/logs.spec.ts` | Aprobado | HTTP `403` |
| PRF-001 | Perfil | Actualizar nombre, cambiar clave, re-login y borrar cuenta | Sintético | Integración | Alta | `tests/e2e/perfil/perfil.spec.ts` | Aprobado | Ciclo completo en cuenta desechable |
| SEC-001 | Seguridad | IDOR show/edit/pdf/delete/bulk entre usuarios (`@smoke`) | Operador 1 | Seguridad | Crítica | `tests/e2e/security/security.spec.ts` | Aprobado | 403 y `bulk updated: 0` (ver HALL-007) |
| SEC-002 | Seguridad | Rechazo de `id_salida` de otra factura | Operador 1 | Seguridad | Crítica | `tests/e2e/security/security.spec.ts` | Aprobado | HTTP `422` |
| SEC-003 | Seguridad | Recálculo servidor ignora `monto_total_calculado` manipulado | Operador 1 | Seguridad | Crítica | `tests/e2e/security/security.spec.ts` | Aprobado | Persiste `50.00`, no `0.01` |
| SEC-004 | Seguridad | Escape XSS en `nota` y `nro_ingreso` | Admin | Seguridad | Crítica | `tests/e2e/security/security.spec.ts` | Aprobado | Script mostrado como texto |
| SEC-005 | Seguridad | Protección CSRF rechaza POST sin token | No autenticado | Seguridad | Crítica | `tests/e2e/security/security.spec.ts` | Aprobado | HTTP `419`/`302` |
| INT-001 | Integración | Flujo A: Cliente → Factura completa → PDF → Auditoría (`@smoke`) | Admin | Integración | Crítica | `tests/e2e/integration/flows.spec.ts` | Aprobado | Cliente→Factura→PDF→Auditoría completo (HALL-001 corregido) |
| INT-002 | Integración | Flujo F: Concurrencia optimista (`_version`) entre 2 contextos | Admin | Concurrencia | Crítica | `tests/e2e/integration/flows.spec.ts` | Aprobado | Rechaza versión obsoleta, preserva CTX1 |
| RSP-desktop | Responsive | Sin errores JS/red, sin overflow, tema oscuro (1440×900) | Admin | Responsive | Alta | `tests/e2e/responsive/responsive.spec.ts` | Aprobado | 3 capturas en `responsive/` |
| RSP-tablet | Responsive | Sin errores JS/red, sin overflow (820×1180) | Admin | Responsive | Alta | `tests/e2e/responsive/responsive.spec.ts` | Aprobado | 2 capturas en `responsive/` |
| RSP-mobile | Responsive | Sin errores JS/red, menú móvil, combobox (390×844) | Admin | Responsive | Alta | `tests/e2e/responsive/responsive.spec.ts` | Aprobado | 2 capturas en `responsive/` |
| SUNAT-EXCL | SUNAT (Excluido) | Facturación electrónica / envío tributario real | — | Exclusión | — | — | **Excluido** | Fuera de alcance por decisión expresa |
