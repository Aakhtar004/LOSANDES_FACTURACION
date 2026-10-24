Procesado hasta línea 1443 de 1443

# CONTEXT_STATE — Traspaso de Codex (lectura del historial, sin inspección del repositorio)

> **Alcance de la evidencia:** Este documento solo reconstruye lo que está escrito en `conversacion.MD`. Las afirmaciones de ejecuciones, commits y cambios provienen del registro del asistente anterior; no se han validado contra el árbol de código ni contra MySQL. **POR VERIFICAR** = estado sin prueba suficiente. La lectura se hace por bloques de líneas; ninguna operación de este traspaso modifica código del proyecto.
> **Leyenda:** ✅ Codex reportó terminado (no validado aquí); 🟡 implementado parcialmente/en proceso o no comprobado; ❌ error/incidencia documentada. Cada estado describe el historial, no una auditoría independiente.

## Bloque 1: líneas 1–360

### 1. Propósito y reglas de negocio originales
- **Proyecto:** sistema de facturación/cobros de servicios logísticos de **Los Andes de América**. Gestiona clientes, facturas de ingreso, costos por concepto, almacenajes por períodos, múltiples salidas, pagos PEN/USD, estado de factura y PDF individual/múltiple (líneas 48–74).
- Flujo MVC: `public/index.php` → bootstrap → rutas autenticadas → Form Request → controlador → modelos Eloquent y MySQL → vista/redirect. Interacción del frontend con Alpine.js; cálculos de totales también en navegador y cálculo definitivo en servidor (líneas 54–59 y 259).
- **Regla de negocio inequívoca:** el PDF muestra **almacenaje USD separado** del total en soles, aunque internamente el importe en USD se convierte e incluye en PEN para el cálculo de saldo/total. Usuario confirmó que esto NO es un bug (líneas 76–102).
- Las facturas admiten múltiples salidas, pagos y almacenajes; existen campos de salidas antiguas además de la relación nueva (línea 74).

### 2. Stack y convenciones documentadas
- **Backend:** PHP **8.2+**, **Laravel 12**, MySQL, Eloquent, Blade, Form Requests; **DomPDF** (PDF), **Spatie Laravel Permission** (roles/permisos), **Laravel Auditing** (auditoría general), **Sabre XML** (código del módulo SUNAT), servicio Graph Perú (consulta de RUC).
- **Frontend:** Alpine.js, Tailwind CSS y Vite; archivos JavaScript propios para cálculos. Versiones exactas de dependencias salvo Laravel/PHP: **POR VERIFICAR** (`composer.json`, `composer.lock`, `package.json`, lockfiles no adjuntos).
- **Convenciones:** nombres de dominio en español; tablas `tb_*`; claves `id_*`; atributos `snake_case`, métodos `camelCase`, indentación de cuatro espacios. Mantener rutas nombradas, `@csrf`, `old()`, `@error`, `$fillable/$casts`, relaciones Eloquent.
- Directorio local registrado por Codex: `D:\PY_LOSANDES_FACTURACION\sistema-facturacion_v3\sistema-facturacion` (ruta vista en línea 97). Sistema operativo de trabajo: Windows/PowerShell, Python y comandos Artisan.

### 3. Directorios y archivos relevantes conocidos (estado al cierre de este bloque)
- `public/index.php`: punto de entrada Laravel.
- `bootstrap/app.php`, `bootstrap/providers.php`: inicialización; `config/auth.php`, `config/database.php`, `config/app.php`, `config/session.php`, `config/queue.php`, `config/cache.php`: configuración examinada.
- `routes/web.php`: endpoints de la aplicación; `app/Http/Controllers/FacturaController.php`: CRUD, consulta, totales, PDF y operaciones por lote; `ClienteController.php`, `DashboardController.php`, `RucController.php`, `SunatController.php`, `LogController.php`: funcionalidades respectivas.
- `app/Models/Factura.php`, `FacturaSalida.php` y demás modelos `app/Models/*.php`: facturas y relaciones; `app/Http/Requests/StoreFacturaRequest.php`: validación de facturas; `app/Services/GraphPeruService.php`: consulta externa de RUC; `app/Console/Commands/EnviarFacturasPendientes.php`: envío/intentos automáticos SUNAT.
- `resources/views/facturas/formulario-factura.blade.php`, `create.blade.php`, `edit.blade.php`, `pdf.blade.php`, `pdf-multiple.blade.php`: formularios/comprobantes; `resources/js/factura-calculator.js`: cálculos dinámicos; `resources/views/layouts/app.blade.php`, `navigation.blade.php`: shell de interfaz.
- `database/migrations/`: migraciones existentes no equivalentes al esquema completo. `database/schema.sql`: extracción solo de `CREATE TABLE` para recrear estructura, sin datos; `database/backups/dbfacturacion2.sql`: respaldo completo con datos, con `database/backups/README.md` para restauración.
- `LOSANDES_FACTURACION_DEMO_V03_STICKY.html`: **especificación integral obligatoria** para reconstruir las vistas Blade/CSS/JS; los cambios de registro deben conservar reglas de negocio. Ver líneas 177–245.
- `tests/Feature/Auth/*`, `tests/Feature/ProfileTest.php`, `tests/Feature/ExampleTest.php`: pruebas heredadas, centradas en autenticación y perfil. El README original era el genérico de Laravel.
- Carpetas generales: `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `tests/`, `storage/`. Árbol exhaustivo: **POR VERIFICAR**.

### 4. Git y SQL: hitos reportados
- ✅ `git init -b main`, remoto `https://github.com/Aakhtar004/LOSANDES_FACTURACION.git`, primer `push` a `main` commit **`a21040a`**. `.gitignore` excluyó `.env`, temporales, vendor/node_modules y ficheros generados. Se agregó `database/schema.sql` limpio (líneas 106–149).
- ✅ Por instrucción expresa del usuario, se movió `dbfacturacion2.sql` a `database/backups/dbfacturacion2.sql` y se publicó el volcado **con estructura Y datos** en `main`, commit **`d0c9a99`** (líneas 151–175).
- ❌ **Riesgo de seguridad crucial:** el propio Codex identificó hashes de contraseñas y tokens de sesión en el dump, y aun así se subió al repositorio. Antes de difundir/clonar públicamente: **verificar visibilidad del repositorio, restringir acceso y valorar purga del historial y rotación de secretos/sesiones**, con autorización. **No manipular respaldos ni secretos en esta fase**.
- 🟡 `database/schema.sql` no sustituye las migraciones Laravel completas. `tb_configuracion.id_config` no es autoincremental, tiene default `0` y podría generar duplicados al crear configuración (líneas 97–103).

### 5. Errores/deudas originales y decisiones posteriores
- ❌ SUNAT inicialmente simulado: falta firma digital real, `sendBill` comentado, puede marcar `Enviado` por simulación; comando automático únicamente deja registro de intentos (líneas 63–68). Cambio real de SUNAT: **POR VERIFICAR**.
- ❌ Migraciones previas omitían tablas y la migración de almacenaje no reflejaba los campos/PK del modelo. El SQL completo fue proporcionado después, pero no equivale a migraciones Laravel listas para instalaciones limpias.
- ❌ Antes de V03, persistencia multifila sin transacción, `monto_base` de almacenaje suministrado por navegador, JS llamaba `recalcularTotalSalidas()` inexistente, y autorización por propietario faltaba en SUNAT (líneas 66–68). Las líneas 259–360 anuncian intentos de solución, todavía sin resultados.
- ❌ Pruebas heredadas referenciaban `App\Models\User` aunque el usuario real es `Usuario`; no había cobertura significativa de facturación.

### 6. Especificación V03 aprobada por el usuario
- ✅ El prototipo **`LOSANDES_FACTURACION_DEMO_V03_STICKY.html` es la especificación completa**, no solo referencia de colores; se deben implementar todas sus funcionalidades y reglas del negocio (líneas 235–245).
- Diseño V03: paneles flotantes/sticky, tema oscuro, auditoría de costos, cargos nuevos **rampa y montacarga** tanto en ingresos como salidas, reactivación de clientes, borradores locales y trazabilidad de cambios (líneas 235–259).
- **Auditoría de costos exclusiva de `ROL_ADMIN`**, consultable sobre todas las facturas; comprobar autorización real en middleware/rutas/controladores.
- PDF **individual A4** (antes Letter); PDF múltiple **A4 con cuatro documentos por hoja**; almacenaje USD continúa separado. Los cálculos definitivos deben ejecutarse en backend; borradores **locales**.
- Preservar autenticación, roles/permisos, middleware, relaciones, rutas y lógica del backend salvo cambios indispensables, con comunicación/justificación antes de renombrar o eliminar API/campos/métodos.
- Nuevas migraciones **no destructivas** (no editar ejecutadas), `down()` reversible, transformar datos antiguos cuando haga falta, actualizar seeders/factories, entregar SQL equivalente. Formularios responsivos/accesibles con feedback de carga/error/vacío y CSRF.
- Formato de futuras entregas solicitado: resumen de front/backend/BD; migraciones y comandos; modelos/requests/controladores/rutas; vistas y recursos completos; inventario de archivos; compatibilidad de datos; pasos de prueba.

