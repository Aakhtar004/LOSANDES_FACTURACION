# Identidad corporativa V04 - Los Andes de América

Fecha de validación: 25/10/2026.

## Alcance aplicado

La estructura funcional V03 se conserva. La capa V04 incorpora la identidad de **LOS ANDES DE AMÉRICA E.I.R.L. - DEPÓSITO FRANCO PÚBLICO** en layouts, navegación, dashboard, autenticación, formularios, tablas, auditoría, logs, perfil y documentos PDF.

No se modificaron tablas, migraciones, datos MySQL, autenticación, permisos, auditoría ni fórmulas de facturación como parte de V04.

## Recursos corporativos

Los recursos incrustados en `LOSANDES_FACTURACION_CORPORATIVO_V04.html` se extrajeron a `public/images/branding/`:

- `instalaciones-hero.webp`: instalaciones reales, utilizada en el dashboard.
- `instalaciones-acceso.webp`: composición logística, utilizada en autenticación.
- `marca-v04.webp`: variante raster con fondo oscuro extraída del prototipo.
- `logo-los-andes.png`: logotipo original transparente que ya existía en el repositorio; es la fuente principal para interfaz y PDF.
- `favicon-los-andes.png`: favicon derivado del logotipo original.

Los datos reutilizables se centralizan en `config/branding.php`. El componente `resources/views/components/brand-logo.blade.php` evita duplicar rutas y textos alternativos.

## Diseño

- Paleta: petróleo `#082B3C`, azul secundario `#123E51`, acento `#116A83`, dorado `#C69B45`, fondo `#F4F7F8`.
- Sidebar con marca real, razón social, denominación institucional y ubicación.
- Encabezado con identificación de Depósito Franco Público, favicon y título corporativo.
- Dashboard con cabecera institucional y fotografía de las instalaciones.
- Autenticación en composición dividida para escritorio y adaptada a móvil.
- Modo oscuro compatible con la nueva paleta.
- PDF individual A4 y múltiple de cuatro documentos por A4 con el logo PNG embebido para compatibilidad con DomPDF.

## Validación aislada

Se utilizó `storage/framework/visual-v03.sqlite`, sin conexión a MySQL real.

- PHPUnit: **31 pruebas, 98 aserciones**, correctas.
- Smoke V03: **Smoke V03 OK**.
- Vite: compilación de 60 módulos correcta.
- Blade: caché de vistas generada correctamente.
- Playwright visual final: **36 páginas HTTP**, escritorio, tablet y móvil; modo claro/oscuro; sin errores de consola ni peticiones fallidas.
- Playwright interactivo: **18 comprobaciones** sobre tema, navegación móvil, cálculos reactivos, alta dinámica de salidas/pagos, pago USD, selector de auditoría y barras sticky del editor y del detalle.
- PDF individual: HTTP 200, `application/pdf`, A4 595.28 x 841.89 puntos, una página.
- PDF múltiple: HTTP 200, `application/pdf`, A4 595.28 x 841.89 puntos, cuatro comprobantes en una página.
- Ambos PDF fueron renderizados a PNG y revisados visualmente sin recortes, superposiciones ni imágenes rotas.

## Evidencia

- Línea base: `docs/evidencias-v04/antes/`.
- Resultado final: `docs/evidencias-v04/final/`.
- Render de PDF: `docs/evidencias-v04/pdf/`.
- PDF reales: `output/pdf/`.
- Automatización reproducible: `tests/visual/capture-suite.mjs`, `tests/visual/interactions.mjs` y `tests/visual/export-pdfs.mjs`.
- Evidencia específica del detalle al desplazarse: `detalle-sticky-desktop.png` y `detalle-sticky-mobile.png` en la carpeta de resultado final.

## Nota operativa

No se realizó commit ni push. Las credenciales de la prueba visual pertenecen únicamente a la base SQLite descartable.
