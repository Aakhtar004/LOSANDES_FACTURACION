Procesado hasta línea 2336 de 2336

# CONTEXT_STATE — reconstrucción documental, proyecto LOSANDES_FACTURACION

> Fuente única examinada en esta fase: `conversacion2.md` adjunto (2 336 líneas lógicas; 2 335 saltos de línea, última línea sin salto final). El historial reproduce acciones y respuestas de otro agente, no constituye verificación independiente del repositorio. El proyecto y su `CONTEXT_STATE.md` original **no han sido adjuntados**. Por tanto, ✅/🟡/❌ describen estados **reportados históricamente**; toda constatación del código actual queda ⚪ **POR VERIFICAR**. Sin edición de código, Git ni base de datos en esta reconstrucción.

## Registro incremental 1 — líneas 1–350

### Propósito y tecnología conocidos
- Sistema existente de facturación **LOSANDES_FACTURACION**, en carpeta histórica `D:\PY_LOSANDES_FACTURACION\sistema-facturacion_v3\sistema-facturacion`, con integración visual/funcional **V03** basada en un HTML de demostración, Laravel/PHP, Blade, JavaScript, MySQL y documentos PDF.
- Backend: servicios, controladores, modelos Eloquent y Form Requests; frontend: vistas Blade y recursos JavaScript/CSS; persistencia MySQL. **Versiones exactas, dependencias y esquema: POR VERIFICAR en los bloques siguientes y, posteriormente, contra el proyecto real.**
- `CONTEXT_STATE.md`: memoria original que el asistente previo habría leído; `IMPLEMENTACION_V03.md`: documento de implementación; `README.md`: documentación general. Sus contenidos **no aparecen reproducidos íntegramente** en este historial.

### Rutas de interés citadas
- `routes/web.php`: rutas web.
- `app/Services/FacturaService.php`: reglas/transacciones de facturación.
- `app/Http/Requests/StoreFacturaRequest.php`: validación de entrada.
- `app/Models/Factura.php`, `app/Models/FacturaSalida.php`: modelos de facturas/salidas.
- `app/Http/Controllers/FacturaController.php`, `app/Http/Controllers/SunatController.php`: controladores.
- `app/Console/Commands/EnviarFacturasPendientes.php`: comando de envíos pendientes.
- `database/migrations/2026_10_23_000001_add_costos_v03.php`: migración V03, con dependencia de columna generada MySQL.
- `database/schema.sql`: esquema; `database/backups/README.md`: advertencia del respaldo SQL sensible; `tests/smoke_v03.php`: pruebas rápidas declaradas.
- `composer.json`, `package.json`: manifiestos de dependencias.

### Diagnóstico y controles reportados
- La inspección histórica observó rama `main`, solo dos commits y cambios locales importantes no confirmados (conteos todavía no detallados en este tramo). **Estado Git actual: POR VERIFICAR.**
- La migración V03 habría generado SQL con `php artisan migrate --pretend`; no se probó contra una copia MySQL. Evitar aplicarla directamente en base real.
- Se reportaron comprobaciones no destructivas: `php -l` para archivos centrales; `php tests\\smoke_v03.php`; `php artisan route:list --except-vendor`; `npm run build`; `php artisan view:cache`; `git diff --check`. Se declaró que pasaron, sin registro de salida cruda completa en el archivo.
- `php artisan test --no-ansi` falló cuando faltaban dependencias de PHPUnit. No confundir compilación/smoke con funcionamiento integral.
- ❌ Riesgo reportado: `database/backups/dbfacturacion2.sql` rastreado por Git y con datos sensibles; no reproducir secretos, modificar respaldos ni reescribir historial sin autorización.
- 🟡 El controlador/comando SUNAT se consideró incompleto/simulado en la primera inspección; **no establecerlo como prioridad ni proponer tocarlo sin releer las instrucciones posteriores del usuario**.

### Convenciones y prohibiciones iniciales
- No reiniciar ni reestructurar el proyecto; conservar reglas de negocio, datos, autenticación, roles/permisos, integridad monetaria, trazabilidad y PDFs.
- HTML V03 como referencia visual/funcional cuando esté disponible; no sustituir funcionalidades con datos ficticios; justificar cambios en rutas, campos y comportamientos.
- No reset Git, no migraciones ni limpieza destructiva, no exponer credenciales ni respaldos, no commits/pushes, no modificar producción sin autorización; validar frontend/backend/MySQL de forma integrada.
- Estado de los archivos de código mencionados: 🟡 integración V03 reportada como extensa pero sin pruebas E2E; estado exacto por archivo: **POR VERIFICAR**.

### Pendiente derivado de este tramo
- Continuar lectura exacta en línea **351**; identificar versiones, resultado de diagnóstico, decisiones y tarea final real en tramos posteriores.

## Registro incremental 2 — líneas 351–700

### Stack y despliegue: precisión añadida
- **Laravel 12**, requisito **PHP 8.2+**, **MySQL**, **Blade**, **Alpine.js**, **Vite**, **DomPDF**, **Spatie Permission**, **Laravel Auditing**, **Sabre XML**. Versiones exactas de paquetes todavía **POR VERIFICAR**.
- Ambiente de operación indicado expresamente por el propietario: datos procedentes del archivo SQL, levantados en **MySQL** y administrados/accedidos mediante **Laragon**. No usar la base real para pruebas destructivas.
- Git remoto reportado: `Aakhtar004/LOSANDES_FACTURACION`, rama `main`, commit `d0c9a99` al diagnóstico histórico, 56 archivos modificados y 23 rutas no rastreadas. Reportes fechados en el diálogo; **no presumir que persisten hoy**.

