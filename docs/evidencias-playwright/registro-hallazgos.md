# Registro de Hallazgos — Auditoría E2E Playwright

> **Política:** Ningún defecto real de la aplicación fue ocultado ni suavizado en las pruebas. Los casos que demuestran un defecto real permanecen estrictos (`FAIL`) hasta que el propietario autorice corregir el código de producción correspondiente.

---

## HALL-001 — Períodos de almacenaje invisibles en el formulario de facturas (Alpine `x-for`)

- **Prioridad:** CRÍTICA
- **Módulo:** Almacenaje (`formulario-factura.blade.php`)
- **Estado:** **Resuelto y verificado por E2E (`ALM-001`, `ALM-002`, `INT-001` aprobados)** — 24/12/2026
- **Corrección aplicada:** Se movió `<input x-show="a.id_almacenaje" type="hidden" ...>` **dentro** de `<div class="period">` en `resources/views/facturas/formulario-factura.blade.php`.
- **Archivo relacionado:** `resources/views/facturas/formulario-factura.blade.php` (líneas 254–261)
- **Descripción:** Dentro de `<template x-for="(a,i) in data.almacenajes" :key="i">` existen **dos elementos raíz hermanos**: `<input x-show="a.id_almacenaje" type="hidden" ...>` y `<div class="period">`. Alpine.js solo soporta **un único elemento raíz** dentro de `<template x-for>`, por lo que renderiza únicamente el `<input type="hidden">` y **descarta por completo `<div class="period">`**.
- **Pasos de reproducción:**
  1. Ir a `/facturas/create` (o editar una factura con almacenaje).
  2. En la sección `04 · Almacenaje por períodos de 30 días`, elegir `Fecha inicio = 2026-10-01` y `Fecha fin = 2026-10-15`.
  3. Hacer clic en **Generar / actualizar períodos**.
- **Resultado esperado:** Deben renderizarse las tarjetas `.period` para editar el monto, incluir/excluir o eliminar cada período.
- **Resultado obtenido:** El contador `.period` permanece en `0`; el usuario no puede visualizar ni ingresar montos de almacenaje desde la interfaz web.
- **Causa identificada:** Elemento `<input type="hidden" ...>` fuera de `<div class="period">` dentro del mismo `<template x-for>`.
- **Solución sugerida (requiere autorización):** Mover `<input x-show="a.id_almacenaje" type="hidden" ...>` **dentro** de `<div class="period">`.

---

## HALL-002 — Etiqueta "Subtotal costos de ingreso" muestra el total general de la factura

- **Prioridad:** MEDIA
- **Módulo:** Facturación / Costos de ingreso (`formulario-factura.blade.php`)
- **Estado:** **Resuelto y verificado por E2E (`FAC-002` aprobado)** — 24/12/2026
- **Corrección aplicada:** Se cambió `x-text="money(total)"` a `x-text="money(ingreso)"` en la línea 185 de `resources/views/facturas/formulario-factura.blade.php`.
- **Archivo relacionado:** `resources/views/facturas/formulario-factura.blade.php` (línea 185)
- **Descripción:** El pie de la tarjeta **Costos de ingreso** muestra la etiqueta `"Subtotal costos de ingreso"`, pero está enlazado a `x-text="money(total)"` (que suma **ingreso + salidas + almacenaje**) en lugar de `x-text="money(ingreso)"`.
- **Pasos de reproducción:**
  1. Ir a `/facturas/create`.
  2. Ingresar `100` en Balanza (ingreso) y agregar una salida con `50` en Balanza (salida).
- **Resultado esperado:** La tarjeta de costos de ingreso debe mostrar `S/ 100.00` (el resumen lateral sigue mostrando el total general `S/ 150.00`).
- **Resultado obtenido:** Muestra `S/ 150.00` en `data-testid="invoice-total"`.
- **Solución sugerida (requiere autorización):** Cambiar `x-text="money(total)"` a `x-text="money(ingreso)"` en la línea 185 (ajustando pruebas que referencien `invoice-total` si se espera subtotal de ingreso).