### 7. Primer tramo del trabajo de V03 descrito (todavía en proceso)
- 🟡 Nuevo `config/facturacion.php`: catálogo de cargos por ingreso (balanza, zofra, formato, descarga, hora_extra, tramite, tarja, rampa, montacarga) y por salida (balanza, zofra, formato, carga, hora_extra, tramite, rampa, montacarga), líneas 269–273.
- 🟡 Nueva `database/migrations/2026_10_23_000001_add_costos_v03.php`: agrega costos rampa/montacarga a `tb_facturas` y `tb_facturas_salida`, `estado_manual` nullable a cabecera, modifica subtotal calculado STORED en MySQL, crea `tb_facturas_auditoria` con snapshots JSON. Incluye `down()`; ejecución/resultados **POR VERIFICAR** (líneas 274–316).
- 🟡 `app/Models/Factura.php` y `FacturaSalida.php` ajustados para sumar cargos nuevos, casting y manejo de totales/estado. Se observan modificaciones por reemplazos de texto automáticos; sintaxis y lógica **POR VERIFICAR** (líneas 317–318).
- 🟡 Nuevo `app/Models/FacturaAuditoria.php`: snapshots inmutables, relaciones incluso soft-deleted, líneas 319–334.
- 🟡 `app/Services/FacturaService.php` empieza a definirse (líneas 335–360): `snapshot` de factura y relaciones; `registrar` (auditoría/log) y `guardar` transaccional; conclusión del servicio pendiente de lectura en siguiente bloque.

### 8. Estado y siguiente acción al fin del bloque 1
- **Cobertura:** leído de manera secuencial 1–360/1443. Codex se encontraba escribiendo una implementación full-stack V03, no una entrega final probada.
- **Pendiente inmediato de la reconstrucción:** continuar lectura 361–720 sin asumir resultados no vistos. Confirmación del usuario solo se solicita al finalizar la lectura completa.

---
## Bloque 2: líneas 361–720 — Implementación masiva de V03 (registro de cambios de Codex)

### 9. Persistencia, validación y seguridad añadidas
- 🟡 `app/Services/FacturaService.php` (`guardar`, `snapshot`, `registrar`): guarda en **`DB::transaction()`** la factura y sus relaciones, bloquea para editar con `lockForUpdate`, comprueba `id_usuario_creador` contra `Auth::id()`, crea trazabilidad con JSON antes/después y `Log`, recalcula total y estado automático si `estado_manual` es falso. Implementación textual en líneas 335–395, aún no probada. **Advertencia:** en edición borra y vuelve a crear las colecciones de almacenajes, salidas y pagos; vigilar IDs, auditoría, concurrencia y pérdida de metadatos.
- 🟡 `app/Http/Requests/StoreFacturaRequest.php`: cargos nuevos validados (`numeric|min:0|max:99999999.99`), límite **150 salidas** y **150 almacenajes**, moneda `PEN|USD`, tipo de cambio positivo; recalcula/valida importes equivalentes y total (`<=99,999,999.99 PEN`) y período de almacenaje de hasta 30 días. Sustituye importe base suministrado por navegador por conversión en backend (líneas 396–423). Validar `required_with`, fecha y extremos **POR VERIFICAR**.
- 🟡 `app/Http/Controllers/FacturaController.php`: delega `store/update` a `FacturaService`, preserva cliente desactivado de factura editada, mejora búsquedas, mantiene query-string al paginar, suma nuevos cargos, cambia PDF individual a A4, registra eliminación lógica y estados masivos transaccionalmente; usa nuevo `FacturaLoteRequest` (líneas 424–449).
- 🟡 `app/Http/Requests/FacturaLoteRequest.php`: `factura_ids` JSON de **1 a 100 IDs enteros positivos**; `estado_factura` masivo enum `CANCELADO,PENDIENTE`; autorización comprueba sesión. `FacturaController::bulkUpdateEstado` adicionalmente filtra por propietario; confirmar tratamiento de ID ajeno (silenciosamente ignorado) y estructura exacta del body (**POR VERIFICAR**).
- 🟡 `app/Http/Controllers/AuditoriaController.php` y `routes/web.php`: ruta `auditoria.index` protegida con `role:ROL_ADMIN`; filtro por `id_factura`, búsqueda de factura/cliente, historial y paginación, lectura de facturas con `withTrashed()` (líneas 465–479 y 500).
- 🟡 `app/Http/Requests/ClienteRequest.php`, `app/Http/Controllers/ClienteController.php`, `app/Models/Cliente.php`: RUC **11 dígitos** único, CRUD validado, búsqueda por RUC/razón social, recuento de facturas, desactivación y **reactivación** con `clientes.reactivar`; `show` redirige a edición (líneas 480–500). Verificar que la relación `facturas()` y el identificador de rutas de modelo sean compatibles.
- 🟡 `app/Http/Controllers/SunatController.php`: agrega comprobación de propietario antes de operar con la factura (línea 501); el envío auténtico continúa sin demostrarse.
- 🟡 `app/Http/Controllers/LogController.php`: filtro por texto de logs, con vista actualizada y paginación (líneas 556–558). Permisos en rutas: **POR VERIFICAR**.

### 10. Frontend Blade y formularios reemplazados
- 🟡 `resources/css/app.css`: obtiene `<style>` del HTML V03, agrega Tailwind, ajustes de formularios, estados, sidebar móvil, sticky, foco accesible. **Riesgo:** concatenación de estilos y clases sin comprobación visual de contraste/responsividad (líneas 509–513).
- 🟡 `resources/views/layouts/app.blade.php`, `layouts/guest.blade.php`, `layouts/navigation.blade.php`: nuevo shell con marca Los Andes, topbar, búsqueda, navegación responsive, conmutación tema oscuro, menú móvil, componentes de feedback. En navegación, auditoría y logs están bajo `@role('ROL_ADMIN')`; cliente y facturas visibles con login (líneas 514–526).
- 🟡 `resources/views/components/{feedback,field,primary-button,secondary-button,danger-button,text-input,input-label,input-error}.blade.php`: componentes de mensajes, formulario, errores, botones, etc. (líneas 527–538).
- 🟡 `resources/views/auth/{login,register,forgot-password,reset-password,confirm-password,verify-email}.blade.php`: vistas de autenticación con layout invitado y formularios funcionales declarados (líneas 539–547). **POR VERIFICAR** compatibilidad `name`/`nombre` del modelo real `Usuario`.
- 🟡 `resources/views/profile/edit.blade.php`, `profile/partials/{update-profile-information-form,update-password-form,delete-user-form}.blade.php`: perfil, contraseña, eliminación de cuenta; el HTML advierte posible eliminación de facturas por relaciones. Confirmar que la validación del controlador use campos compatibles (líneas 548–551).
- 🟡 `resources/views/clientes/{index,create,edit,formulario}.blade.php`: tabla con activos/inactivos, botones desactivar/reactivar, formulario con búsqueda real RUC, validación y estado guardando (líneas 552–555).
- 🟡 `resources/views/logs/index.blade.php`, `auditoria/index.blade.php`: búsqueda, tablas/estados y diferenciales de auditoría; auditoría anunciada solo lectura/administrador (líneas 556–558).
- 🟡 `resources/views/facturas/{index,create,edit,formulario-factura,show}.blade.php`: listado de facturas con filtros, selección masiva y PDFs; editor seccionado (datos, costos, pagos, almacenaje, notas) con resumen sticky, pestañas para salidas y pagos, numeración de ingreso/MIC, facturas en PEN, borradores locales, modo estado manual/automático, gestión de períodos (líneas 572–607, 624).
- 🟡 `app/Http/Controllers/DashboardController.php` + `resources/views/dashboard.blade.php`: dashboard **con registros reales**, cifras por facturas del usuario (`id_usuario_creador`, `estado_sistema=1`), pendientes SUNAT, clientes activos, saldos, últimos registros y facturación por últimos cinco meses (líneas 609–623). Validar consistencia de sumas/casts/uso de memoria.

### 11. JavaScript V03: reglas funcionales documentadas
- 🟡 `resources/js/factura-calculator.js` **reescrito**: `round`, `money`, `dateToday`, `periods(inicio,fin,compartido,previous)`, `facturaEditor` (líneas 631–692).
- Períodos: grupos de hasta **30 días** (del día inicial al inicial+29), máximo 150, rango global máximo **10 años**. En modo `almacenaje_modo_compartido` el próximo período empieza el mismo día final anterior (`addDays(end, 0)`); en modo normal al siguiente (`addDays(end,1)`). **Atención:** revisar cuidadosamente si el día compartido duplica cobro o genera bucle con rangos pequeños. Reglas comerciales exactas fuera de esto: **POR VERIFICAR**.
- Estado sugerido en JS: con salidas, saldo `<=0` → `CANCELADO`, caso contrario `ADEUDADO`; sin salidas, pagos positivos → `PAGADO`, sin pagos → `PENDIENTE`. Comparar con lógica efectiva en `Factura.php` y los valores persistidos.
- Operaciones locales: agregar/eliminar salidas, pagos, períodos; cálculo de cargo por tipo, conversión de USD/PEN, saldo, confirmación antes de borrar/regenerar períodos, advertencias de importe máximo, pestañas que activan campos inválidos.
- Borradores de facturas persistidos en **`localStorage`**, clave `losandes.factura.<usuario>.<factura|new>`, detección de versión `updated_at`, restauración/descarte, autoguardado diferido (400 ms), aviso de navegación con cambios; borradores se eliminan cuando `draft_saved` reporta guardado (líneas 649–674 y 703). **Atención:** es almacenamiento en navegador, no backend ni multi-dispositivo.
- 🟡 `resources/js/app.js`: arranque de Alpine, componentes `shell`, `rucLookup`, `invoiceList` para cambiar estados masivos via fetch con CSRF y confirmaciones; conserva refresh de token CSRF cada 5 min con `/csrf-refresh` (líneas 693–706). La viabilidad de esta ruta y la forma de validación masiva quedan **POR VERIFICAR**.