### Alcance V03 y archivos complementarios
- Segunda ronda V03 reportada: layouts y vistas Blade, costos de rampa y montacarga, **múltiples salidas**, almacenajes **PEN/USD**, pagos/saldos, auditoría de administradores, PDFs individual **A4** y múltiple (**4 comprobantes/hoja**), borradores locales, validaciones por propietario/cliente, edición concurrente mediante `updated_at`, migración y SQLs manuales.
- Nuevos nombres de referencia: `LOSANDES_FACTURACION_DEMO_V03_STICKY.html` (maqueta de referencia), `resources/css/app.css`, `resources/js/app.js`, `resources/js/factura-calculator.js`, `resources/views/facturas/formulario-factura.blade.php`, `resources/views/dashboard.blade.php`, `database/migrations/2026_10_23_000001_add_costos_v03.php`, `database/2026_10_23_front_v03.sql`, `database/2026_10_23_front_v03_rollback.sql` (ubicación exacta de los dos scripts SQL **POR VERIFICAR**), `database/schema.sql`.
- ✅ (histórico, comprobación limitada): `php tests\\smoke_v03.php` devolvió `Smoke V03 OK`; 45 rutas, compilación Vite/Blade, `php -l`, `git diff --check` y `migrate --pretend` pasaron.
- 🟡 V03 integral: HTTP autenticado, permisos reales, concurrencia multiusuario, persistencia MySQL, PDFs reales, responsive, caracteres UTF-8 y regresiones con datos históricos permanecían sin verificación. **No describir la migración como aplicada** por pasar `--pretend`.
- ❌ (histórico) Suite PHPUnit inicialmente no disponible; se investigará después en el historial.

### Decisiones de seguridad y alcance explícitas del propietario
- **SUNAT FUERA DE ALCANCE PERMANENTE**: el propietario ordenó «obvialo por completo siempre»; puede quedar comentada su implementación; no invertir trabajo en ella ni proponerla entre prioridades.
- Respaldo sensible: GitHub remoto declarado **privado** por búsqueda histórica, pero dump `database/backups/dbfacturacion2.sql` incluido en commit `d0c9a99`; se reporta que contiene usuarios, hashes, tokens y auditoría. No exponer contenido.
- El propietario aprobó **solo prevención local**, no borrar dump del árbol ni purgar Git. El otro agente informó que editaría `.gitignore` para ignorar nuevos dumps `/database/backups/*.sql`, preservando el dump existente y sin tocar MySQL; resultado y pruebas de esto aparecen en el siguiente bloque.
- Plan anterior de diagnóstico: resolver exposición, restituir PHPUnit, validar migración en MySQL aislado, testear facturación HTTP, frontend y PDFs. **Prioridades pueden cambiar con solicitudes posteriores del historial**.

### Incertidumbre sin proyecto adjunto
- ✅/🟡/❌ aquí se basan en comprobaciones *reportadas por Copilot*, no realizadas por este agente; código, archivos y git actuales ⚪ **POR VERIFICAR**.
- Continuar lectura sin omisiones en línea **701**.

## Registro incremental 3 — líneas 701–1050

### Prevención P0 aplicada por el agente anterior
- ✅ **Reportado**: `.gitignore` actualizado con `/database/backups/*.sql` (regla en línea 27 en aquel checkout), `git check-ignore -v --no-index database\\backups\\nuevo-respaldo.sql` positivo, `git diff --check` positivo. Ningún commit, push, migración, eliminación ni cambio MySQL.
- Respaldo original **continúa rastreado** pese al ignore (no desindexado), presente históricamente en commit `d0c9a998cb68d033dff32baceba1f03556f4f74d`; remoto privado en el momento de la comprobación. ⚪ Visibilidad y estado presentes **POR VERIFICAR**.
- Pendientes de seguridad: estrategia autorizada para eventual purga histórica, coordinación de clones, y evaluación de rotación de secretos. **No ejecutar** sin nueva autorización.

### Entorno exacto reportado en diagnóstico posterior
- Windows/Laragon; **PHP 8.2.12**, **Composer 2.8.9**, **Laravel 12.48.1**, **Node.js 22.16.0**, **npm 11.6.0**, **PHPUnit 11.5.49** tras recuperación; PDO MySQL y SQLite activos; Vite disponible.
- `composer.lock` **🟡 desincronizado** con `composer.json`, pero `composer install --no-interaction --prefer-dist --no-progress --no-scripts` fue exitoso y restauró 36 paquetes **sin actualizar versiones** ni manifiestos. `composer check-platform-reqs` pasó. Binario instalado en `vendor/phpunit/phpunit/phpunit` o `vendor/bin/phpunit` bajo checkout anterior.
- `.env` de desarrollo apuntaba a `DB_CONNECTION=mysql`, `DB_HOST=localhost`, `DB_DATABASE=db_facturacion2` (credenciales omitidas); **nunca utilizarla para tests destructivos**.
- `phpunit.xml` configura `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`; `tests/TestCase.php` tenía guardia explícita que aborta si no es SQLite en memoria.
- PHPUnit ejecutado directamente: `php vendor\\phpunit\\phpunit\\phpunit --configuration phpunit.xml --testdox --colors=never`, con **25 tests, 23 éxitos, 2 errores** (detalle continúa). `php tests\\smoke_v03.php` pasó y `php artisan about --no-ansi` inicializó con variables de prueba explícitas; 45 rutas registradas.

