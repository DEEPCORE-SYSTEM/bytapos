# Plan de unificación del diseño de comprobantes

Fecha: 12 de diciembre de 2026.
Estado: propuesta documentada para implementación futura. Este documento no implica que los cambios estén implementados o desplegados.

## Objetivo acordado

Compartir el diseño visual y su configuración entre nota de venta, boleta electrónica y factura electrónica. El tipo de documento determina su título, numeración, datos y bloques correspondientes; no debe obligar a mantener un diseño independiente.

Ofrecer versiones para papel de 58 mm, 80 mm y A4. Crear y editar deben permitir configurar las mismas opciones. Incorporar una vista previa basada en las plantillas reales.

## Diagnóstico del código revisado

| Área | Situación actual |
|---|---|
| Crear y editar | Crear muestra el formulario completo. Editar utiliza el formulario simplificado SUNAT cuando está instalado Facturación. |
| Guardado simplificado | Restablece etiquetas y pone a null encabezados y subtítulos personalizados. No es solo una diferencia visual. |
| Impresión POS | Selecciona el diseño configurado; el servicio de representación SUNAT puede reemplazarlo por `sunat`. |
| PDF y correo | Repiten lógica de generación y fijan papel A4. La plantilla PDF incluye SUNAT para CPE y la clásica para otros documentos. |
| Papel | La impresión por navegador recibe el ancho térmico. Las plantillas y demás salidas no lo aplican de manera uniforme. |
| Sucursales | Existen asignaciones de diseño para POS y venta directa que deben conservarse. |
| Impresora directa | Utiliza datos y un servicio de impresión, no el mismo HTML que el navegador. |
| Reparaciones y devoluciones | Tienen rutas y plantillas propias; cualquier cambio compartido debe considerar sus dependencias. |

### Archivos principales

- [Formulario de creación](../resources/views/invoice_layout/create.blade.php).
- [Formulario de edición](../resources/views/invoice_layout/edit.blade.php).
- [Formulario simplificado SUNAT](../resources/views/invoice_layout/partials/sunat_edit.blade.php).
- [Controlador de diseños](../app/Http/Controllers/InvoiceLayoutController.php): `store`, `update`, `officialSunatLayoutInput` y `getDesigns`.
- [Controlador POS](../app/Http/Controllers/SellPosController.php): `receiptContent`, impresión, reimpresión y `downloadPdf`.
- [Preparación de datos](../app/Utils/TransactionUtil.php): `getReceiptDetails`, `getPdfContentsForGivenTransaction` y `getEmailAttachmentForGivenTransaction`.
- [Representación SUNAT](../app/Services/SunatPrintedRepresentation.php): extracción del XML, información fiscal y selección del diseño.
- [Plantillas de comprobantes](../resources/views/sale_pos/receipts/): incluye `sunat`, diseños clásicos y estrechos, PDF y despacho.
- [Configuración de sucursales](../app/Http/Controllers/BusinessLocationController.php).
- [Impresión por navegador](../resources/legacy/js/functions.js) y [conexión de impresora](../resources/legacy/js/printer.js).
- [Devoluciones](../app/Http/Controllers/SellReturnController.php) y [reparaciones](../Modules/Repair/Http/Controllers/RepairController.php).
- [Emisión desde POS](../Modules/Facturacion/Services/PosEmissionService.php).

## Diseño propuesto

Separar tres responsabilidades:

1. **Datos del documento:** tipo, estado, identificación, cliente, líneas, impuestos, descuentos, importes y pagos.
2. **Configuración visual:** papel, logo, tipografía, márgenes, columnas opcionales y mensaje final.
3. **Salida:** HTML para navegador, PDF y adaptador de impresora directa.

La nota de venta obtiene sus datos de la venta y usa numeración interna. La boleta y factura obtienen la información fiscal de su comprobante y XML firmado. La configuración visual no debe modificar datos emitidos ni recalcularlos para ajustarlos a una plantilla.

Compartir bloques de cabecera, identificación, cliente, detalle, totales y pie. Mostrar los bloques fiscales según el tipo y estado del documento. El tamaño del papel es independiente del tipo de comprobante.

Una emisión pendiente, rechazada o fallida debe identificarse explícitamente. No debe presentarse como aceptada ni convertirse silenciosamente en nota de venta. Conservar y probar el tratamiento de XML ausente o inválido.

## Etapas de implementación

### 1. Configuración compartida

