# Suite E2E Playwright — LOSANDES_FACTURACION

Infraestructura permanente de pruebas End-to-End (E2E) contra una **base MariaDB/MySQL aislada** (`losandes_e2e_test`), diseñada para verificar frontend (Blade/Alpine.js/Vite), backend (Laravel 12), persistencia real, generación de PDF (DomPDF), auditoría V05 y seguridad funcional sin tocar jamás `.env` ni la base de datos operativa.

## Requisitos previos

- Node.js 22+ y npm 11+
- PHP 8.2+ con extensiones `pdo_mysql`, `mbstring`, `openssl`, `gd`/`zlib`
- MySQL o MariaDB activo en `127.0.0.1:3306`
- Google Chrome instalado en el equipo (o ejecutar `npx playwright install chromium`)

## Instalación (desde cero)

```bash
npm install
npx playwright install
npm run build
```

## Cómo funciona el aislamiento

- `tests/e2e/setup/bootstrap-db.php` incluye una **guarda de seguridad obligatoria**: aborta inmediatamente si `APP_ENV=production` o si el nombre de la BD no coincide con `/^losandes_e2e_[a-z0-9_]+$/i`.
- `tests/e2e/setup/serve.php` levanta `php -S 127.0.0.1:8015` con variables de entorno aisladas (`APP_ENV=testing`, `DB_DATABASE=losandes_e2e_test`, `APP_CONFIG_CACHE=storage/framework/e2e-no-config.php`, `SESSION_DRIVER=file`, `CACHE_STORE=array`, `MAIL_MAILER=log`), **sin leer ni modificar `.env` ni `bootstrap/cache/config.php`**.
- `tests/e2e/setup/global-setup.ts` recrea la BD sintética, genera los usuarios de prueba (`admin@e2e.test`, `operador1@e2e.test`, `operador2@e2e.test`) y guarda sus sesiones autenticadas en `tests/e2e/.auth/` (ignorado por Git).

### Variables de entorno opcionales

- `E2E_HOST` (por defecto `127.0.0.1`)
- `E2E_PORT` (por defecto `8015`)
- `E2E_BASE_URL` (por defecto `http://127.0.0.1:8015`)
- `E2E_DB_HOST` (por defecto `127.0.0.1`)
- `E2E_DB_PORT` (por defecto `3306`)
- `E2E_DB_DATABASE` (por defecto `losandes_e2e_test`, debe iniciar con `losandes_e2e_`)
- `E2E_DB_USERNAME` (por defecto `root`)
- `E2E_DB_PASSWORD` (contraseña local de pruebas; nunca commitear en Git)

> **Importante:** No ejecutes dos procesos de `playwright test` en paralelo sobre la misma `E2E_DB_DATABASE`, ya que `globalSetup` reinicia la base al iniciar cada corrida.

## Comandos de ejecución

### Suite completa (headless)
```bash
npm run test:e2e
```

### Solo pruebas smoke críticas (`@smoke`)
```bash
npm run test:e2e:smoke
```

### Modo interactivo (Playwright UI)
```bash
npm run test:e2e:ui
```

### Navegador visible (headed)
```bash
npm run test:e2e:headed
```

### Depuración paso a paso
```bash
npm run test:e2e:debug
```

### Ver reporte HTML
```bash
npm run test:e2e:report
```

### Ejecutar un módulo o prueba específica
```bash
# Un módulo completo
npx playwright test tests/e2e/facturas/filters.spec.ts

# Una sola prueba por ID
npx playwright test --grep "FAC-001"

# Solo seguridad
npx playwright test tests/e2e/security/

# Solo PDF
npx playwright test tests/e2e/pdf/
```

## Estructura

```text
tests/e2e/
├── auth/            # Autenticación, registro, recuperación, roles
├── dashboard/       # KPIs, hero, buscador superior, aislamiento
├── clientes/        # CRUD clientes + consulta RUC simulada
├── facturas/        # CRUD, 9 costos, combobox, salidas, almacenaje, pagos, estados, filtros, bulk, borradores
├── pdf/             # PDF individual (PEN/USD) y múltiple (4 por A4)
├── auditoria/       # Auditoría V05, filtros, detalle campo a campo
├── logs/            # Logs del sistema y restricciones admin
├── perfil/          # Perfil, cambio de clave y eliminación sintética
├── security/        # IDOR, tampering, XSS, CSRF, forged child IDs
├── integration/     # Flujos integrales E2E y concurrencia optimista
├── responsive/      # Escritorio (1440x900), tablet (820x1180), móvil (390x844)
├── pages/           # Page Object Models
├── helpers/         # Utilidades seed y parser PDF
└── setup/           # bootstrap-db.php, serve.php, router.php, global-setup.ts
```

## Reportes y evidencias

- Reporte HTML: `playwright-report/index.html` (ignorado en Git)
- Reporte JSON: `docs/evidencias-playwright/ejecucion.json`
- PDFs de evidencia: `docs/evidencias-playwright/pdf/`
- Capturas responsive: `docs/evidencias-playwright/responsive/`
- Matriz de trazabilidad: `docs/evidencias-playwright/matriz-cobertura.md`
- Registro de hallazgos: `docs/evidencias-playwright/registro-hallazgos.md`
- Informe ejecutivo: `docs/evidencias-playwright/informe-resultados.md`