### Defecto confirmado históricamente y nuevas rutas
- ❌ `tests/Feature/Auth/EmailVerificationTest.php`: `test_email_can_be_verified` y `test_email_is_not_verified_with_invalid_hash` fallaron por falta de parámetro `id` en `verification.verify`: en modelo `app/Models/Usuario.php` la clave primaria es `id_usuario`, pero los tests usan `$user->id` (nulo). `routes/auth.php` y `app/Http/Controllers/Auth/RegisteredUserController.php` involucrados; **error no corregido en el diagnóstico**.
- `resources/views/facturas/pdf.blade.php`: comprobante individual; `resources/views/facturas/pdf-multiple.blade.php`: impresión conjunta; `resources/views/auditoria/index.blade.php`: auditoría visual; `phpunit.xml`, `tests/TestCase.php`, `.env.example`, `config/database.php`, `composer.lock`: configuración/testing.
- 🟡 Pruebas Feature V03 escasas o ausentes: faltaban cobertura HTTP de facturas, pagos, auditoría, permisos, documentos PDF, borradores, concurrencia y navegador. No interpretar el smoke aislado como certificación E2E.
- `CONTEXT_STATE.md` original fue actualizado históricamente tras el diagnóstico, pero su texto íntegro NO está adjunto: estado fuente original **POR VERIFICAR**.

### Restricciones reiteradas
- Excluir SUNAT; no cambiar MySQL/Laragon ni ejecutar migraciones sobre datos reales; no tocar dump ni historial Git; no commits/pushes; no introducir datos de prueba en base real; durante diagnóstico no corregir código.
- Continuar lectura secuencial en línea **1051**.

## Registro incremental 4 — líneas 1051–1400

### Resultado consolidado del diagnóstico previo (evidencia histórica)
- PHPUnit **25 tests / 57 aserciones / 23 correctos / 2 errores**. Defecto de `tests/Feature/Auth/EmailVerificationTest.php`: URL `verification.verify` usa indebidamente `$user->id` en vez de clave de `Usuario` (`id_usuario`).
- ✅ Smoke V03 verificaba de forma **aislada** cálculo base, rampa/montacarga, USD→PEN, estado `ADEUDADO`, auditoría y render parcial de almacenaje USD en PDF. ⚪ Flujos HTTP integrales y MySQL seguían sin verificar.
- 🟡 Cobertura pendiente: múltiple salida real, pagos, autorización rol propietario/`ROL_ADMIN`, migración MySQL, PDFs binarios/paginación, navegador y datos históricos. Defecto `composer.lock` desincronizado.
- El propietario **autorizó** posteriormente corregir tests y ampliar cobertura V03 sin cambiar comportamiento de producción, UI, BD real, SUNAT, historial Git ni dependencias. Este permiso de la conversación antigua NO se interpreta como autorización actual para implementar durante la reconstrucción.

### Corrección y nuevas pruebas (avance reportado)
- ✅ (histórico): `tests/Feature/Auth/EmailVerificationTest.php` reemplazó `$user->id` por **`$user->getKey()`**, evitando cambiar el modelo y manteniendo la clave configurada; 3/3 pruebas focalizadas de verificación de correo pasaron.
- Nuevo archivo `tests/Feature/FacturaV03Test.php`: suite Feature de facturas/autorización en **SQLite `:memory:`**, creada con fixtures del proyecto en vez de `RefreshDatabase`; el harness carga `tests/Fixtures/schema.sqlite.sql` y aplica V03 específicamente.
- La primera ejecución focalizada reportó 4/5 tests V03 correctos; fallo en prueba de concurrencia causado por resolución temporal `updated_at` (mismo segundo SQLite). Se ajustó el **fixture de test** para imponer versión posterior, sin modificar producción.
- ✅ (histórico) Suite focalizada después del ajuste: **8 tests / 34 aserciones** (verificación correo + nueva V03) correctos. Se solicitó corrida completa, resultado se leerá en bloque posterior.

### Más archivos/referencias estructurales
- `database/factories/FacturaFactory.php`, `database/factories/UserFactory.php`, `database/factories/ClienteFactory.php`: fábricas de tests.
- `tests/Fixtures/schema.sqlite.sql`: esquema de pruebas SQLite custom.
- `app/Models/FacturaPago.php`, `app/Models/FacturaAlmacenaje.php`, `app/Models/FacturaAuditoria.php`, `app/Models/Cliente.php`: entidades de dominio.
- `app/Http/Controllers/AuditoriaController.php`: auditoría restringida por rol (a verificar HTTP).
- `config/permission.php` no encontrado en intento de lectura del checkout histórico; **no asumir su existencia**.

### Decisiones técnicas importantes
- Preferencia: modificar pruebas cuando falla una **suposición de ellas**, no el modelo o mecanismo de autenticación; prevenir falsos positivos por `updated_at` SQLite; garantizar aislamiento; `getKey()` idiomático de Eloquent.
- Evitar `RefreshDatabase` cuando las pruebas dependen del esquema SQLite propio; verificar implicaciones de datos/factories antes de introducir pruebas.
- Siguientes evidencias por recuperar desde línea **1401**; no se ha leído más allá al finalizar esta actualización.