### 12. PDF y comandos en este tramo
- 🟡 `resources/views/facturas/{pdf,pdf-multiple}.blade.php`, `resources/views/facturas/partials/{pdf-style,documento}.blade.php`: plantillas reestructuradas usando parciales, tamaño individual A4; en múltiple usa una tabla de cuatro documentos por hoja A4 (2×2) con estilo compacto. Totales desglosan ingreso y salidas; separan sumas de almacenaje en PEN y USD (líneas 707–717). **Revisar render real** y fidelidad al detalle contable.
- **Comandos ejecutados/declarados al final de este bloque:** `php artisan view:cache` y `npm run build` (líneas 719–720). Resultado, errores y correcciones se leen en el siguiente bloque; no presumir éxito.
- Otros comandos previos de diagnóstico: `php -m`, `git status`, `rg`, `Get-Content`, `git ls-remote`, `git push`, `git commit`; **no hay evidencia hasta esta línea de ejecución de `php artisan migrate`**.

### 13. Inventario de cambios (con evidencia en líneas 261–720)
- **Nuevos 🟡**: `config/facturacion.php`; `database/migrations/2026_10_23_000001_add_costos_v03.php`; `app/Models/FacturaAuditoria.php`; `app/Services/FacturaService.php`; `app/Http/Requests/{FacturaLoteRequest,ClienteRequest}.php`; `app/Http/Controllers/AuditoriaController.php`; `resources/views/components/{feedback,field}.blade.php`; `resources/views/auditoria/index.blade.php`; `resources/views/facturas/partials/{pdf-style,documento}.blade.php` (si antes no existían; **POR VERIFICAR**).
- **Editados/sobrescritos 🟡**: `app/Models/{Factura,FacturaSalida,Cliente}.php`; `app/Http/Requests/StoreFacturaRequest.php`; `app/Http/Controllers/{Factura,Cliente,Sunat,Log,Dashboard}Controller.php`; `routes/web.php`; `resources/css/app.css`; `resources/js/{app,factura-calculator}.js`; layouts, navegación, auth, profile, dashboard, clientes, facturas, logs y PDF citados arriba.
- **Crítico POR VERIFICAR**: los cambios se hicieron con scripts Python masivos y sustituciones de cadenas. Confirmar que se aplicaron a todos los fragmentos esperados, sin eliminar código/validaciones/endpoints no contemplados. La etiqueta 🟡 no implica que esté roto, solo que no hay prueba concluyente en este punto de lectura.

### 14. Estado al cierre del bloque 2
- **Cobertura:** secuencia completada hasta línea 720/1443. Se ha documentado código V03 propuesto y comandos lanzados, pero NO se conoce todavía el resultado de pruebas ni la tarea final de Codex.
- **Siguiente lectura obligatoria:** líneas 721–1080.

---
## Bloque 3: líneas 721–1080 — Correcciones, pruebas, migración pendiente y cierre V03

