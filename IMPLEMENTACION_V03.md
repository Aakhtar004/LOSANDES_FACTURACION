# Implementación V03 de facturación

> La capa visual corporativa posterior se documenta en `IMPLEMENTACION_V04.md`. V04 conserva la estructura y el comportamiento descritos aquí.

## 1. Resumen de cambios

El front fue reescrito a partir de `LOSANDES_FACTURACION_DEMO_V03_STICKY.html`. Todas las pantallas usan el mismo layout responsive, componentes Blade reutilizables, estados vacíos, mensajes de validación, tema oscuro, navegación móvil y formularios accesibles. El editor de facturas administra ingreso, múltiples salidas, almacenajes y pagos con cálculo inmediato en el navegador, borradores locales y protección ante cambios sin guardar.

El backend mantiene las rutas, autenticación, roles y relaciones existentes. `FacturaService` centraliza la escritura transaccional y recalcula todos los importes en el servidor. Se añadieron validaciones de propiedad, clientes activos, períodos consecutivos de almacenaje, moneda y tipo de cambio, límites de filas, control de edición concurrente y auditoría inmutable. El historial de costos sólo está disponible para `ROL_ADMIN`.

La base de datos recibe costos de rampa y montacarga para ingreso y salida, un indicador nullable de estado manual y una tabla de auditoría. Los campos monetarios nuevos tienen valor predeterminado cero y no modifican los registros existentes. El PDF individual usa A4; el PDF múltiple usa A4 con cuatro comprobantes por página. El almacenaje en USD se muestra por separado en el documento y su equivalente en soles se utiliza en el saldo interno.

## 2. Migración y comandos

La migración completa está en `database/migrations/2026_10_23_000001_add_costos_v03.php`. Su método `down()` restaura la expresión anterior de `subtotal`, elimina la auditoría y retira las columnas agregadas.

El esquema reproducible para una instalación nueva está en `database/schema.sql`. Incluye las tablas de Laravel, autenticación, permisos, facturación, pagos, almacenajes, múltiples salidas y auditoría V03, sin datos de aplicación ni credenciales. El script final no debe combinarse con una ejecución completa de migraciones sobre las mismas tablas.

La migración `database/migrations/2026_10_24_000001_reconcile_legacy_schema.php` repara instalaciones que heredaron la tabla de almacenaje incompleta de la migración inicial y comprueba columnas V03 faltantes. Si encuentra datos dentro de esa tabla legacy incompleta, se detiene explícitamente para evitar pérdida silenciosa.

Para una actualización manual idempotente de columnas y auditoría en una instalación anterior se dispone de `database/sql/2026_10_24_v03_columns.sql`. El script verifica cada columna antes de agregarla y actualiza el subtotal generado. No repara una tabla `tb_facturas_almacenaje` legacy incompleta; para eso debe usarse la migración Laravel, que se detiene si encuentra datos. Debe ejecutarse en una copia de prueba y no después de importar el `schema.sql` final.

La base actual contiene tablas cuyos archivos de migración anteriores figuran como pendientes. Por eso debe ejecutarse únicamente la migración V03:

```powershell
php artisan migrate --path=database/migrations/2026_10_23_000001_add_costos_v03.php
```

No se debe ejecutar `php artisan migrate` sin antes reconciliar la tabla `migrations` con el esquema ya instalado. Una instalación creada importando `database/schema.sql` debe registrar o controlar sus migraciones aplicadas antes de ejecutar Artisan; el esquema SQL y el historial de migraciones son mecanismos alternativos de instalación, no pasos acumulativos.

Para una aplicación manual están disponibles:

- `database/sql/2026_10_23_front_v03.sql`
- `database/sql/2026_10_23_front_v03_rollback.sql`

El respaldo completo del sistema está versionado en `database/backups/dbfacturacion2.sql` y la estructura de referencia en `database/schema.sql`.

### Instalación nueva

1. Crear una base vacía separada y seleccionar esa base.
2. Importar `database/schema.sql`.
3. Ejecutar `php artisan db:seed --class=ConfiguracionSeeder` con las credenciales de esa base y el entorno correspondiente.
4. Ejecutar `php artisan optimize:clear`, `npm ci`, `npm run build` y `php artisan view:cache`.
5. No ejecutar las migraciones históricas sobre las tablas ya creadas por el esquema SQL.

El seeder de configuración solo crea `graphperu_activo=1`, que es el único valor inicial definido actualmente. No se crean clientes, facturas, pagos ni usuarios reales. `DatabaseSeeder` crea un administrador y datos demo únicamente cuando se ejecuta en `local`; no debe usarse para una base productiva.