## Registro incremental 5 — líneas 1401–1750

### Suite V03 ampliada: cierre histórico
- ✅ **Reportado y acotado a SQLite aislado**: `OK (30 tests, 90 assertions)` tras corregir los tests; suite focalizada **8 tests/34 assertions** y `FacturaV03Test` **5 tests/30 assertions**, smoke `Smoke V03 OK`, `php -l` y `git diff --check` correctos.
- Pruebas nuevas cubren por HTTP creación, lectura y edición de facturas; ingresos, **dos salidas**, almacenaje USD, pagos PEN, rampa/montacarga, cálculos y conversión, estados `ADEUDADO`/`PAGADO`, auditoría creación/edición, propietario, `ROL_ADMIN` y rechazo de versión obsoleta. No se alteraron fuentes de producción ni base real según el informe.
- Cambios de esa fase: ✅ `tests/Feature/Auth/EmailVerificationTest.php` (corrige `getKey()`); ✅ `tests/Feature/FacturaV03Test.php` (suite nueva); `CONTEXT_STATE.md` (memoria). Todos los estados son **reportados históricamente** y su persistencia física actual es ⚪ POR VERIFICAR.
- 🟡 Cobertura incompleta: rollback ante excepción interna, validaciones límite, DomPDF real y 4/hoja, borradores `localStorage`, navegador/responsive, MySQL y datos históricos.

### Nueva solicitud del propietario: esquema SQL integral V03
- Objetivo pasa de solo probar migración a **conciliar base de datos integralmente**: `database/schema.sql`, migraciones, modelos y fixtures de SQLite para soportar **instalación desde cero** y **actualización no destructiva** desde una versión anterior.
- Archivos que deben auditarse: `database/schema.sql`, `database/migrations/`, `tests/Fixtures/schema.sqlite.sql`, `database/seeders/`, `database/factories/`, modelos Eloquent, controllers/requests/services, `config/facturacion.php` y las reglas de monetización/persistencia.
- Requerimientos SQL expresos: relaciones y tablas de ingresos, almacenajes, múltiples salidas, pagos, costos rampa/montacarga, estados, auditoría, clientes, usuarios, roles/permisos, PK/FK, índices, restricciones, columnas generadas, DECIMAL y defaults; seeders solo para configuración indispensable, **sin registros ficticios en real**.
- Separación exigida de artefactos: **esquema completo limpio**, **migraciones Laravel incrementales**, **SQL de actualización manual**, **semillas obligatorias**, con orden y control de versiones para no aplicar dos veces columnas/tablas.
- No editar migraciones que pudieran haberse aplicado; crear nuevas si fuera necesario; no pérdidas/duplicaciones; preservar datos históricos; documentar limitaciones `down()`.
- Autorización histórica limitada para crear/eliminar **solo BD MySQL temporal aislada** y pruebas con datos sintéticos; conservar `db_facturacion2` y respaldos sin cambios. Validaciones solicitadas: instalación limpia, upgrade representativo, columnas generadas, FKs, persistencia, reversión segura, 30 PHPUnit y smoke.
- Persisten reglas USD→PEN, PDF almacenaje USD separado, estados, cálculos, auditoría y compatibilidad histórica. Sin modificaciones de fórmulas/roles sin defecto demostrado.

### Prioridades provisionales en ese momento
1. Alinear modelo físico con código y documentar instalación/upgrade separados.
2. Validación MySQL aislado y tests de compatibilidad.
3. PDF/visual/E2E; `composer.lock` desincronizado; riesgos del dump.
4. **SUNAT permanentemente excluido**.

La petición del usuario continúa más allá del corte; seguir lectura en línea **1751** antes de considerar su alcance completo.

## Registro incremental 6 — líneas 1751–2100

### Entrega de esquema V03 documentada por Copilot
- La solicitud de esquema integral confirmó autorización **histórica** para editar exclusivamente scripts/migraciones y pruebas aisladas; sin modificaciones a base real, frontend, SUNAT, dump, Git ni datos históricos. Estado físico actual **POR VERIFICAR**.
- **MySQL aislado no disponible**: no se detectó servidor Laragon ejecutándose, cliente `mysql` fuera del PATH; existía binario XAMPP, pero sin servidor. Por eso **no se probó la importación ni el upgrade en MySQL** y no debe declararse probado.
- Diferencias detectadas en `database/schema.sql`: faltaban ingreso `costo_ing_rampa`, `costo_ing_montacarga`; salida `costo_sal_rampa`, `costo_sal_montacarga`; columna subtotal generado sin dichos costos; `estado_manual`; `tb_facturas_auditoria`; configuración previa con `id_config` default 0 y `valor` enum de 1/0.
- Otra discrepancia grave: `database/migrations/2026_02_25_153850_create_tb_facturas_almacenaje_table.php` creaba tabla legacy con `id` y timestamps, mientras modelo esperaba `id_almacenaje`, relación con factura, períodos, moneda, cambio y montos. Además **no existe cadena completa de migraciones Laravel para construir esquema desde cero**.