- Extraer un formulario común para crear y editar.
- Unificar validación y persistencia; guardar opciones visuales no debe borrar configuraciones ajenas.
- Agrupar opciones de presentación, información comercial, productos y pie.
- Mantener automáticos los datos fiscales del documento.
- Definir compatibilidad de opciones por tamaño de papel.

### 2. Datos y plantilla común

- Definir una estructura de datos de impresión común para los tres documentos.
- Separar la selección del diseño de la preparación fiscal en `SunatPrintedRepresentation`.
- Crear bloques visuales compartidos con variantes para 58 mm, 80 mm y A4.
- Conservar extensión para datos específicos, por ejemplo reparaciones.

### 3. Centralizar impresión, PDF y correo

- Reutilizar un servicio de renderizado para impresión, reimpresión, PDF, adjuntos y vista previa.
- Eliminar la duplicación de generación PDF entre controlador y utilidades.
- Aplicar el papel y márgenes de forma consistente.
- Verificar CSS compatible con mPDF, saltos de página y tablas extensas.
- Adaptar la impresora directa al mismo contenido y orden, reconociendo sus limitaciones de tipografía, gráficos y ancho. No prometer igualdad visual exacta con HTML.

### 4. Vista previa

- Alternar entre nota de venta, boleta y factura usando datos de ejemplo.
- Actualizar al modificar papel, logo, columnas o pie, incluyendo cambios aún no guardados.
- Usar el mismo renderizado real, con identificación visible de muestra sin validez fiscal.
- No crear transacciones, consumir correlativos ni contactar SUNAT.
- Añadir impresión de prueba; validar las medidas físicas en ticketera.
- Respetar permisos y aislamiento entre negocios.

### 5. Migración compatible

- Inventariar los diseños y opciones realmente usados antes de migrarlos.
- Mantener IDs, asignaciones por sucursal y separación existente entre POS y venta directa.
- Mapear configuraciones antiguas y documentar opciones sin equivalencia.
- Conservar las plantillas anteriores durante la transición y prever reversión.
- No alterar ventas, numeración, importes ni XML históricos.
- Retirar archivos antiguos solo cuando no existan consumidores pendientes.

Cotizaciones, documentos de despacho y devoluciones no se convierten automáticamente en nota de venta, boleta o factura. Revisar su compatibilidad por separado, al igual que los bloques de reparación y exportación.

### 6. Pruebas y despliegue

- Probar tres tipos de documento por tres tamaños de papel.
- Comparar impresión, reimpresión, descarga PDF y adjunto de correo.
- Cubrir nombres largos, muchas líneas, varias páginas, descuentos, impuestos, pagos parciales y monedas admitidas por cada flujo.
- Probar estados de emisión y XML válido, ausente o inválido.
- Verificar conservación de valores al crear, editar y volver a abrir la configuración.
- Verificar permisos, aislamiento por negocio y selección de diseño por sucursal.
- Comprobar reparaciones, devoluciones y consumidores adicionales afectados.
- Validar en local y demo antes de producción, incluyendo una impresión física.
- Documentar archivos, migraciones necesarias y procedimiento de reversión del despliegue. No ejecutar seeders ni reinicializar bases de datos para esta tarea.

## Criterios de aceptación

- Una configuración visual produce una presentación coherente para los tres documentos.
- Crear y editar ofrecen las mismas opciones aplicables y conservan sus valores.
- Cambiar logo, papel o pie se refleja en todas las salidas cubiertas.
- La información fiscal procede de la fuente correspondiente y no se altera mediante controles visuales.
- La vista previa representa el resultado del mismo motor de impresión sin efectos en ventas o emisión.
- Los documentos existentes y las asignaciones de sucursal siguen disponibles.
- Las diferencias inevitables entre navegador, PDF e impresora directa están probadas y documentadas.

## Decisiones pendientes al iniciar el trabajo

- Apariencia final del diseño compartido y necesidad de conservar estilos alternativos.
- Columnas y opciones permitidas por cada ancho de papel.
- Política de tamaño para PDF y adjuntos: seguir el papel elegido o permitir una preferencia explícita.
- Si las reimpresiones usarán la presentación actual o una versión guardada del diseño; en ambos casos deben conservar los datos originales del comprobante.
- Tratamiento de opciones antiguas sin equivalencia y alcance de compatibilidad de impresoras directas.

Orden recomendado: formulario y datos comunes, plantilla y salidas, vista previa, migración de configuraciones y retirada gradual de plantillas anteriores.