### Actualización de una instalación anterior

1. Crear una copia de la base y verificar que no sea `db_facturacion2`.
2. Comprobar las tablas existentes y la tabla `migrations`.
3. Ejecutar la migración V03 original solo si no figura aplicada y el esquema corresponde a la versión anterior esperada.
4. Ejecutar `2026_10_24_000001_reconcile_legacy_schema.php` para reparar la tabla de almacenaje legacy incompleta y comprobar campos faltantes.
5. Alternativamente, usar `database/sql/2026_10_24_v03_columns.sql` para columnas/auditoría en la copia, pero no ambos mecanismos para los mismos cambios.
6. Verificar columnas generadas, relaciones y conservación de registros antes de considerar el cambio listo.

Si la tabla legacy de almacenaje contiene registros, la migración de reconciliación se detiene y exige una revisión manual; no elimina ni transforma esos registros automáticamente.

Después de desplegar el código:

```powershell
php artisan optimize:clear
npm ci
npm run build
php artisan view:cache
```

## 3. Backend modificado

### Escritura y reglas de factura

- `app/Services/FacturaService.php`: transacción, bloqueo de fila, control de versión, reemplazo seguro de detalles, recálculo de totales y registro de auditoría/log.
- `app/Http/Requests/StoreFacturaRequest.php`: valida cabecera, propiedad, cliente activo, costos, salidas, pagos, almacenajes, períodos y tipo de cambio.
- `app/Http/Requests/FacturaLoteRequest.php`: valida actualizaciones masivas de hasta cien facturas.
- `app/Http/Controllers/FacturaController.php`: delega escritura al servicio, filtra por propietario, genera PDF A4 y audita cambios masivos.
- `config/facturacion.php`: mapa único de conceptos de ingreso y salida.

### Clientes, tablero, logs y SUNAT

- `app/Http/Requests/ClienteRequest.php`: RUC exacto de once dígitos y unicidad.
- `app/Http/Controllers/ClienteController.php`: búsqueda, estados y reactivación.
- `app/Http/Controllers/DashboardController.php`: métricas y actividad reales.
- `app/Http/Controllers/LogController.php`: búsqueda de eventos.
- `app/Http/Controllers/SunatController.php`: comprueba que la factura pertenezca al usuario antes del envío.

### Auditoría y modelos

- `app/Http/Controllers/AuditoriaController.php`: consulta y filtros exclusivos para administrador.
- `app/Models/FacturaAuditoria.php`: historial append-only; bloquea actualización y eliminación.
- `app/Models/Factura.php` y `app/Models/FacturaSalida.php`: campos, casts y cálculos V03.
- `app/Models/Cliente.php` y `app/Models/Usuario.php`: relaciones y factory corregido.
- `routes/web.php`: conserva las rutas anteriores y agrega auditoría, reactivación y operaciones masivas con nombres de ruta.

## 4. Frontend completo

Las vistas completas están en `resources/views`. Las principales son:

- `layouts/app.blade.php`, `layouts/guest.blade.php` y `layouts/navigation.blade.php`.
- `dashboard.blade.php`.
- `clientes/index.blade.php`, `clientes/create.blade.php`, `clientes/edit.blade.php` y `clientes/formulario.blade.php`.
- `facturas/index.blade.php`, `facturas/create.blade.php`, `facturas/edit.blade.php`, `facturas/formulario-factura.blade.php` y `facturas/show.blade.php`.
- `facturas/pdf.blade.php`, `facturas/pdf-multiple.blade.php` y los parciales en `facturas/partials`.
- `auditoria/index.blade.php`, `logs/index.blade.php`, las vistas de autenticación y las vistas de perfil.
- Componentes compartidos `components/feedback.blade.php` y `components/field.blade.php`, además de los controles de formulario existentes.

Los estilos y el comportamiento se encuentran en:

- `resources/css/app.css`.
- `resources/js/app.js`.
- `resources/js/factura-calculator.js`.

Los formularios conservan CSRF, valores `old()`, errores por campo y mensajes generales. Las llamadas asíncronas renuevan el token CSRF y muestran estados de carga y error.

## 5. Archivos nuevos y modificados

Además de los archivos descritos arriba, se actualizaron factories y pruebas de autenticación/perfil para usar el modelo real `Usuario`. Se agregaron:

- La migración V03 y sus dos scripts SQL.
- El servicio de facturación, modelo/controlador/vista de auditoría y dos Form Requests.
- Parciales de PDF, componentes compartidos y formulario compartido de cliente.
- `tests/Fixtures/schema.sqlite.sql` y `tests/smoke_v03.php`.

El archivo HTML de referencia se conserva en la raíz para trazabilidad visual. Los assets compilados se generan en `public/build` mediante Vite.

## 6. Compatibilidad y datos existentes

- Los nuevos costos empiezan en cero, por lo que no alteran totales históricos.
- `estado_manual` comienza en `NULL`; las facturas antiguas conservan su estado actual hasta que se editen o se cambien explícitamente.
- La auditoría comienza a registrar eventos después del despliegue; no inventa historial anterior.
- Al editar una factura antigua, los costos de salida heredados se representan como una salida editable y se normalizan al nuevo detalle.
- El servidor recalcula subtotales, total, pagos, saldo y estado; no confía en importes enviados por JavaScript.
- Cada almacenamiento en USD requiere tipo de cambio positivo. El PDF identifica el importe USD aparte, mientras el saldo contable usa su equivalente PEN.
- La migración no transforma ni elimina información. Conviene respaldar la base antes de aplicarla; el dump actual ya está en `database/backups`.

## 7. Pasos de prueba

```powershell
php -l app/Services/FacturaService.php
php tests/smoke_v03.php
php artisan route:list --except-vendor
php artisan view:cache
npm run build
php artisan migrate --pretend --path=database/migrations/2026_10_23_000001_add_costos_v03.php
```

Prueba manual recomendada:

1. Iniciar sesión como usuario y crear una factura con costos de ingreso, dos salidas, almacenaje PEN/USD y pagos parciales.
2. Comprobar totales, saldo, estado automático, validaciones y recuperación del borrador.
3. Editar la misma factura desde dos pestañas y confirmar que la segunda edición desactualizada sea rechazada.
4. Generar el PDF individual y verificar A4; seleccionar varias facturas y verificar cuatro comprobantes por hoja A4.
5. Cambiar estados en lote y confirmar los resultados y mensajes por fila.
6. Iniciar sesión como administrador y revisar filtros/detalle de auditoría; confirmar que un usuario común no pueda acceder.
7. Desactivar y reactivar un cliente; verificar que un cliente inactivo no pueda seleccionarse para una factura nueva.

La suite PHPUnit se ejecuta mediante `php vendor/bin/phpunit --no-coverage`.
`tests/smoke_v03.php` cubre de forma aislada los cálculos, persistencia
transaccional, auditoría, restricción de rol y reglas del PDF.

## 9. Correcciones de interacción V03 — 2026-10-24

- El encabezado global de las rutas de facturas ahora usa `Facturas`, mientras
  que la vista conserva `Gestión de facturas` como título contextual. El
  breadcrumb queda como `Operaciones / Facturas`.
- Los botones `PDF múltiple` y `Cambiar estado` ya no están deshabilitados
  cuando no hay selección. Inician explícitamente el modo de selección.
- Las acciones finales (`Generar PDF` y `Aplicar estado`) aparecen dentro de
  la barra contextual y solo se habilitan cuando existe al menos una factura
  seleccionada.
- La barra contextual y sus contadores permanecen ocultos fuera de un modo de
  selección, evitando mostrar `0 seleccionada(s)` fuera de contexto.
- `invoiceList` limpia selección, mensajes y estado de carga al cancelar el
  modo de selección.

Validación realizada en navegador contra la instancia Laravel local:

- `/login` permitió iniciar sesión con el usuario sintético administrador.
- `/facturas` mostró `Operaciones / Facturas`, `Facturas` y
  `Gestión de facturas` sin duplicar el título global.
- `PDF múltiple` inició el modo con cero seleccionadas y mantuvo `Generar PDF`
  deshabilitado correctamente.
- Al seleccionar una factura, `Generar PDF` se habilitó.
- Al cancelar, la barra contextual desapareció y la selección se limpió.
- `Cambiar estado` inició el modo correspondiente y `Aplicar estado` quedó
  deshabilitado hasta seleccionar una factura.
- `npm run build`, lint PHP y PHPUnit (`30 tests`, `92 assertions`) pasaron.

## 7.1 Actualización incremental de una base histórica existente