### Archivos y estados reportados
- ✅ **Reportado modificado**: `database/schema.sql` quedó como instalación nueva con costos completos, `estado_manual`, subtotal generado corregido, auditoría con índices/FK, `tb_configuracion` con id autoincremental, llave única y valor textual.
- ✅ **Reportado creado**: `database/migrations/2026_10_24_000001_reconcile_legacy_schema.php` reconciliación idempotente: crea almacenaje completa si falta; identifica estructura legacy; **solo reemplaza tabla legacy si está vacía**; si contiene datos aborta con excepción; verifica columnas V03 y asegura auditoría. Nunca borra filas existentes deliberadamente.
- ✅ **Reportado creado**: `database/sql/2026_10_24_v03_columns.sql` actualización manual con detección individual de columnas y tabla auditoría; **no repara tabla legacy de almacenaje con datos**; no combinar indiscriminadamente con migraciones equivalentes.
- ✅ **Reportado modificados**: `IMPLEMENTACION_V03.md` y `CONTEXT_STATE.md` con pasos, cambios y limitaciones. ⚪ Ubicación física y exactitud del SQL actual por verificar sin repo.
- ✅ **Reportado conservado adrede**: `tests/Fixtures/schema.sqlite.sql` legacy controlado; `tests/TestCase.php` aplica migración V03 para comparar esquemas; no alterar fixtures sin motivo.
- No se modificaron migraciones antiguas como `2026_08_15_000001_add_almacenaje_modo_compartido_to_tb_facturas_table.php` y `2026_08_15_000002_add_nota_to_tb_facturas_table.php`.

### Pruebas reportadas tras estos cambios
- ✅ PHP lint de migración de reconciliación y V03, **PHPUnit 30/30 con 92 aserciones** (aumentaron de 90), smoke `Smoke V03 OK` y `git diff --check`.
- ✅ SQLite temporal: reconciliación sobre fixture normal; reparación de tabla legacy **vacía**; protección de tabla legacy **con filas** (lanza RuntimeException), verificación estática tokens de esquema.
- ⚪ Compatibilidad MySQL 8 real, columna generada, FK, SQL import, rollback y datos históricos **SIN EJECUCIÓN**.

### Procedimientos documentados (no ejecutados aquí)
- **Instalación limpia MySQL**: BD vacía, importar `database/schema.sql`, semilla exclusiva `php artisan db:seed --class=ConfiguracionSeeder` (único ajuste `graphperu_activo=1`), `php artisan optimize:clear`, `npm ci`, `npm run build`, `php artisan view:cache`.
- `DatabaseSeeder` permite datos demo en `local`, **evitar ejecutarlo en producción**. No crear clientes, facturas, pagos, usuarios ni credenciales reales mediante schema final.
- **NO ejecutar `php artisan migrate` indiscriminadamente después de importar `schema.sql`**, pues migraciones base incompletas pueden duplicar tablas. Para actualización legacy: respaldo/copia aislada, revisar `migrations` y esquema real, aplicar V03 según correspondencia y reconciliación, o SQL manual de columnas en forma alternativa.
- Limitaciones importantes: semilla `graphperu_activo=1` está documentada como imprescindible sin justificación técnica textual completa; requerimiento efectivo ⚪ POR VERIFICAR.

### Pendientes que sobreviven
- Demostrar instalación y actualización MySQL en base descartable, reversión aplicable y conservación de registros; comparar la verdadera BD Laragon sin alterar datos.
- Validar stack Laravel/Blade/HTML y PDFs E2E, corregir lock Composer y controlar riesgo del dump.
- La última solicitud del usuario y último paso del agente **todavía no se conocen**; continuar en línea **2101**.

## Registro incremental 7 — líneas 2101–2336 (FIN DEL ARCHIVO)

### Cierre de actualización de esquema previamente reportada
- El otro agente reiteró: ✅ PHPUnit **30 tests / 92 aserciones**, smoke V03, lint, reconciliación SQLite, arreglo de tabla legacy **vacía**, abortar cuando legacy tiene filas, tokens schema, `git diff --check`. **No** ejecutó validaciones MySQL durante esta entrega previa.
- 🟡 Migraciones Laravel y `database/schema.sql` conforman dos mecanismos de instalación **no acumulables**: la migración V03 original no es idempotente sobre tablas importadas desde schema final, y la tabla legacy de almacenaje con datos requiere tratamiento diseñado caso por caso. Los tipos `GENERATED STORED`, índices/FK y rollback MySQL seguían sin validarse.

### ÚLTIMA SOLICITUD EXACTA DEL PROPIETARIO (líneas 2200–2294, aproximadamente)
- **Preparar una base MySQL temporal V03 separada de `db_facturacion2`, con instancia Laravel y usuarios/datos sintéticos, sin alterar `.env` principal.**
- **Detenerse y avisar al propietario CUANDO realmente esté lista** para que él mismo pruebe en navegador autenticación, roles, dashboard, clientes, facturas, ingresos, salidas, almacenaje, pagos, rampa/montacarga, cálculos/estados, auditoría, PDFs, UI V03 y persistencia tras refrescar.
- Solo después de verificar separación, schema, conexión y acceso de prueba, entregar nombre de BD temporal, host/puerto, usuario, mecanismo seguro de credenciales (nunca incrustarlas en comandos reportados), configuración aislada, inicio/URL, usuarios de prueba y restauración de conexión original.
- **No cambiar `.env` original**, no tocar `db_facturacion2`, no borrar base temporal sin permiso. Después de que el propietario reporte resultados, analizar y corregir con autorización. Mantener intacta producción y conservar el entorno temporal hasta autorización de eliminación.

