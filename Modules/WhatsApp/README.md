# Módulo WhatsApp (piloto)

Atención por WhatsApp Cloud API oficial de Meta: el cliente pregunta un precio
desde su teléfono y recibe la respuesta, como texto, en la misma conversación.
Funciona sin Ecommerce. No usa el catálogo nativo de Meta ni Commerce Manager.

## Alcance del piloto

| Incluido | Fuera de alcance |
|---|---|
| Un número (Phone Number ID) y una sucursal por negocio | Varios números o sucursales por negocio |
| Cotización de precios vigentes del POS, en texto | Pedidos, cobros y reservas de stock |
| Bandeja con historial, toma manual (pausa el bot) y reactivación | Plantillas de Meta (mensajes fuera de la ventana de 24 h) |
| Catálogo interno para el vendedor (foto, descripción y precios públicos) | Enviar fichas o enlaces del catálogo al cliente |
| IA del módulo Ai (opcional) solo para interpretar el texto | Que la IA calcule o redacte precios |

## Piezas

| Pieza | Ubicación |
|---|---|
| Webhook (GET de verificación y POST firmado) | `Http/Controllers/WebhookController.php`, `Routes/webhook.php` |
| Ingesta y deduplicación | `Services/WebhookIngestor.php` (único `connection_id + provider_message_id`) |
| Cola | `Jobs/ProcessInboundMessage.php`, comando `whatsapp:retry-queued` (cada 5 min) |
| Cotización | `Services/QuoteBot.php` → `MessageInterpreter` → `PriceQuoteService` → `ReplyComposer` |
| Envío | `Services/GraphApiClient.php` (`POST /{version}/{phone_number_id}/messages`) |
| Permisos | `whatsapp.attend` (bandeja y catálogo) y `whatsapp.configure` (administración) |
| Paquete de Superadmin / licencia | `whatsapp_module` / slug `whatsapp` |

## Reglas de precios

- Solo se consultan productos del negocio de la conexión que están activos, a la venta y
  asignados a la sucursal de la conexión. Nunca se usan el stock agregado ni los costos.
- Solo se comunican las listas autorizadas en la configuración:
  - **Precio regular de la sucursal**: el mismo precio por defecto del POS. Si la sucursal tiene
    un grupo de precios por defecto, se usa ese; si no, el precio de venta de la variante.
  - **Grupos de precios** marcados como públicos. La descripción del grupo se envía como
    condición (por ejemplo, "Desde 12 unidades"). Si no hay descripción, no se inventa ninguna.
- Los descuentos activos de la sucursal se informan con su fecha de fin, con las mismas reglas
  de selección que `ProductUtil::getProductDiscount`. El precio final solo se calcula para
  descuentos porcentuales. Un descuento de monto fijo se informa como figura en el sistema.
- Si coinciden varios productos o variantes (hasta 6), se cotiza cada uno. Si hay más,
  el bot pide más detalle. Si no hay coincidencia, pide aclaración. Si vuelve a fallar,
  pasa la conversación al vendedor y pausa el bot.
- El cliente puede responder "la 2", "el primero" o "y el rojo?". El bot vuelve a consultar
  los precios de esa opción en el POS, sin reutilizar cifras anteriores.

## Toma manual

- Al pulsar **Tomar chat**, la conversación pasa a modo manual. Los mensajes que seguían en cola
  se marcan `skipped_manual` y el bot no los responde.
- Además, el trabajo en cola vuelve a comprobar el modo de la conversación al reclamar el
  mensaje y otra vez justo antes de enviar, con la fila bloqueada.
- **Reactivar bot** devuelve la conversación al modo bot. Los mensajes anteriores no se reprocesan.
- El vendedor solo puede responder dentro de las 24 h siguientes al último mensaje del cliente.

## Instalación

1. Incluir `whatsapp` en la licencia Bytahex. En SaaS, habilitar `whatsapp_module` en el paquete.
2. Como superadmin: **Módulos → WhatsApp → Instalar**. Esto ejecuta las migraciones y crea los permisos.
3. Asignar los permisos a los roles: `whatsapp.attend` a los vendedores y `whatsapp.configure` a los
   administradores. El administrador del negocio tiene ambos.
4. Configurar un worker de cola: `php artisan queue:work --queue=whatsapp,default`.
   Con `QUEUE_CONNECTION=sync`, el mensaje se procesa después de responder a Meta. En ese caso,
   los reintentos de errores 429/5xx quedan a cargo de `whatsapp:retry-queued`, que se ejecuta con
   `schedule:run`.

## Activar con un número de prueba de Meta

> Hazlo solo cuando tengas las credenciales de la app de Meta. Ninguna prueba automática se
> conecta a Meta.

1. En developers.facebook.com, crea una app de tipo **Business** y agrega el producto **WhatsApp**.
   Meta asigna un número de prueba y permite registrar hasta 5 destinatarios verificados.
2. Copia el **Phone Number ID** y el **WhatsApp Business Account ID**.
3. Crea un token: un *System User* con permisos `whatsapp_business_messaging` y
   `whatsapp_business_management`. El token temporal de 24 h solo sirve para una prueba rápida.
4. Copia el **App secret** (Configuración de la app → Básica).
5. En BytaPOS, abre **WhatsApp → Configuración**:
   - carga el Phone Number ID, la WABA, la sucursal y las listas de precios públicas;
   - en las credenciales, elige una opción:
     - pégalas en la pantalla: se guardan cifradas con `APP_KEY` y nunca se vuelven a mostrar;
     - o elige *Configuración segura del servidor: env* y define en el servidor
       `WHATSAPP_ACCESS_TOKEN`, `WHATSAPP_APP_SECRET` y `WHATSAPP_VERIFY_TOKEN`. Después ejecuta
       `php artisan config:cache`;
   - define un token de verificación aleatorio de 16 caracteres o más;
   - guarda la configuración con la conexión activa y el modo **Manual**, para empezar sin bot.
6. En Meta (WhatsApp → Configuración → Webhook), configura:
   - URL de devolución de llamada: la URL que muestra BytaPOS (`https://<dominio>/api/whatsapp/webhook/<clave>`).
     Debe ser HTTPS público;
   - token de verificación: el mismo que guardaste en BytaPOS;
   - pulsa **Verificar y guardar** y suscríbete al campo **messages**.
7. Escribe desde un teléfono registrado como destinatario de prueba. El mensaje debe aparecer en
   **WhatsApp → Bandeja**.
8. Cambia a modo **Automático** y pregunta, por ejemplo, "precio de <producto>".
9. Si la URL se filtra, usa **Regenerar URL** y actualízala en Meta.

## Pruebas

`tests/Feature/WhatsAppModuleTest.php` usa SQLite en memoria, datos ficticios y `Http::fake()`.
Cubre la verificación GET, la firma HMAC sobre el cuerpo original, la deduplicación, el aislamiento
por número, WABA, negocio y sucursal, las listas públicas y las condiciones, las variantes y las
referencias, los descuentos, la toma manual con trabajos pendientes, los errores 429 y el cifrado
de secretos.

```
php artisan test --filter=WhatsAppModuleTest
```