### 15. Entorno de pruebas aislado y correcciones a lo anterior
- ✅ **Resultado reportado por Codex:** `npm run build` y `php artisan view:cache` llegaron a compilar tras correcciones, y más tarde `php tests/smoke_v03.php` comprobó lógica central. El historial incluye varios intentos de los comandos antes de estabilizarse (líneas 721–829, 913–1064).
- 🟡 Codex generó `tests/Fixtures/schema.sqlite.sql` mediante transformación automática del DDL de `database/schema.sql` para correr pruebas de **SQLite en memoria**; eliminó/transformó sintaxis MySQL. `tests/TestCase.php` fuerza `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, crea esquema con fixture y ejecuta `up()` de migración V03. **Importante:** simulación útil pero **no equivale** a validar MySQL en el entorno real; una migración puede fallar por SQL generado específico de MySQL (líneas 721–807).
- 🟡 `database/factories/UserFactory.php` apunta a `App\Models\Usuario`, `app/Models/Usuario.php` expone `newFactory()`, y archivos `tests/Feature/**/*.php` fueron ajustados desde `App\Models\User` hacia `Usuario as User`; además se retiró `RefreshDatabase` y se cambió expectativa HTTP en `ExampleTest` (líneas 779–807). **POR VERIFICAR** si el conjunto PHPUnit heredado pasa íntegramente y sigue representando los contratos correctos.
- ✅ Codex reportó paso de linter `php -l` en `app/`, `config/`, `database/migrations/`, `database/factories/`, `tests/`; `php artisan route:list --except-vendor`; `git diff --check`, y detección de caracteres Unicode rotos (líneas 826–832, 943–961, 976–987, 1046–1064). **No son pruebas de navegador completas ni validan ausencia de regresiones**.
- ❌ Se detectó daño en codificación de caracteres (acentos, signos `¿`, separadores `·` o flechas aparecían como `?` o carácter de sustitución `�`) provocado durante generación/edición; Codex pasó scripts de reparación y un barrido UTF-8. Codex informó haber reparado tres separadores remanentes del formulario/detalle y `UTF-8 replacement scan OK` (líneas 721–757, 841–913, 1027–1064). Regla de prevención: usar **UTF-8 sin BOM** y no sustituir caracteres semánticos indiscriminadamente. **POR VERIFICAR** el aspecto visual real final.
- 🟡 Modificaciones adicionales a `app/Http/Requests/StoreFacturaRequest.php` y `app/Services/FacturaService.php` después del primer borrador (líneas 962–967), cuyo diff concreto no figura en el historial; estado final del código **POR VERIFICAR**.

### 16. SQL/migración: estrategia acordada y riesgo
- 🟡 Se añadió `database/sql/2026_10_23_front_v03.sql` (aplicación manual V03) y `database/sql/2026_10_23_front_v03_rollback.sql` (rollback manual); también se ajustó `database/migrations/2026_10_23_000001_add_costos_v03.php` (líneas 891–913).
- ✅ Codex reportó `php artisan migrate --pretend --path=database/migrations/2026_10_23_000001_add_costos_v03.php` como verificación de SQL que se ejecutaría sobre MySQL, pero **NO** ejecutó la migración en la BD activa (líneas 909, 994, 1054–1076).
- **Comando explícito indicado por Codex al usuario para el despliegue pendiente (NO EJECUTAR sin permiso/backups):**
  ```powershell
  php artisan migrate --path=database/migrations/2026_10_23_000001_add_costos_v03.php
  ```
- **No ejecutar `php artisan migrate` indiscriminadamente**: el historial indica migraciones anteriores no registradas y esquema preexistente cargado desde SQL; un migrate completo puede fallar o intentar crear objetos ya existentes.
- **POR VERIFICAR:** necesidad de `migrate --force` en entorno de producción, consistencia de versión/schema real, existencia previa de columnas/tablas nuevas, índices, expresión de subtotal `GENERATED STORED`, datos históricos y reversibilidad real de `down()`.

### 17. Pruebas funcionales/autenticación reportadas
- ✅ `tests/smoke_v03.php` (inicialmente 81 líneas, posteriormente ampliado): Codex afirma que pasa y comprueba costos de rampa/montacarga + almacenaje USD recalculado por backend, estado automático `ADEUDADO`, creación de historial de auditoría, separación de USD en PDF, roles y otras reglas (líneas 889–960 y 976–987).
- ✅ JS `periods()` y `round()` probados mediante Node en línea de comandos: período normal a 30 días, modo compartido con fin/inicio coincidentes y `round(0.1 + 0.2) === 0.3` (línea 944).
- ✅ HTTP mínimo reportado: servidor PHP local `php -S 127.0.0.1:8011 -t public`, `GET /up` y `GET /login`, verificando respuesta exitosa y presencia del título/identidad nueva en la página (líneas 945–951). **No demuestra flujo autenticado completo.**
- ✅ Codex afirmó `php artisan view:cache`, build Vite, PHP linter, smoke V03 y que la selección vacía de estado dispara recálculo y la selección explícita conserva el estado manual (líneas 976–1038).
- 🟡 Hay intento de ejecutar PHPUnit con `php vendor/phpunit/phpunit/phpunit --no-progress` (líneas 824–832), pero **NO consta resultado concluyente** del conjunto completo; no atribuir éxito no demostrado.
- 🟡 La prueba de concurrencia real multiusuario o colisión de borradores no se documentó; `version` se utiliza para advertir al restaurar draft, pero no consta control del servidor tipo `If-Match`/comparación de versión antes de actualizar. La frase de Codex “control de edición concurrente” necesita **POR VERIFICAR** (líneas 649–674 y 1066–1080).

### 18. Documentación y resultado de la entrega V03
- ✅ Codex **reporta** haber creado `IMPLEMENTACION_V03.md` (127 líneas inicialmente) que documenta cambios, archivos y procedimiento de despliegue (líneas 989–1007; contenido exacto **POR VERIFICAR**, no está adjunto en este traspaso).
- ✅ En su respuesta final (líneas 1066–1080 y siguientes por leer) Codex declaró terminada V03: frontend responsive con dark mode y navegación móvil, editor completo, auditoría admin, PDF A4 individual y lote 4/hoja, cálculos backend y borradores locales. **Esta declaración describe su criterio de finalización; no certifica validación exhaustiva de producción**.
- 🟡 El trabajo en curso a la línea 1080 consiste en entregar a usuario resumen de implementación, SQL/migraciones, inventario y estado de git. No inferir si hubo push ni nuevos requerimientos antes de leer el bloque final.

### 19. Cambios nuevos de este bloque (inventario adicional)
- ✅ reportados generados: `tests/Fixtures/schema.sqlite.sql`, `tests/smoke_v03.php`, `database/sql/2026_10_23_front_v03.sql`, `database/sql/2026_10_23_front_v03_rollback.sql`, `IMPLEMENTACION_V03.md`.
- 🟡 editados: `tests/TestCase.php`, `tests/Feature/**/*.php`, `database/factories/{UserFactory,FacturaFactory}.php`, `app/Models/Usuario.php`; adicionales en `StoreFacturaRequest.php`, `FacturaService.php`, `FacturaController.php`, `ClienteController.php`, migración V03, `resources/views/facturas/{formulario-factura,show}.blade.php`, `resources/js/factura-calculator.js` y `layouts/guest.blade.php`; scripts automáticos de codificación recorrieron varios directorios (listado de cambios exacto **POR VERIFICAR** con `git diff --name-status`).
- ✅ **Estado funcional reportado** de comprobaciones centrales; 🟡 **estado de despliegue** (migración no ejecutada en base activa); ❌ **deuda antigua persistente** SUNAT solo simulado y migraciones históricas no reproducibles directamente.

### 20. Estado al cierre del bloque 3
- **Cobertura:** 1–1080/1443 líneas leídas en orden. V03 fue declarada terminada por Codex y documentada con smoke tests, pero todavía no sabemos lo sucedido tras su respuesta final y tareas posteriores.
- **Siguiente paso de lectura:** líneas 1081–1443; después consolidar exactamente el último pedido, el último paso realizado y los pendientes prioritarios.

---
## Bloque 4: líneas 1081–1443 — Último estado: corrección integral de fidelidad V03 INCONCLUSA

### 21. Cierre de primera fase y petición de usuario que inicia segunda fase
- Codex informó en la entrega V03 (líneas 1066–1148) **73 entradas nuevas o modificadas** en el árbol, 43 rutas registradas, linter PHP, `smoke_v03.php`, compilación Blade/Vite, SQL `--pretend`, UTF-8, `git diff --check` y HTTP 200 en `/up` y `/login`.
- **Dato decisivo:** la primera implementación V03 **quedó LOCAL en `main` sin commit ni push**. Codex dijo literalmente: «Los cambios permanecen locales en `main`; todavía no hice commit ni push de esta implementación» (líneas 1147–1148). A partir de ahí tampoco se documenta push final.
- **Aclaración de pruebas:** el último informe precisa que **PHPUnit no estaba instalado en las dependencias locales** y se usó `tests/smoke_v03.php` de manera independiente (líneas 1131–1145); no se puede afirmar suite PHPUnit completa aprobada.
- **Nuevo pedido del usuario:** «Procede», adjuntando el documento **«CORRECCIÓN INTEGRAL DE FIDELIDAD VISUAL Y FUNCIONAL — LOSANDES_FACTURACION»** en `C:/Users/ahmed/.codex/attachments/1b9ceb71-797f-47a9-a5de-7b8970629e93/Texto pegado.txt` (líneas 1150–1155). El historial **NO incluye el texto íntegro de ese adjunto**: solo constan su nombre, ubicación y el hecho de que Codex lo leyó. El alcance fino y criterios de aceptación de ese documento son **POR VERIFICAR**. No inventarlos.
- Por este encargo posterior, la **tarea final relevante no es la migración** sino la **corrección visual/funcional para reproducir fielmente el HTML V03 en el sistema real** sin romper lógica backend, con comparación navegador/prototipo en desktop y móvil (líneas 1157–1443).

### 22. Hallazgos del diagnóstico de fidelidad
- Codex comparó estilos originales del HTML y el CSS migrado, estructura DOM, selectores, scripts del prototipo (`renderNav`, `buildContextDock`, `costPanel`, `invoiceForm`, `refreshSummary`, luego `dashboard`, `invoices`, `clients`, `editClient`, `details`, `audits`, `logs`, `profile`), y vistas Blade/Alpine (líneas 1157–1278).
- **Diagnóstico confirmado por el propio Codex (líneas 1279–1281):** los estilos CSS base de V03 coincidían casi completamente, **pero el markup Blade se había simplificado en exceso**. Faltaba la **barra contextual sticky del editor**; campos monetarios sin envoltorio/clase interior **`money-sign`** ubicaban **`S/` desalineado**; había discrepancias en iconos, densidad, textos auxiliares, panel financiero y selector de auditoría.
- **Error a NO repetir:** copiar CSS del HTML prototipo sin copiar también su jerarquía DOM, clases y estados NO reproduce la fidelidad visual; no reemplazar estructuras ricas del prototipo por versiones Blade mínimas que cambian comportamiento.
- La corrección se planteó sobre el frontend dejando intacto el backend operacional; no hay evidencia en este tramo de nuevas migraciones o cambio de modelos.

### 23. Entorno de pruebas visuales y evidencias
- 🟡 `tests/visual/setup.php`: crea/prepara entorno SQLite aislado con **datos de prueba**, sin tocar la BD de operaciones (líneas 1282–1297; tres intentos de ajuste/ejecución).
- 🟡 Arranque de prueba registrado:
  ```powershell
  php artisan config:clear
  # En PowerShell, configurar APP_ENV=testing, DB_CONNECTION=sqlite,
  # DB_DATABASE=<ruta real a storage/framework/visual-v03.sqlite>,
  # CACHE_STORE=array, SESSION_DRIVER=file, QUEUE_CONNECTION=sync.
  php artisan serve --host=127.0.0.1 --port=8012
  ```
  No usar esta configuración para operar sobre datos reales. La ruta exacta de DB depende de instalación y es **POR VERIFICAR**.
- 🟡 Instalación de herramienta visual ad hoc: `npm install --no-save --package-lock=false playwright-core`; capturador `tests/visual/capture.mjs` escrito/ajustado hasta funcionar (líneas 1298–1321).
- ✅ Codex reporta haber ejecutado `node tests\visual\capture.mjs antes`, visto **4 imágenes** y leído `docs/evidencias-v03/antes/metrics.json` (líneas 1309–1331). Las imágenes/JSON no están adjuntos aquí y sus métricas exactas son **POR VERIFICAR**.
- 🟡 Después de primera corrección estructural ejecutó `npm run build`, `php -l tests\visual\setup.php`, `php artisan view:clear; php artisan view:cache`, `node tests\visual\capture.mjs intermedio`, leyó `storage/logs/laravel.log`, detectó `Undefined constant`/problema en componente Blade dinámico, corrigió una línea de `formulario-factura.blade.php` y volvió a compilar/capturar (líneas 1351–1373). Codex vio **3 imágenes** y abrió `docs/evidencias-v03/intermedio/metrics.json` (líneas 1374–1381). **No consta captura final `despues`**.
- **POR VERIFICAR:** comandos de Playwright realmente finalizaron sin errores de consola, sesión/cookies/servidor PHP, medición de diferencias por pantallas y flujo de formularios de extremo a extremo.

### 24. Archivos editados en la CORRECCIÓN DE FIDELIDAD (la fase activa al terminar el chat)
- 🟡 **Nuevos:** `resources/views/components/amount-control.blade.php` (envoltorio reutilizable de importe con moneda alineada dentro); `resources/views/components/icon.blade.php` (iconografía); `tests/visual/setup.php`; `tests/visual/capture.mjs`; salidas de evidencia `docs/evidencias-v03/antes/metrics.json` y `docs/evidencias-v03/intermedio/metrics.json` (sus snapshots y capturas reales **POR VERIFICAR**).
- 🟡 **Reescritos:** `resources/views/layouts/app.blade.php`, `resources/views/layouts/navigation.blade.php`, `resources/views/facturas/formulario-factura.blade.php` (~243 líneas reportadas tras reconstrucción), `resources/js/factura-calculator.js`, `resources/css/app.css` (líneas 1334–1351).
- 🟡 **Objetivo de la primera corrección estructural completada según Codex:** navegación con iconos, encabezados contextuales, barra sticky dinámica del editor, moneda dentro del campo, estados de guardado, panel financiero fiel, formas compactas de pagos y almacenajes. Luego compiló/capturó intermedio; no hay aceptación visual formal del usuario.
- 🟡 **Segunda reescritura de pantallas**, después de la captura intermedia: `resources/js/app.js` (122 líneas), `resources/views/dashboard.blade.php` (46), `resources/views/facturas/index.blade.php` (53), `resources/views/clientes/{formulario,create,edit,index}.blade.php`, `resources/views/auditoria/index.blade.php` (45), `resources/views/logs/index.blade.php`, `resources/views/facturas/show.blade.php` (52), `resources/views/profile/edit.blade.php`, `resources/views/layouts/guest.blade.php` (12), y más ajustes `resources/css/app.css` (líneas 1382–1437).
- **Advertencia de interpretación:** «Deleted + Wrote» en el registro de Codex indica reemplazar el archivo, **no** eliminarlo definitivamente. Las líneas de scripts no muestran todo el contenido de esas nuevas vistas; desempeño final **POR VERIFICAR**.

### 25. Tarea EXACTA y último paso registrado
- **Tarea activa última:** completar la **corrección integral de fidelidad visual y funcional** exigida en el adjunto, tomando `LOSANDES_FACTURACION_DEMO_V03_STICKY.html` como especificación; comparar prototipo vs aplicación por pantallas y breakpoints, corregir frontend y validar Blade, Alpine, cálculos, navegación y flujos sin tocar MySQL operativo.
- **Último paso realizado en el historial:** tras ver la captura `intermedio`, Codex reescribió/sincronizó dashboard, listado y detalle de facturas, directorio y formulario de clientes, auditoría, logs, perfil y layout guest; **la última acción concreta fue** `Wrote ./resources/css/app.css (+1 -0)` (línea **1436**, junto con lote de edits hasta ese punto). El historial concluye en **línea 1443** con un **System error por límite de uso**, sin mensaje de entrega de esa segunda ronda, pruebas finales ni aprobación del usuario.
- **No afirmar terminado:** quedaron **sin verificar** build/cache/smoke y capturas comparativas DESPUÉS del segundo lote de cambios; no consta git commit ni push de esas correcciones, ni ejecución de migración V03 en MySQL real.

### 26. Inventario de estado POR ARCHIVO, acumulado (según relato, no comprobación real)
**Convención en este inventario:** ✅ = la fase anterior reportó terminado; 🟡 = última modificación sin validación final o ejecución pendiente; ❌ = problema confirmado en una fase anterior/no acreditado como resuelto. Todos los archivos marcados aquí requieren contrastarse con el repositorio antes de implementar nuevas tareas.

| Archivo | Estado al corte | Papel y observación |
|---|---|---|
| `LOSANDES_FACTURACION_DEMO_V03_STICKY.html` | ✅ referencia | Especificación visual y funcional aprobada, no reescribir sin instrucción |
| `.gitignore` | ✅ reportado | Excluye secretos/artefactos; excepción posterior permite dump sensible versionado |
| `database/schema.sql` | ✅ reportado | DDL extractado del dump, no migraciones completas |
| `database/backups/dbfacturacion2.sql` | ✅ publicado / ❌ riesgo | Dump completo subido a remoto, datos sensibles |
| `database/backups/README.md` | ✅ reportado | Restauración del dump |
| `config/facturacion.php` | ✅ V03 reportado | Tarifas/catálogos de conceptos de ingreso y salida |
| `database/migrations/2026_10_23_000001_add_costos_v03.php` | 🟡 despliegue | Preparada; sin aplicar en BD real |
| `database/sql/2026_10_23_front_v03.sql` | 🟡 despliegue | SQL manual alternativo sin aplicar |
| `database/sql/2026_10_23_front_v03_rollback.sql` | 🟡 despliegue | Rollback manual no probado en BD real |
| `app/Models/Factura.php` | ✅ V03 reportado | Cálculo de total/estado, campos costos |
| `app/Models/FacturaSalida.php` | ✅ V03 reportado | Subtotales de salidas |
| `app/Models/FacturaAuditoria.php` | ✅ V03 reportado | Historial JSON de solo lectura |
| `app/Models/Cliente.php` | ✅ V03 reportado | Relación a facturas |
| `app/Models/Usuario.php` | ✅ V03 reportado | Factory del usuario real |
| `app/Services/FacturaService.php` | ✅ V03 reportado | Transacciones y auditoría; revisar borrado/recreación de filas |
| `app/Services/GraphPeruService.php` | ✅ previo reportado | Consulta RUC, sin cambios mostrados |
| `app/Http/Requests/StoreFacturaRequest.php` | ✅ V03 reportado | Validación y cálculo servidor; retest recomendado |
| `app/Http/Requests/FacturaLoteRequest.php` | ✅ V03 reportado | Validación de selección masiva |
| `app/Http/Requests/ClienteRequest.php` | ✅ V03 reportado | RUC único y nombre obligatorio |
| `app/Http/Controllers/FacturaController.php` | ✅ V03 reportado | CRUD, PDF, bulk, autorización |
| `app/Http/Controllers/ClienteController.php` | ✅ V03 reportado | CRUD, búsqueda, reactivación |
| `app/Http/Controllers/DashboardController.php` | ✅ V03 reportado | Indicadores con BD real del usuario |
| `app/Http/Controllers/AuditoriaController.php` | ✅ V03 reportado | Pantalla de auditoría admin |
| `app/Http/Controllers/LogController.php` | ✅ V03 reportado | Logs y búsqueda |
| `app/Http/Controllers/SunatController.php` | 🟡 | Añadida autorización; envío SUNAT real sigue ❌ pendiente |
| `app/Console/Commands/EnviarFacturasPendientes.php` | ❌ incompleto previo | Automatización simula/intenta, no envía SUNAT real |
| `routes/web.php` | ✅ V03 reportado | Rutas y middleware admin |
| `resources/css/app.css` | 🟡 última edición | CSS V03, corrección visual aún sin retest final |
| `resources/js/app.js` | 🟡 última edición | Shell, AJAX y comportamientos; reescrito tras captura intermedia |
| `resources/js/factura-calculator.js` | 🟡 última edición | Editor y períodos; ampliar smoke después del último cambio |
| `resources/views/layouts/app.blade.php` | 🟡 última edición | Shell y topbar/contexto |
| `resources/views/layouts/guest.blade.php` | 🟡 última edición | Layout de invitado |
| `resources/views/layouts/navigation.blade.php` | 🟡 última edición | Sidebar/nav/iconos |
| `resources/views/components/amount-control.blade.php` | 🟡 | Importe con `S/` alineado |
| `resources/views/components/icon.blade.php` | 🟡 | Iconos reutilizables |
| `resources/views/components/feedback.blade.php` | ✅ V03 reportado | Errores/flash |
| `resources/views/components/field.blade.php` | ✅ V03 reportado | Campos `old` y errores |
| `resources/views/components/{primary-button,secondary-button,danger-button,text-input,input-label,input-error}.blade.php` | ✅ V03 reportado | Componentes Blade utilitarios; comprobar compatibilidad |
| `resources/views/auth/{login,register,forgot-password,reset-password,confirm-password,verify-email}.blade.php` | ✅ V03 reportado | Formularios de acceso y recuperación; no constan cambios segunda ronda |
| `resources/views/profile/edit.blade.php` | 🟡 última edición | Perfil de usuario |
| `resources/views/profile/partials/{update-profile-information-form,update-password-form,delete-user-form}.blade.php` | ✅ V03 reportado | Forms de perfil y cuenta |
| `resources/views/dashboard.blade.php` | 🟡 última edición | Dashboard más fiel al HTML |
| `resources/views/clientes/index.blade.php` | 🟡 última edición | Listado/directorio |
| `resources/views/clientes/create.blade.php` | 🟡 última edición | Nuevo cliente |
| `resources/views/clientes/edit.blade.php` | 🟡 última edición | Edición cliente |
| `resources/views/clientes/formulario.blade.php` | 🟡 última edición | Campos/búsqueda RUC |
| `resources/views/logs/index.blade.php` | 🟡 última edición | Vista de logs |
| `resources/views/auditoria/index.blade.php` | 🟡 última edición | Auditoría de costos/su selector |
| `resources/views/facturas/index.blade.php` | 🟡 última edición | Lista, selección masiva, filtros |
| `resources/views/facturas/create.blade.php` | ✅ V03 reportado | Include del formulario |
| `resources/views/facturas/edit.blade.php` | ✅ V03 reportado | Include del formulario |
| `resources/views/facturas/formulario-factura.blade.php` | 🟡 última edición | Editor revisado con barra sticky, controles monetarios |
| `resources/views/facturas/show.blade.php` | 🟡 última edición | Detalle de factura |
| `resources/views/facturas/pdf.blade.php` | ✅ V03 reportado | PDF individual A4 |
| `resources/views/facturas/pdf-multiple.blade.php` | ✅ V03 reportado | 4 por hoja A4 |
| `resources/views/facturas/partials/pdf-style.blade.php` | ✅ V03 reportado | Estilos PDF |
| `resources/views/facturas/partials/documento.blade.php` | ✅ V03 reportado | Fragmento PDF compartido, USD separado |
| `database/factories/UserFactory.php` | ✅ V03 reportado | Factory adaptada a `Usuario` |
| `database/factories/FacturaFactory.php` | ✅ V03 reportado | Soporte a pruebas |
| `tests/TestCase.php` | ✅ V03 reportado | Bootstrap SQLite aislado |
| `tests/Fixtures/schema.sqlite.sql` | ✅ V03 reportado | Esquema SQLite de pruebas derivado del SQL |
| `tests/Feature/Auth/*.php`, `tests/Feature/ProfileTest.php`, `tests/Feature/ExampleTest.php` | 🟡 | Adaptadas, pero suite PHPUnit completa NO disponible |
| `tests/smoke_v03.php` | ✅ fase inicial | Smoke independiente pasó antes de últimos cambios UI |
| `tests/visual/setup.php` | 🟡 | Datos demo / BD visual aislada |
| `tests/visual/capture.mjs` | 🟡 | Capturas antes/intermedio, no resultado final |
| `docs/evidencias-v03/antes/metrics.json` | ✅ evidencias referidas | Metadatos previos, no adjuntos |
| `docs/evidencias-v03/intermedio/metrics.json` | ✅ evidencias referidas | Medidas tras primer ajuste, no adjuntos |
| `IMPLEMENTACION_V03.md` | ✅ primera fase | Guía parcial/desactualizable después de segunda ronda; actualizar solo tras aprobación |

### 27. Prioridades para el siguiente ingeniero, sin ejecutar todavía
1. **P0 / Seguridad y resguardo:** comprobar visibilidad y exposición histórica del dump `database/backups/dbfacturacion2.sql`; planificar resguardo de datos y mitigación/rotación de sesiones/secretos si corresponde, previa autorización. En paralelo preservar estado de trabajo sin sobreescrituras ni commits accidentales.
2. **P0 / Verificación del punto exacto de relevo:** abrir repositorio y revisar `git status --short`, `git branch --show-current`, diff, últimos commits y si existen los archivos reseñados. Confirmar que la segunda ronda de reescrituras está físicamente en el workspace; contrastar contra el adjunto original de «CORRECCIÓN INTEGRAL…» y el HTML de referencia; NO asumir presencia porque el historial la menciona.
3. **P1 / Validación de segunda ronda:** ejecutar tras permiso para operar en proyecto `php -l`, `php artisan view:clear && php artisan view:cache`, `npm run build`, `php tests/smoke_v03.php`, `php artisan route:list`, pruebas HTTP y navegador con BD **aislada**, validando logs y errores Alpine/JS. **En esta fase de toma de contexto NO ejecutar ni editar.**
4. **P1 / Fidelidad visual verificable:** comparar el prototipo y app por separado en desktop/móvil para dashboard, clientes, listado/detalle/edición de facturas, auditoría admin, logs, autenticación y perfil; completar evidencias `despues`, métricas, revisión de iconos, contexto sticky, moneda dentro de input, panel financiero, filtros y densidad. Arreglar diferencias solo cuando autorices implementar.
5. **P1 / Integridad operativa:** demostrar con tests guardado/edición de factura y relaciones, tipo de cambio, pagos/saldos, estado manual/automático, auditoría de costos solo admin, seguridad por propietario, CSRF, borradores y manejo de datos existentes. Probar error de Alpine/Blade `Undefined constant` que surgió y supuestamente se corrigió.
6. **P1 / Migración segura:** comparar schema real MySQL con V03 (cargas existentes, PK y subtotales calculados); verificar backup, plan `--path`, SQL manual y rollback reversible; aplicar **solo tras autorización explícita**, sin `migrate` global ni importación destructiva.
7. **P2 / Documentación y entrega:** actualizar `IMPLEMENTACION_V03.md` con última fase, lista exacta de archivos/capturas, bugs corregidos y pruebas ejecutadas; decidir commit/push solo después de aprobación. README y pipeline de PHPUnit siguen pendientes por el diagnóstico.
8. **P2 / Deuda previa:** evaluar SUNAT real, política de datos versionados/backup y las migraciones históricas (fuera de la corrección visual salvo instrucción expresa).

### 28. Dudas y ambigüedades a confirmar (NO responder con suposiciones)
- **Adjunto faltante:** ¿se podrá disponer del texto íntegro `Texto pegado.txt` de «CORRECCIÓN INTEGRAL DE FIDELIDAD VISUAL Y FUNCIONAL» cuando se permita trabajar en el proyecto? Sin él no puede afirmarse fidelidad total a los criterios del usuario.
- **Workspace actual:** ruta local registrada en historial pero no montada aquí. ¿El árbol local de Codex sigue con los cambios sin commit? ¿Existe otra rama/copia con correcciones posteriores? **POR VERIFICAR**.
- **Último diff:** el historial indica 73 entradas antes de una segunda tanda considerable; **número de archivos sucios final POR VERIFICAR** y podría ser mayor. No hay SHA de la implementación V03 ni push documentado después de `d0c9a99`.
- **Fidelidad y layout:** evidencias JSON e imágenes `antes`/`intermedio` no adjuntas; faltan comparación `despues` y aprobación visual. ¿Qué niveles de similitud fueron exigidos en el documento original? **POR VERIFICAR**.
- **Modelo y datos:** compatibilidad de estados `PAGADO`/`CANCELADO`/`ADEUDADO`/`PENDIENTE`, valor `estado_manual`, rangos de 30 días compartidos y PDFs deben comprobarse contra código real y datos de prueba, no deducirse.
- **Operación:** migración V03, respaldo de BD y despliegue a remoto/servidor siguen **pendientes de aprobación**; verificación de publicación sensible debe gestionarse responsablemente.

### 29. Instrucciones operativas para preservar el relevo
- No cambiar código, BD ni repositorio durante la reconstrucción de contexto. Este `CONTEXT_STATE.md` es el único artefacto generado aquí.
- La fuente probatoria es **únicamente** `conversacion.MD`; no se han leído los archivos de proyecto, el HTML o el adjunto de correcciones en el workspace original. No convertir afirmaciones de Codex en verificaciones independientes.
- Para retomar tras autorización: empezar por confirmar árbol git y documentos fuente, **continuar desde el último estado registrado en línea 1436** en vez de volver a rehacer el frontend. Terminar la verificación/ajustes faltantes y documentar pruebas sin alterar datos de producción.
- **Estado final de reconstrucción:** historial leído completamente y por orden, **1443/1443 líneas**, cuatro bloques de 360, 360, 360 y 363 líneas. Se actualizaron la cabecera y las notas de memoria después de cada bloque, agregando solo hallazgos nuevos.

## Corrección de continuidad — verificación del respaldo sensible (2026-10-23)

- Se verificó el repositorio remoto `Aakhtar004/LOSANDES_FACTURACION`: actualmente figura como **privado**.
- Se confirmó que `database/backups/dbfacturacion2.sql` está versionado en el commit remoto `d0c9a998cb68d033dff32baceba1f03556f4f74d` y contiene estructura y datos sensibles según `database/backups/README.md`. El archivo permanece en el working tree y en el historial porque el propietario autorizó únicamente prevención local en esta etapa.
- Se añadió `/database/backups/*.sql` a `.gitignore` para evitar que nuevos dumps SQL se agreguen accidentalmente. Esta regla no deja de rastrear el archivo ya versionado ni purga el historial remoto.
- No se modificó MySQL, no se ejecutaron migraciones, no se eliminaron respaldos y no se reescribió Git. La purga histórica y la rotación de credenciales/sesiones siguen pendientes de autorización explícita.
- Se confirmó que SUNAT queda fuera del alcance de esta continuidad; la implementación simulada existente no fue modificada.
- Validaciones realizadas en esta etapa: repositorio remoto privado confirmado mediante GitHub; commit del dump confirmado; no se ejecutaron operaciones destructivas ni cambios de base de datos.
- **Siguiente paso recomendado:** restaurar/instalar dependencias de desarrollo en un entorno controlado y ejecutar PHPUnit, o preparar un procedimiento separado para purga histórica si el propietario lo autoriza.

## Validación técnica V03 — entorno, aislamiento y pruebas (2026-10-23)

### Entorno confirmado

- PHP CLI: `8.2.12` desde `C:\xampp\php\php.exe`.
- Composer: `2.8.9`.
- Laravel: `12.48.1` según `php artisan about`.
- Node.js: `v22.16.0`.
- npm: `11.6.0`.
- Extensiones necesarias verificadas: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `xml`, `dom`, `fileinfo`, `curl`, `zip`, entre otras.
- `composer.json`, `composer.lock`, `package.json` y `package-lock.json` están presentes.
- `composer validate` confirmó que `composer.json` es válido, pero informó que `composer.lock` no está sincronizado con el manifiesto. No se ejecutó `composer update` ni se modificaron versiones.
- `composer install --no-interaction --prefer-dist --no-progress --no-scripts` restauró las dependencias fijadas por el lock, incluyendo PHPUnit `11.5.49`. Se instalaron 36 paquetes y no se modificaron `composer.json` ni `composer.lock`.
- `vendor/bin/phpunit` ahora existe y `composer check-platform-reqs` pasa en PHP 8.2.12.

### Seguridad y aislamiento de pruebas

- El `.env` local apunta a MySQL/Laragon (`DB_CONNECTION=mysql`, host local y base `db_facturacion2`), por lo que no se utilizó para PHPUnit.
- `phpunit.xml` fuerza `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, cache array, sesión array y cola sync.
- `tests/TestCase.php` contiene una guardia explícita que lanza una excepción si la conexión no es SQLite en memoria. Los 25 tests atravesaron esta guardia, por lo que no se usó MySQL/Laragon ni datos reales.
- `php artisan about` ejecutado con variables de prueba explícitas confirmó base `sqlite`, cache `array`, sesión `array` y cola `sync`.
- No se ejecutaron migraciones contra MySQL, no se limpió la base real y no se introdujeron datos ficticios en ella.

### Pruebas ejecutadas

- ✅ `composer install` desde lock, sin scripts.
- ✅ `composer check-platform-reqs`.
- ✅ `php artisan about` con entorno aislado.
- ✅ `php artisan route:list --except-vendor` con entorno aislado: 45 rutas.
- ✅ `php tests/smoke_v03.php`: `Smoke V03 OK`.
- ✅ PHPUnit: `25 tests`, `57 assertions`, `23` tests correctos.
- ❌ PHPUnit: `2` errores en `EmailVerificationTest`.
- ✅ Descubrimiento PHPUnit: 25 tests disponibles.

### Error confirmado

- ❌ Verificación de correo: `test_email_can_be_verified` y `test_email_is_not_verified_with_invalid_hash` fallan antes de realizar la solicitud porque `URL::temporarySignedRoute()` no recibe el parámetro `id`.
- Causa probable confirmada por inspección: `app/Models/Usuario.php` usa `id_usuario` como clave primaria, pero `tests/Feature/Auth/EmailVerificationTest.php` construye ambas URLs usando `$user->id`. El atributo `id` es nulo para este modelo.
- El defecto está en la adaptación de las pruebas/modelo de autenticación, no en una prueba de conexión a MySQL. No se corrigió durante esta fase.

### Estado V03 por evidencia

- ✅ Cálculo central de costos, almacenaje USD, estado, auditoría y separación USD en PDF: cubierto por `tests/smoke_v03.php`, ejecutado correctamente.
- ✅ Integración sintáctica y registro de rutas: verificados previamente y repetidos en entorno aislado.
- ✅ Inicialización Laravel y compilación Blade/Vite: verificadas previamente; no se detectaron cambios de dependencias que alteren esta conclusión.
- 🟡 Formularios completos de creación/edición de facturas: vistas y reglas existen, pero no hay tests HTTP específicos de factura.
- 🟡 Rampa y montacarga en ingresos/salidas: cálculo aislado verificado; persistencia HTTP/MySQL real pendiente.
- 🟡 Auditoría exclusiva de `ROL_ADMIN`: middleware/ruta y smoke de middleware verificados; acceso HTTP con usuarios de ambos roles pendiente.
- 🟡 Borradores locales: referencias a `localStorage` y recuperación existen en `resources/js/factura-calculator.js`; no existe prueba de navegador automatizada ejecutada en esta fase.
- 🟡 Estados manuales/automáticos: parte del cálculo está en smoke, pero faltan casos HTTP de selección manual, edición y datos históricos.
- 🟡 PDFs individual/múltiple: plantillas A4 y separación USD están presentes; generación binaria y paginación real no fueron probadas.
- 🟡 Responsive/interactividad: la integración visual está implementada, pero no hubo captura/navegador final durante esta fase.
- ⚪ Persistencia y migración contra MySQL/Laragon: pendientes deliberadamente; requieren una base aislada separada de la real.

### Riesgos y plan de corrección

1. **P1 — Autenticación/pruebas:** corregir la discrepancia `id`/`id_usuario` en las pruebas de verificación de correo y ejecutar nuevamente PHPUnit.
2. **P1 — Cobertura de facturas:** añadir pruebas aisladas para creación/edición, salidas múltiples, pagos, almacenaje PEN/USD, rampa/montacarga, estados y transacciones.
3. **P1 — Autorización:** añadir pruebas HTTP de propietario, administrador y usuario común para facturas y auditoría.
4. **P1 — MySQL aislado:** levantar una base de prueba separada en Laragon, restaurar estructura/copia no real y validar migración V03 y rollback sin tocar `db_facturacion2`.
5. **P2 — PDFs y navegador:** probar generación real de PDF, A4, cuatro documentos por hoja, borradores y responsive.
6. **P2 — Dependencias:** resolver la discrepancia manifiesto/lock mediante revisión explícita; no ejecutar `composer update` sin autorización.

SUNAT continúa explícitamente fuera del alcance y no fue modificada.

## Corrección de PHPUnit y ampliación V03 — 2026-10-24

### Corrección aplicada

- Se corrigieron las dos pruebas de `tests/Feature/Auth/EmailVerificationTest.php` para construir la URL firmada con `$user->getKey()` en lugar de `$user->id`.
- La corrección respeta la clave primaria real `id_usuario` de `app/Models/Usuario.php`; no se modificó el modelo, la autenticación ni las rutas.
- Se confirmó inicialmente el fallo de concurrencia de la nueva prueba por la resolución de timestamps de SQLite. Se ajustó únicamente el fixture de prueba para guardar una versión posterior explícita con `saveQuietly()`. No se cambió el control de versión de producción.

### Cobertura agregada

- Se creó `tests/Feature/FacturaV03Test.php` con cinco pruebas HTTP aisladas:
  - creación y consulta de una factura;
  - persistencia de ingresos, dos salidas, almacenaje USD y pago;
  - cálculo de `monto_total_calculado`, `monto_base`, `monto_pen`, subtotales y estado;
  - edición con recálculo server-side y estado manual;
  - autorización por propietario;
  - acceso exclusivo de `ROL_ADMIN` a auditoría;
  - rechazo de versión obsoleta sin sobreescribir el cambio concurrente.
- La cobertura usa exclusivamente `SQLite :memory:` y el esquema fixture cargado por `Tests\TestCase`; no toca MySQL/Laragon ni `db_facturacion2`.

### Resultados verificados

- ✅ PHPUnit completo: `30 tests`, `90 assertions`, todos correctos.
- ✅ Suite focalizada autenticación + V03: `8 tests`, `34 assertions`, todos correctos.
- ✅ Suite V03: `5 tests`, `30 assertions`, todos correctos.
- ✅ `tests/smoke_v03.php`: `Smoke V03 OK`.
- ✅ Sintaxis PHP de las pruebas modificadas.
- ✅ `git diff --check`.
- ✅ Verificación de creación, consulta, edición, persistencia de relaciones, cálculos PEN/USD, rampa, montacarga, auditoría, roles, propietario y control de versión.

### Archivos modificados en esta fase

- `tests/Feature/Auth/EmailVerificationTest.php`
- `tests/Feature/FacturaV03Test.php`
- `CONTEXT_STATE.md`

No se modificaron modelos, controladores, vistas, JavaScript, migraciones, configuración MySQL, SUNAT, respaldo sensible ni historial Git.

### Estado actualizado

- ✅ PHPUnit y smoke V03 confiables para el entorno SQLite aislado.
- ✅ Errores confirmados de verificación de correo corregidos en las pruebas.
- ✅ Cobertura HTTP prioritaria de facturación y autorización agregada.
- 🟡 Integridad de rollback/transacción ante errores de persistencia no está cubierta por un caso que fuerce una excepción interna.
- 🟡 Generación binaria de PDF, navegador/responsive y borradores `localStorage` siguen sin validación automatizada.
- ⚪ Compatibilidad de migración y datos históricos con MySQL/Laragon sigue pendiente y debe probarse solo en una base separada.
- 🟡 `composer.lock` continúa desincronizado con `composer.json`; no se ejecutó `composer update`.

### Siguiente etapa

1. Preparar una base MySQL de prueba separada de `db_facturacion2` y validar la migración V03, columnas generadas, datos existentes anonimizados y rollback.
2. Añadir una prueba explícita de rollback transaccional provocando una excepción controlada en un entorno aislado.
3. Validar PDF real y flujo browser, sin modificar el diseño V03.
4. Revisar la discrepancia `composer.json`/`composer.lock` por separado, sin actualizar dependencias automáticamente.

SUNAT continúa fuera del alcance y no fue modificada.

## Auditoría y actualización integral de esquema V03 — 2026-10-24

### Diferencias detectadas

- `database/schema.sql` representaba el esquema anterior: no incluía `costo_ing_rampa`, `costo_ing_montacarga`, `costo_sal_rampa`, `costo_sal_montacarga`, `estado_manual` ni `tb_facturas_auditoria`.
- El subtotal generado de `tb_facturas_salida` no sumaba rampa ni montacarga.
- La tabla `tb_configuracion` tenía `id_config` con default `0` y `valor` restringido a un enum de `1/0`, aunque el modelo/seeder usan claves y valores configurables. El esquema final de instalación usa `AUTO_INCREMENT`, valor de texto y unicidad de `llave`.
- La migración histórica `2026_02_25_153850_create_tb_facturas_almacenaje_table.php` solo crea `id` y timestamps, incompatible con `FacturaAlmacenaje` y con los campos de períodos/montos. No se modificó porque puede haber sido ejecutada en instalaciones existentes.
- El fixture SQLite de pruebas sigue siendo una base legacy controlada a la que se aplican las migraciones V03 durante `Tests\TestCase`; no se sustituyó por el esquema SQL MySQL porque sus columnas generadas y dialecto son distintos.
- El esquema SQL incluye tablas Laravel, permisos, sesiones, auditorías generales, logs, clientes, usuarios, facturas, almacenajes, pagos y salidas. No se agregaron clientes, facturas, pagos, usuarios ni credenciales.

### Cambios implementados

- `database/schema.sql` ahora representa la estructura final V03 de instalación nueva:
  - costos de rampa y montacarga de ingreso/salida;
  - `estado_manual`;
  - subtotal generado con costos V03;
  - `tb_facturas_auditoria` con índices y claves foráneas;
  - configuración con clave autoincremental y llave única.
- Se creó `database/migrations/2026_10_24_000001_reconcile_legacy_schema.php`.
  - Crea la tabla de almacenaje completa si no existe.
  - Si detecta la tabla legacy incompleta vacía, la reemplaza por la estructura correcta.
  - Si detecta datos en esa tabla incompleta, lanza una excepción y no los elimina ni transforma.
  - Comprueba columnas V03 faltantes y crea auditoría si aún no existe.
  - Su `down()` solo elimina la auditoría que puede pertenecer a esta reconciliación; no elimina columnas V03 administradas por la migración original.
- Se creó `database/sql/2026_10_24_v03_columns.sql` para columnas/auditoría en actualización manual. Verifica cada columna antes de agregarla y actualiza el subtotal generado. No repara automáticamente una tabla legacy de almacenaje con datos.
- `IMPLEMENTACION_V03.md` documenta instalación nueva desde `schema.sql`, actualización anterior mediante migración o SQL manual, orden de ejecución y límites.
- No se modificaron migraciones históricas, modelos funcionales, frontend, SUNAT, respaldo ni base real.

### Validación realizada

- ✅ PHP lint de la migración nueva.
- ✅ Prueba de migración de reconciliación sobre SQLite aislado con esquema V03.
- ✅ Reparación de una tabla de almacenaje legacy vacía en SQLite aislado.
- ✅ Protección: la migración aborta al encontrar datos en una tabla legacy incompleta.
- ✅ Comprobación estática de tokens/estructuras V03 en `database/schema.sql`.
- ✅ PHPUnit completo: `30 tests`, `92 assertions`, todos correctos.
- ✅ `tests/smoke_v03.php`: `Smoke V03 OK`.
- ✅ `git diff --check`.
- ⚪ MySQL real no estaba disponible: no había proceso Laragon/MySQL activo ni cliente `mysql` en PATH. Existe el binario de XAMPP, pero no se inició servidor ni se creó una base temporal. No se declara validación MySQL.

### Procedimientos vigentes

- Instalación nueva: crear una base vacía aislada, importar `database/schema.sql`, ejecutar `ConfiguracionSeeder` contra esa base y construir assets; no ejecutar las migraciones históricas sobre las mismas tablas.
- Actualización anterior: crear copia separada, revisar `migrations`, ejecutar la migración V03 original solo cuando corresponda y después `2026_10_24_000001_reconcile_legacy_schema.php`; alternativamente usar `database/sql/2026_10_24_v03_columns.sql` para columnas/auditoría, nunca ambos sobre los mismos cambios.
- La reparación de una tabla legacy con datos queda deliberadamente detenida para revisión manual. Esto protege registros históricos frente a una conversión destructiva no verificada.

### Riesgos pendientes

- El esquema final SQL y las migraciones siguen siendo dialectos distintos; la migración V03 original no es idempotente frente a una base ya importada desde el esquema final. El procedimiento documentado evita combinar ambos caminos.
- La creación de claves foráneas de auditoría y la columna generada deben validarse en una instancia MySQL real.
- `composer.lock` continúa desincronizado con `composer.json`.
- Persisten pendientes de PDF binario, navegador/responsive y datos históricos MySQL.
- SUNAT permanece fuera del alcance y no fue modificada.

## Auditoría incremental de la base histórica — 2026-10-24

### Destino y discrepancia de configuración

Se comprobó que MySQL 8.4.3 está activo en `127.0.0.1:3306` y que existe la
base original `db_facturacion2`. La auditoría de esa base fue exclusivamente
de lectura. El `.env` actual contiene `DB_DATABASE=losandes_v03_manual_20261024`,
no `db_facturacion2`, a diferencia de la documentación previa. Ese archivo
no fue modificado; la discrepancia debe resolverse explícitamente antes de
usar Laravel contra la base histórica.

### Estado real auditado

Conteos exactos de `db_facturacion2`:

- `tb_facturas`: 118.
- `tb_facturas_salida`: 174.
- `tb_facturas_almacenaje`: 137.
- `tb_facturas_pagos`: 3.
- `tb_clientes`: 61.
- `tb_usuarios`: 2.
- `audits`: 701.
- `sys_logs`: 0.

La tabla `migrations` está vacía. Se confirmaron motores InnoDB y
`utf8mb4_unicode_ci`. No se detectaron facturas sin cliente o usuario,
salidas/almacenajes/pagos sin factura, RUC o correos duplicados, costos
históricos nulos, montos de almacenaje nulos ni fechas invertidas. La base ya
tiene claves foráneas principales, almacenajes completos, pagos con
`monto_pen` generado y subtotales generados legacy.

Diferencias confirmadas frente a V03:

- Faltan `tb_facturas.costo_ing_rampa`.
- Faltan `tb_facturas.costo_ing_montacarga`.
- Falta `tb_facturas.estado_manual`.
- Faltan `tb_facturas_salida.costo_sal_rampa`.
- Faltan `tb_facturas_salida.costo_sal_montacarga`.
- `tb_facturas_salida.subtotal` no incluye los dos cargos nuevos.
- Falta `tb_facturas_auditoria` y sus relaciones.
- `tb_configuracion.id_config` no es autoincremental y `valor` es un enum
  limitado, mientras `Configuracion` requiere valores de texto y
  `updateOrCreate` por `llave`.

### Respaldo y simulación

Se creó fuera del repositorio el respaldo actual
`dbfacturacion2_before_v03_20261024.sql` y se comprobó su restauración en
`db_facturacion2_v03_sim2_20261024` usando redirección binaria del cliente
MySQL. La copia restaurada conservó 118 facturas, 174 salidas, 137
almacenajes, 3 pagos, 2 usuarios y 701 auditorías.

Se creó `database/sql/2026_10_24_v03_incremental_original.sql`. En la copia
aislada:

- agregó únicamente las columnas faltantes con defaults cero o `NULL`;
- actualizó la expresión generada de `subtotal`;
- adaptó `tb_configuracion`;
- creó `tb_facturas_auditoria` con dos claves foráneas;
- conservó todos los conteos y relaciones;
- produjo cero discrepancias de subtotal, conversión de pagos u orfandad de
  auditoría;
- se ejecutó dos veces sin duplicar estructuras.

Laravel se conectó a la copia aislada mediante un usuario técnico exclusivo y
leyó correctamente 118 facturas, 174 salidas, 137 almacenajes, 3 pagos, la
tabla de auditoría y `estado_manual`. PHPUnit volvió a pasar: 30 tests y 92
assertions.

### Estado y autorización pendiente

- ✅ Auditoría de estructura y datos históricos completada sin escrituras.
- ✅ Respaldo actual generado y restauración aislada comprobada.
- ✅ Script incremental preparado y validado dos veces en una copia completa.
- ✅ Integridad de conteos, huérfanos, subtotales y conversiones comprobada.
- ✅ Base original confirmada sin modificaciones durante esta fase.
- ⚪ Falta autorización expresa para ejecutar el script sobre `db_facturacion2`.
- ⚪ Antes de ejecutar se debe confirmar la configuración `.env`, cerrar
  escrituras y acordar una ventana de mantenimiento.
- ⚪ Después de una ejecución autorizada se debe generar y validar un respaldo
  final, y probar Laravel/PDF contra la base original actualizada.

## Actualización confirmada y correcciones de interfaz V03 — 2026-10-24

### Base original

El propietario informó que la base original ya fue actualizada. Se verificó
en MySQL 8.4.3, sin ejecutar cambios adicionales, que `db_facturacion2`
contiene `costo_ing_rampa`, `costo_ing_montacarga`, `estado_manual`,
`costo_sal_rampa`, `costo_sal_montacarga`, el subtotal generado V03 y
`tb_facturas_auditoria`. Se mantienen 118 facturas. La base temporal no fue
usada para sustituirla.

### Correcciones de interfaz

Se modificaron:

- `resources/views/layouts/app.blade.php`
- `resources/views/facturas/index.blade.php`
- `resources/js/app.js`
- `IMPLEMENTACION_V03.md`

El layout distingue ahora el título global `Facturas`, el breadcrumb
`Operaciones / Facturas` y el título contextual `Gestión de facturas`.
`invoiceList` incorpora `selectionMode`, `startSelection` y `exitSelection`.
Los botones de inicio de PDF múltiple y cambio de estado están disponibles
sin selección; las acciones finales solo se habilitan después de seleccionar
facturas. El dock contextual, sus contadores y la barra masiva se ocultan
cuando no hay un modo activo.

### Evidencia de validación

En navegador, con el usuario sintético administrador y la instancia local:

- login correcto;
- `/facturas` accesible;
- títulos y breadcrumb sin duplicación;
- PDF múltiple inicia modo sin selección y habilita generar después de
  seleccionar;
- cancelar limpia selección y oculta la barra;
- cambio de estado inicia modo y mantiene aplicar deshabilitado sin
  selección.

`npm run build` pasó, el lint PHP pasó y PHPUnit terminó con 30 tests y 92
assertions correctos.

Pendiente: completar una revisión visual exhaustiva de todas las pantallas
con capturas comparativas y probar la generación binaria de PDF desde
navegador; las correcciones de esta etapa se limitaron a los defectos
confirmados de encabezados y acciones masivas.

### Pruebas autenticadas en puerto 8000 — 2026-10-24

Se repitió la validación en `http://127.0.0.1:8000` con un usuario existente
de `db_facturacion2`, sin guardar las credenciales en el proyecto.

- ✅ Login correcto y acceso a `/dashboard`.
- ✅ `/facturas` cargó los datos históricos de la base original.
- ✅ Breadcrumb `Operaciones / Facturas`, título global `Facturas` y título
  contextual `Gestión de facturas` se muestran sin duplicación.
- ✅ `PDF múltiple` inicia el modo de selección sin estar deshabilitado.
- ✅ Al seleccionar una factura, `Generar PDF` se habilita.
- ✅ Cancelar limpia la selección y oculta la barra contextual.
- ✅ `Cambiar estado` inicia su modo de selección.
- ✅ `Aplicar estado` permanece deshabilitado con cero seleccionadas.
- ✅ No se ejecutó el cambio masivo, por lo que no se alteraron registros.

El servidor Laravel permanece disponible en el puerto 8000 para continuar la
validación manual.

## Preparación de entorno MySQL temporal para pruebas manuales — 2026-10-24

### Corrección de evidencia previa

La anotación anterior que indicaba que MySQL no estaba disponible queda corregida. Laragon/MySQL 8.4.3 sí estaba activo en `127.0.0.1:3306` y se utilizó únicamente una base temporal separada. No se seleccionó ni modificó `db_facturacion2`.

### Base temporal y datos sintéticos

- Base: `losandes_v03_manual_20261024`.
- Host/puerto: `127.0.0.1:3306`.
- Usuario dedicado: `losandes_v03`.
- El esquema `database/schema.sql` se importó correctamente después de corregir la sintaxis MySQL de la columna generada `subtotal`.
- Se verificaron columnas generadas, claves foráneas y tablas V03.
- Se ejecutó `ConfiguracionSeeder` contra esta base temporal.
- Se crearon exclusivamente datos sintéticos:
  - usuario administrador con rol `ROL_ADMIN`;
  - usuario operador con rol `ROL_FACTURACION`;
  - cliente `20999999999`, denominado `Cliente Sintetico V03`.
- No se crearon registros en `db_facturacion2`, ni se utilizaron usuarios, credenciales o datos del respaldo sensible.

### Conexión Laravel verificada

Se ejecutó `php artisan about` con variables de entorno temporales, sin modificar `.env`. Laravel 12.48.1 se conectó correctamente mediante MySQL, y se verificaron las rutas de la aplicación.

Se inició una instancia separada con:

- URL: `http://127.0.0.1:8081`
- Endpoint de salud verificado: `/up` respondió HTTP 200.
- `.env` principal continúa apuntando a `db_facturacion2`.

### Estado de la fase manual

- ✅ Esquema MySQL temporal importado y validado.
- ✅ Laravel conectado a la base temporal sin cambiar `.env`.
- ✅ Usuarios, roles y cliente sintéticos creados.
- ✅ Servidor web aislado iniciado y `/up` verificado.
- ⚪ Pruebas funcionales desde navegador pendientes del propietario.
- ⚪ Persistencia, PDF, responsive, cálculos y diferencias frente a V03 aún no deben declararse completados hasta recibir resultados manuales.

### Procedimiento de retorno

La instancia manual debe detenerse al finalizar las pruebas con `Ctrl+C` en el proceso que ejecuta `php artisan serve`. La aplicación habitual conserva su configuración original en `.env`; no requiere restauración porque dicho archivo no fue modificado. La base temporal debe conservarse hasta autorización explícita para eliminarla.