### ÚLTIMA ACTIVIDAD REALMENTE REGISTRADA DEL AGENTE (líneas 2296–2336)
1. Leyó `.env` y comienzo de `database/schema.sql`; revisó procesos/puertos/MySQL.
2. Reportó haber detectado **MySQL Laragon 8.4.3 activo en `localhost:3306`**, binario en `D:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe`.
3. Intentó crear BD **`losandes_v03_manual_20261024`** y usuario dedicado **`losandes_v03`** para host `127.0.0.1`, con permisos limitados a esa BD. Los comandos contenían una contraseña temporal **en claro en el historial**; deliberadamente NO se conserva ni repite en esta memoria. Tratarla como comprometida y regenerarla antes de reutilizar la cuenta.
4. Intentó importar `database/schema.sql` a esa BD por cliente MySQL; la herramienta notificó **`Tool execution failed with exit code 1`** (línea 2330). **❌ Importación NO confirmada / error pendiente de diagnóstico.**
5. Intentó verificar `SHOW GRANTS` y `SHOW DATABASES LIKE`; luego reintentó SQL de creación/asignación de privilegios (línea 2334). **No hay resultado visible** que confirme creación, grants o esquema aplicado.
6. **Última instrucción ejecutada visible (línea 2336):** comando `SHOW DATABASES LIKE ...` desde el cliente MySQL, pero **la propia línea queda truncada en el archivo antes de cerrar la sentencia**. No aparece salida de este comando ni un mensaje final del agente.
7. **Último paso de éxito claramente documentado**: detección de MySQL 8.4.3 Laragon activo en 127.0.0.1:3306 (según relato del agente). La creación de BD/usuario/privilegios y la importación completa están **POR VERIFICAR**. No consta que la instancia Laravel de pruebas, datos sintéticos ni login estuvieran listos. **NO informar al usuario que la base temporal está lista.**

### Estados por componente al cierre del historial (no auditados en el proyecto actual)
| Área o archivo | Estado DOCUMENTADO | Límite |
|---|---|---|
| Laravel 12 + PHP 8.2/MySQL/Vite | ✅ entorno reportado | Versiones/instalación actuales: POR VERIFICAR |
| `tests/Feature/Auth/EmailVerificationTest.php` | ✅ corrección histórica | Existencia/modificación actual: POR VERIFICAR |
| `tests/Feature/FacturaV03Test.php`, `tests/smoke_v03.php` | ✅ 30 tests/92 assertions y smoke históricos | SQLite aislado, no MySQL real |
| `database/schema.sql` | ✅ ediciones V03 reportadas | Importación MySQL falló en intento final; integridad física: POR VERIFICAR |
| `database/migrations/2026_10_24_000001_reconcile_legacy_schema.php` | ✅ SQLite, 🟡 MySQL | Falla intencionadamente con datos legacy incompatibles |
| `database/sql/2026_10_24_v03_columns.sql` | 🟡 script reportado creado | No validación real MySQL, no combinar a ciegas con migraciones |
| `database/migrations/2026_10_23_000001_add_costos_v03.php` | 🟡 preparado/pretend/SQLite | Reversión/idempotencia MySQL no demostradas |
| `FacturaService`, `FacturaController`, Request, modelos de facturas | 🟡 integración documentada/HTTP SQLite | Persistencia/cálculos reales en MySQL: POR VERIFICAR |
| Vistas Blade JS CSS, HTML V03, PDFs | 🟡 presentados como implementados | Browser, DomPDF binario, móvil y 4 PDFs/hoja: POR VERIFICAR |
| `composer.json` / `composer.lock` | 🟡 advertencia de desincronización | No actualizar indiscriminadamente |
| `.gitignore` | ✅ prevención de futuros dumps reportada | Dump previo sigue rastreado |
| `database/backups/dbfacturacion2.sql` | 🟡 riesgo sensible | Solo prevención aprobada, sin purga histórica |
| BD temporal `losandes_v03_manual_20261024` / usuario `losandes_v03` | ⚪ **POR VERIFICAR** | Preparación iniciada, importación fallida, no acceso manual habilitado |
| SUNAT | fuera de alcance por decisión explícita | No proponer acciones sobre ello |

### Lista de pendientes priorizados para el siguiente agente (PROPUESTA, NO EJECUTAR SIN CONFIRMACIÓN)
**P0 — Continuidad y seguridad:** Obtener copia real del proyecto/checkout y su `CONTEXT_STATE.md` original; verificar Git y cambios locales sin sobrescribir. Revisar sin revelar si existió BD temporal, usuario y permisos; **rotar secreto temporal expuesto en el historial** antes de usarlo. Mantener intactos dump, Git, `.env` y `db_facturacion2`.

**P1 — Fallo de importación MySQL:** Verificar conexión y destino, consultar metadata de BD temporal, identificar el error exacto de importación en SQL y si dejó estructura parcial; inspeccionar version/privilegios/FKs/generated, diseñar reparación no destructiva solo en temporal tras autorización. Nunca usar SQL `DROP` sobre bases existentes sin consentimiento expreso.