Para una base que ya contiene facturas y relaciones históricas, el script
`database/sql/2026_10_24_v03_incremental_original.sql` aplica solo cambios
faltantes mediante `ALTER TABLE` y `CREATE TABLE IF NOT EXISTS`. Incluye
preflight de tablas, huérfanos y llaves de configuración; agrega costos V03
con valor cero, conserva `estado_manual` como `NULL`, actualiza la expresión
generada de `tb_facturas_salida.subtotal`, adapta `tb_configuracion` al
modelo actual y crea `tb_facturas_auditoria` con sus claves foráneas.
No actualiza importes históricos ni elimina o recrea tablas de negocio.

El script es idempotente para columnas, índices, expresión generada y tabla de
auditoría. Los cambios DDL de MySQL pueden confirmar implícitamente, por lo
que la recuperación se realiza restaurando el respaldo previo. Debe
ejecutarse con la base correcta seleccionada, durante una ventana sin
escrituras y únicamente después de validar el mismo procedimiento en una
copia restaurada del respaldo actual.

## 8. Auditoría de `db_facturacion2` — 2026-10-24

La auditoría fue de solo lectura. La base original contiene 118 facturas, 174
salidas, 137 almacenajes, 3 pagos, 61 clientes, 2 usuarios y 701 registros de
auditoría general. No se encontraron huérfanos entre facturas, clientes,
usuarios, salidas, almacenajes y pagos; tampoco duplicados de RUC/correo,
costos históricos nulos incompatibles ni períodos de almacenaje invertidos.
La tabla `migrations` está vacía, lo que confirma que la estructura histórica
fue instalada fuera del flujo normal de migraciones Laravel.

La estructura histórica ya contiene las relaciones y tablas de facturación
principales, incluyendo almacenaje USD/PEN y `monto_pen` generado en pagos.
Faltan únicamente los campos V03 de rampa/montacarga, `estado_manual`, la
auditoría específica V03 y la expresión actualizada de `subtotal`. Además,
`tb_configuracion` aún tiene `id_config` sin autoincremento y `valor` como
`ENUM('1','0')`, incompatibles con el modelo de configuración.

Se generó un respaldo actual fuera del repositorio:
`dbfacturacion2_before_v03_20261024.sql`. Su restauración fue comprobada en
la base aislada `db_facturacion2_v03_sim2_20261024`. La ejecución del script
incremental conservó exactamente todos los conteos históricos y fue repetida
por segunda vez sin duplicar estructuras. La comprobación de subtotales,
conversiones de pagos y relaciones de auditoría no detectó discrepancias.

La base original no fue modificada durante esta implementación. El `.env`
local apunta actualmente a `db_facturacion2` en `localhost:3306`; no se
modificó ese archivo.

## 5. Ampliación V05: auditoría granular

La migración incremental `database/migrations/2026_10_24_000002_ampliar_auditoria_detallada.php`
agrega, solo si faltan, `motivo`, `ip_origen`, `agente_usuario` y
`operacion_uuid` a `tb_facturas_auditoria`, y crea
`tb_facturas_auditoria_detalle`. No se ejecutó contra una base operativa en
esta etapa.

`FacturaService` conserva los identificadores de salidas, almacenajes y pagos,
sin borrar y recrear filas durante una edición. El snapshot incluye IDs,
campos auditables y valores monetarios normalizados; el diff registra altas,
cambios y bajas por sección, campo y registro. El evento y sus detalles se
guardan dentro de la misma transacción. Los eventos históricos sin detalles
continúan mostrándose mediante el fallback de snapshots.

La consulta `/auditoria` continúa protegida por `auth` y `role:ROL_ADMIN`.
Ahora valida y aplica búsqueda global, factura, usuario, tipo, sección, campo
y rango de fechas. La vista muestra detalles legibles, motivo, identificadores
`data-testid` para pruebas y controles responsive. El selector de facturas ya
no limita silenciosamente el resultado a 100 registros.

Validación realizada:

- PHPUnit: **31 tests, 98 assertions, OK**, sobre SQLite `:memory:`.
- PHP lint y `git diff --check`: OK.
- `npm run build`: OK.
- Navegador en `http://127.0.0.1:8000`: login con `naveed@admin.com` fue
  correcto, pero `/auditoria` respondió 403 porque esa cuenta no tiene
  `ROL_ADMIN`; por tanto no se declara validación E2E administrativa.
- Playwright V05 automatizado todavía requiere instalar/configurar el runner
  y una cuenta aislada con rol administrador; no se contabiliza como aprobado.

La regla de motivo permanece opcional en el formulario para no cambiar
retroactivamente las reglas operativas. El campo se captura cuando se informa.
