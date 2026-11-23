# Integración SUNAT con Greenter

Esta implementación emite individualmente Facturas (01) y Boletas (03) en UBL 2.1. El XML firmado, el ZIP enviado, el CDR, el `DigestValue`, la serie y el correlativo se conservan en almacenamiento privado y alimentan la representación impresa.

## Puesta en marcha

1. Hacer una copia de seguridad de la base de datos, XML, CDR y certificados existentes.
2. Probar primero la actualización del módulo en una copia o ambiente de staging. No ejecutar el rollback de las migraciones con comprobantes fiscales existentes.
3. En **Facturación > Ajustes**, configurar emisor, domicilio fiscal, series, afectación y unidad predeterminadas.
4. Volver a cargar el certificado de firma. El módulo lo valida y lo guarda fuera del directorio público.
5. Guardar el usuario SOL secundario autorizado para facturación. La clave SOL se cifra en la base de datos.
6. Emitir casos de prueba en beta y comprobar el XML, CDR y ticket antes de cambiar a producción.
7. En producción, ante un envío incierto, usar **Recuperar CDR**. No volver a enviar ni crear otro correlativo a ciegas.

El ambiente beta oficial usa exclusivamente:

- RUC: `20000000001`
- Usuario SOL: `MODDATOS`
- Clave SOL: `moddatos`

Estas credenciales nunca deben configurarse en producción.

## Códigos implementados

| Dato | Código | Uso actual |
| --- | --- | --- |
| Tipo de documento | 01 | Factura |
| Tipo de documento | 03 | Boleta |
| Documento cliente | 0, 1, 4, 6, 7 y catálogo configurado | Sin documento, DNI, CE, RUC, pasaporte y demás identidades admitidas |
| Afectación IGV | 10 | Gravada onerosa |
| Afectación IGV | 20 | Exonerada onerosa |
| Afectación IGV | 30 | Inafecta onerosa |
| Tipo de operación | 0101 | Venta interna ordinaria |
| Moneda | PEN, USD | Soles o dólares |
| Forma de pago | Contado, Credito | Según saldo pendiente y vencimiento |
| Descuento | Catálogo 53 | Descuento de línea |
| Placa | Propiedad adicional 7000 | Solo si se configura una fuente y la venta contiene placa |

Cada línea gravada debe tener un impuesto POS compatible. El servicio no inventa IGV si falta la configuración y no duplica los componentes internos de productos combinados.

## Placa vehicular

La placa no es obligatoria para todas las ventas. Se deja desactivada de forma predeterminada. Puede configurarse cuando el comprobante corresponde a mantenimiento, reparación o servicios similares para vehículos.

Si se activa, la placa se incorpora al XML como propiedad `NameCode=7000`. El ticket fiscal solo la muestra si también existe en el XML firmado; nunca toma una placa distinta directamente del ticket o de una venta posteriormente modificada.

## Representación impresa y QR

La representación fiscal se habilita únicamente para comprobantes aceptados o aceptados con observaciones cuyo XML firmado esté disponible. Usa la identidad, líneas, totales y `DigestValue` de ese XML.

El QR conserva los diez campos SUNAT separados por `|`:

`RUC|TIPO|SERIE|CORRELATIVO|IGV|TOTAL|FECHA|TIPO_DOC_CLIENTE|NUM_DOC_CLIENTE|DIGEST_VALUE`

Los campos opcionales vacíos no se eliminan. El QR se genera con corrección de errores Q.

## Operaciones que deben permanecer bloqueadas

Esta versión todavía no implementa:

- Nota de crédito (07) y nota de débito (08).
- Resumen diario de boletas (RC) y comunicación de baja (RA).
- Detracción/SPOT, percepción o retención.
- Exportaciones, operaciones gratuitas, ISC e ICBPER.

Una venta con CPE pendiente, en proceso, de resultado incierto, aceptado o anulado no se puede editar, eliminar ni devolver directamente. La reversión de una operación otorgada al cliente requiere una nota de crédito, no borrar la venta ni reutilizar su número.

Si SUNAT rechazó el CPE, la venta puede corregirse y emitirse nuevamente. El rechazo original permanece inmutable y archivado; la corrección recibe un correlativo nuevo. Un reintento técnico del mismo envío no genera otro número.

Para servicios de carwash cuyo importe pueda quedar sujeto a detracción, el contador debe confirmar si corresponde el código de bien/servicio 020 o 037 y la tasa aplicable antes de emitir. Hasta implementar ese flujo, no emitir esas operaciones como una venta 0101 ordinaria.

## Referencias oficiales

- [Guías, manuales, XSD y reglas de validación SUNAT](https://cpe.sunat.gob.pe/guias-y-manuales)
- [Anexo I: información mínima de la representación impresa](https://www.sunat.gob.pe/legislacion/superin/2019/anexoI-114-2019.pdf)
- [Anexo VI: nombres de archivo y especificación del QR](https://www.sunat.gob.pe/legislacion/superin/2019/anexoVI-114-2019.pdf)
- [Servicios y comunicados CPE](https://cpe.sunat.gob.pe/comunicados)
- [Documentación oficial de Greenter](https://greenter.dev/)