**P1 — Validación de BD aislada:** Probar instalación limpia y upgrade legacy con migraciones/SQL alternativos sin duplicarlos; comprobar subtotales generados, montos/monedas, FKs, auditoría, rollback seguro, preservación de registros; documentar logs efectivos.

**P1 — Entorno separado de QA:** Preparar configuración de conexión de **instancia Laravel independiente** sin editar `.env` principal, datos y usuarios sintéticos, permisos, URL local, seguridad y retorno a conexión original. **Parar y avisar al propietario solo cuando esté realmente funcional**; esperar sus pruebas manuales.

**P2 — Pruebas E2E y regresión:** Navegador/UI V03, `localStorage`, responsive, PDFs individuales/múltiples, recálculo rampa/montacarga, permisos, concurrencia; 30 PHPUnit + smoke + Composer lock, revisar diferencias reales.

**P2 — Seguridad del dump:** Mantener contención preventiva; eventual limpieza de historial y rotación de secretos **requiere autorización aparte**.

### Dudas que requieren verificación/confirmación futura
- **POR VERIFICAR** si `losandes_v03_manual_20261024` y cuenta `losandes_v03` existen en Laragon tras los comandos sin salida; si contienen objetos parcialmente importados.
- **POR VERIFICAR** el error SQL exacto del intento de importar `schema.sql`, la versión efectiva y el esquema real de `db_facturacion2` sin alterar información.
- **POR VERIFICAR** si existe una copia actual del checkout y su `CONTEXT_STATE.md` original, y si hubo cambios/commits posteriores al corte de historial.
- **POR VERIFICAR** destino local/puerto para la app de pruebas, política de distribución segura de accesos y conveniencia de reutilizar temporal anterior o crear uno distinto.
- **POR VERIFICAR** archivos/paquetes/columnas exactos contra el repositorio real: este adjunto es **solo la transcripción** y algunas lecturas aparecen como `Read []()` sin contenidos incluidos.

### Política para el relevo
Toda implementación futura exige revisar primero la memoria y compararla con el código real. En la fase presente **se produjo exclusivamente este archivo `CONTEXT_STATE.md`**; no se tocaron scripts PHP, SQL, JS, Blade, ambiente local, Git ni BD. La fuente terminó abruptamente tras la línea **2336**: no inventar cierre, salida del comando ni confirmación de base de pruebas.


## Actualización de estado posterior al historial — 25/10/2026 (confirmación del propietario)

### Base de datos V03: actualización ya realizada
- **✅ ACTUALIZADA — SEGÚN CONFIRMACIÓN DIRECTA DEL PROPIETARIO:** La base de datos del proyecto **ya recibió los últimos cambios**. Esta información es más reciente que el cierre de `conversacion2.md` y **reemplaza como situación operativa declarada** las notas históricas que describían la actualización de la BD como pendiente.
- **Origen de la confirmación:** mensaje del propietario: «ya se actualizao la bd con los ultimos cambios, asi que eso establecerlo». **No es una comprobación directa de tablas, columnas, migraciones ni datos**; dicha evidencia técnica sigue ⚪ **POR VERIFICAR**.
- **Identidad de la base actualizada: POR VERIFICAR.** Este mensaje no especifica si se refiere a `db_facturacion2`, a la temporal `losandes_v03_manual_20261024` o a otra instancia. No asumir que ambas están actualizadas ni que el intento fallido de importación histórica se resolvió de una forma particular.
- **Nueva regla de continuidad:** **NO volver a ejecutar automáticamente** scripts SQL, migraciones V03, `schema.sql`, restauraciones ni modificaciones de esquema; evitar duplicar cambios ya aplicados. Antes de cualquier intervención, hacer una **verificación exclusivamente de lectura** del estado real y confirmar el nombre de la conexión/base de datos.
- **Cambio en las prioridades:** se elimina la «aplicación pendiente de cambios V03» como tarea propuesta por defecto. Primero comprobar la correspondencia de estructura y versión mediante consultas no destructivas, luego revisar los flujos funcionales, persistencia, UI, auditoría y PDFs. Solo plantear correcciones de BD si se detecta una discrepancia concreta y con autorización.
- **No cambia:** prohibición de editar la BD sin autorización, cuidado de datos reales y copias de seguridad, exclusión permanente de SUNAT y prohibición de commits/pushes no autorizados.

### Estado de relevo revisado
- ✅ **Actualización de BD V03:** realizada, según el propietario.
- ⚪ **Validación técnica del esquema actualizado y datos existentes:** POR VERIFICAR.
- ⚪ **Aplicación afectada y estado de la instancia temporal:** POR VERIFICAR; no se puede inferir de la confirmación general.
- 🟡 **Validación funcional V03 (Laravel, formularios, cálculos, permisos, PDFs y frontend):** continúa pendiente de revisión integral.
- **Siguiente paso recomendado:** inspección de solo lectura de la base **ya actualizada** y revisión funcional del sistema, **sin reaplicar cambios SQL**.

## Actualización incremental - Identidad corporativa V04 (25/10/2026)