---

## HALL-003 — Filtro por cliente omite clientes inactivos y usa `INNER JOIN` al ordenar

- **Prioridad:** ALTA
- **Módulo:** Facturación / Filtros
- **Estado:** Abierto — detectado en auditoría de código/SQL
- **Archivo relacionado:** `app/Http/Controllers/FacturaController.php` (líneas 31–33 y 119–122)
- **Descripción:** El combobox del filtro de facturas solo carga clientes con `estado = 1`. Además, al ordenar por `cliente` se usa `join(...)` (`INNER JOIN`) en vez de `leftJoin(...)`.
- **Impacto:** Las facturas históricas asociadas a un cliente desactivado no pueden seleccionarse en el desplegable del filtro, y cualquier registro huérfano quedaría oculto al ordenar por cliente.

---

## HALL-004 — `ClienteController` y `AuditoriaController` no escapan comodines `%` y `_` en `LIKE`

- **Prioridad:** BAJA
- **Módulo:** Clientes / Auditoría
- **Estado:** Abierto — detectado en auditoría de código
- **Archivos relacionados:** `app/Http/Controllers/ClienteController.php` (líneas 14–16), `app/Http/Controllers/AuditoriaController.php` (líneas 31–49), `app/Http/Controllers/LogController.php` (línea 11)
- **Descripción:** A diferencia de `FacturaController::likePattern()` (que escapa `!`, `%`, `_` con `ESCAPE '!'`), los demás listados concatenan el término directamente dentro de `'%'.$term.'%'`.

---

## HALL-005 — Brecha documental entre especificación V05 y nombres de eventos implementados

- **Prioridad:** MEDIA
- **Módulo:** Auditoría V05 (Documentación vs Código)
- **Estado:** Documentado
- **Archivos relacionados:** `LOSANDES_AUDITORIA_COSTOS_IMPLEMENTACION_MAESTRA_V05.md`, `app/Services/FacturaService.php`
- **Descripción:** El documento V05 describe tipos granulares (`CREACION_FACTURA`, `ACTUALIZACION_COSTOS`, `ALTA_SALIDA`, etc.) y un servicio separado `FacturaAuditoriaService`. La implementación real centraliza la lógica en `FacturaService` y persiste tipos compatibles (`Creación`, `Actualización`, `Eliminación`, `Estado masivo`) con detalles normalizados por campo en `tb_facturas_auditoria_detalle`.

---

## HALL-006 — Respaldo SQL histórico rastreado en Git

- **Prioridad:** ALTA (Seguridad documental)
- **Módulo:** Repositorio / Seguridad
- **Estado:** Contención preventiva aplicada (sin purga histórica)
- **Archivo relacionado:** `database/backups/dbfacturacion2.sql` (commit `d0c9a99`)
- **Descripción:** Aunque `.gitignore` ya bloquea futuros archivos `/database/backups/*.sql`, el respaldo histórico previo continúa rastreado en el historial de Git. Se recomienda evaluar su purga y rotación de credenciales únicamente mediante autorización expresa.

---

## HALL-007 — `bulk-estado` responde HTTP 200 con `updated: 0` ante IDs de otro usuario

- **Prioridad:** BAJA (Informativo / Diseño de API)
- **Módulo:** Seguridad / Operaciones masivas
- **Estado:** Confirmado por E2E (`SEC-001`)
- **Archivo relacionado:** `app/Http/Controllers/FacturaController.php` (líneas 329–345)
- **Descripción:** Cuando un usuario envía al endpoint `/facturas/bulk-estado` IDs pertenecientes a otro propietario, el backend protege correctamente los datos (filtra `where('id_usuario_creador', Auth::id())` y no actualiza nada), respondiendo HTTP `200` con `updated: 0`. Sería más explícito devolver `403` o `422` si ningún ID solicitado pertenece al usuario.