- El propietario autorizó implementar integralmente la identidad de **LOS ANDES DE AMÉRICA E.I.R.L. - DEPÓSITO FRANCO PÚBLICO**, usando V03 como estructura funcional y `LOSANDES_FACTURACION_CORPORATIVO_V04.html` como referencia visual.
- Se capturó una línea base antes de modificar las vistas en `docs/evidencias-v04/antes/` mediante una base SQLite descartable. No se accedió ni modificó MySQL.
- Se encontró el logotipo original transparente en `public/images/logo-andes.png`; se preservó como fuente principal en `public/images/branding/logo-los-andes.png`. Las fotografías y variante V04 incrustadas en Base64 fueron extraídas como archivos WebP independientes.
- Se añadió `config/branding.php` y el componente Blade `brand-logo` para centralizar razón social, denominación, ubicación y rutas de recursos.
- Se aplicó la paleta V04, sidebar, encabezado, dashboard institucional, autenticación responsive, favicon y modo oscuro sin cambiar procesos de negocio.
- Los PDF individual y múltiple se actualizaron con identidad corporativa. DomPDF usa el PNG original embebido; el individual se confirmó A4 de una página y el múltiple A4 conserva cuatro comprobantes por hoja.
- Se corrigieron en el frontend el desplazamiento del resumen sticky con la barra contextual y el nombre duplicado de `tipo_cambio` en pagos USD.
- Validación final: PHPUnit 31/31 (98 aserciones), smoke V03 correcto, Vite y Blade correctos, 36 páginas Playwright correctas en tres viewports sin errores de consola/peticiones fallidas y 18 comprobaciones interactivas correctas.
- Corrección posterior: la vista de detalle de factura incorpora su propia barra contextual al desplazarse. En escritorio queda debajo del encabezado con identificación, total, saldo, estado y acciones; en móvil queda anclada al borde inferior. Se verificó con scroll real y capturas específicas.
- Evidencias finales: `docs/evidencias-v04/final/`, `docs/evidencias-v04/pdf/` y `output/pdf/`. Detalle técnico: `IMPLEMENTACION_V04.md`.
- No se realizó commit ni push.


## Actualización incremental - Suite integral E2E Playwright (24/12/2026)

- **Estado inicial:** commit local `8038545` (rama `main`); `@playwright/test` no estaba instalado (solo `playwright-core` en scripts visuales).
- **Infraestructura creada:** `playwright.config.ts`, `tests/e2e/setup/` (`bootstrap-db.php` con guarda de seguridad estricta para `losandes_e2e_test`, `serve.php`, `router.php`, `global-setup.ts`), `tests/e2e/pages/` (9 Page Objects), `tests/e2e/helpers/` (`seed.ts`, `pdf.ts`), 14 archivos spec en `tests/e2e/`, scripts `test:e2e*` en `package.json`, `.gitignore` actualizado y `tests/e2e/README.md`.
- **Aislamiento:** ejecutado contra MariaDB `10.4.32` aislado (`losandes_e2e_test`) en `http://127.0.0.1:8015`. No se modificó `.env`, `db_facturacion2`, `db_facturacion`, `database/backups/*` ni se realizaron commits/pushes.
- **Resultado real (`docs/evidencias-playwright/ejecucion.json`):** 62 pruebas implementadas y ejecutadas — **58 aprobadas (93.5%), 4 fallidas, 0 omitidas, 0 flaky**, duración `173.97 s`.
- **Hallazgos reales confirmados (no ocultados):**
  - `HALL-001` (CRÍTICA): `resources/views/facturas/formulario-factura.blade.php` líneas 254–261 tiene 2 elementos raíz hermanos dentro de `<template x-for>` para almacenaje, impidiendo que `.period` se renderice en la UI (afecta `ALM-001`, `ALM-002`, `INT-001`).
  - `HALL-002` (MEDIA): `resources/views/facturas/formulario-factura.blade.php` línea 185 muestra `money(total)` bajo la etiqueta `"Subtotal costos de ingreso"` (afecta `FAC-002`).
  - Ver también `HALL-003`..`HALL-007` en `docs/evidencias-playwright/registro-hallazgos.md`.
- **Evidencias:** `docs/evidencias-playwright/matriz-cobertura.md`, `docs/evidencias-playwright/informe-resultados.md`, `docs/evidencias-playwright/registro-hallazgos.md`, `docs/evidencias-playwright/ejecucion.json`, `docs/evidencias-playwright/pdf/`, `docs/evidencias-playwright/responsive/` y `playwright-report/`.
- **Exclusión mantenida:** SUNAT fuera de alcance permanente (`SUNAT-EXCL`).
- **Pendiente para 62/62:** autorización del propietario para corregir `HALL-001` y `HALL-002`, y re-ejecutar `npm run test:e2e`.

### Cierre tras corrección de HALL-001 y HALL-002 (24/12/2026)
- Con autorización del propietario se corrigieron `HALL-001` (se movió `<input type="hidden">` de `id_almacenaje` dentro de `<div class="period">` en `resources/views/facturas/formulario-factura.blade.php`) y `HALL-002` (`money(total)` → `money(ingreso)` en el subtotal de ingreso).
- Re-ejecución oficial: **Playwright E2E 62/62 aprobadas (100.0%, 0 fallidas, 0 omitidas, 0 flaky, 135.04 s)** contra MariaDB aislado `losandes_e2e_test`; **PHPUnit `FacturaV03Test` + `FacturaFiltrosTest` 11/11 (92 aserciones)**.
- Evidencias e informes actualizados en `docs/evidencias-playwright/`. Sin commits ni pushes.
