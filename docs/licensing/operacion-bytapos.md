# Licencias Bytahex en BytaPOS: operación

Complementa `formato-licencia-v1.md` (contrato del token) y el README del servidor `bytahex-licencias`.

## Piezas

| Pieza | Ubicación |
|---|---|
| Verificación (Fase 1) | `app/Services/Licensing/LicenseVerifier.php` y clases relacionadas |
| Estado local, cliente HTTP y gestor | `LicenseStateStore`, `LicenseServerClient`, `LicenseManager` |
| Control de acceso | `app/Http/Middleware/EnsureValidLicense.php` (**global**) y `EnsureLicensedModule` (`license.module:<slug>`) |
| Pantalla | `/bytahex/license` (`routes/license.php`, `LicenseController`) |
| Comandos | `license:activate`, `license:status`, `license:refresh`, `license:deactivate` |
| Renovación automática | `app/Console/Kernel.php` → `license:refresh` todos los días a las 04:15 |

### Control por módulos

Las rutas de módulos con licencia usan `license.module:<slug>` además del control de suscripción de BytaPOS. Slugs: `facturacion`, `repair`, `manufacturing`, `productcatalogue`, `essentials`, `ecommerce`, `project`, `connector`, `ai`, `productocr` y `whatsapp`. Las rutas de instalación permanecen accesibles para poder instalar o actualizar módulos; las funciones del módulo requieren la licencia correspondiente.

## Estados

| Estado | Qué ocurre |
|---|---|
| `missing` / `invalid` | Solo funcionan la instalación, el inicio de sesión y la pantalla de licencia. El resto redirige a la licencia (o responde 403 JSON en la API). |
| `active` | Funcionamiento normal. Los módulos se habilitan según la licencia. |
| `restricted` | Se puede consultar e imprimir (GET/HEAD). Se bloquean las escrituras y los GET con efectos (`licensing.restricted_unsafe_get`). Nunca se borran datos. |
| `saas` | Requiere `BYTAHEX_LICENSE_MODE=saas` **y** una licencia firmada con plan `saas`. El acceso lo controlan Superadmin y las suscripciones. |

Motivos de `restricted`: `expired`, `offline_grace_expired` (sin renovar hasta `offline_until`), `clock_invalid`, o una negación del servidor (`license_revoked`, `license_suspended`, `license_expired`, `activation_inactive`, `invalid_credentials`, `domain_mismatch`, `installation_mismatch`).

## Activación

1. Configurar `APP_URL` con el dominio **definitivo**: la licencia queda vinculada a ese dominio (sin `www.`, puerto ni ruta).
2. Ingresar como administrador de la instalación (usuario en `ADMINISTRATOR_USERNAMES`; si no hay ninguno y existe un único negocio, su administrador).
3. Abrir `/bytahex/license` y pegar la clave `BYTA-…`. También se puede usar `php artisan license:activate`, que pide la clave de forma oculta.

La clave se envía solo al servidor de licencias por HTTPS. No se guarda localmente y se redacta en la auditoría y en los mensajes flash.

## Estado local

`storage/app/private/licensing/state.json` (0600) guarda:
- el token firmado;
- el `installation_id`;
- el `activation_id`;
- el secreto de activación, cifrado con `APP_KEY`;
- la marca de reloj y el último resultado de renovación.

- **Respaldo:** incluir este archivo en los respaldos del servidor.
- **Si cambia `APP_KEY`:** el secreto deja de poder descifrarse (`secret_unreadable`). Hay que reactivar con la clave de licencia; la reactivación desde la misma instalación es idempotente.
- **Si se borra el archivo:** se genera un `installation_id` nuevo, y la activación cuenta como otra instalación.

## Migrar de servidor o dominio

1. En el servidor actual: **Liberar instalación** (o `php artisan license:deactivate`). Solo se libera si el servidor de licencias lo confirma.
2. El cupo queda disponible cuando vence la vigencia offline del último token (máximo los días offline del plan). Para mudarse antes, Bytahex puede subir temporalmente el número de instalaciones.
3. En el servidor nuevo, con su `APP_URL` definitivo, activar con la misma clave.

## Desarrollo local

1. En `bytahex-licencias`: `php artisan serve --port=8765`.
2. En BytaPOS, en el `.env`: `BYTAHEX_LICENSE_SERVER=http://127.0.0.1:8765`. HTTP solo se admite hacia `localhost` o `127.0.0.1` cuando `APP_ENV` es `local` o `testing`.
3. La clave pública de desarrollo (`bx-dev-01`) va en `dev_public_keys` y solo se acepta cuando `APP_ENV` es `local` o `testing`. El instalador escribe `APP_ENV=live` en los clientes, así que allí se ignora.
4. Emite una licencia desde el panel para el dominio de `APP_URL` y actívala en `/bytahex/license`, o con `php artisan license:activate`.
5. La licencia de desarrollo tiene 30 días sin conexión. Para renovarla, levanta el servidor y ejecuta `php artisan license:refresh`.

## Publicación (checklist)

- [ ] La clave pública de producción está en `config/licensing.php → public_keys`. Sin ella, `activate()` falla con `no_trusted_keys`.
- [ ] En el paquete publicado, `config/licensing.php → dev_public_keys` está vacío. Comprobarlo con `php artisan tinker --execute 'echo count(config("licensing.dev_public_keys"));'`, que debe imprimir `0`.
- [ ] `BYTAHEX_LICENSE_SERVER` apunta al servidor oficial por HTTPS.
- [ ] El cron de Laravel (`schedule:run`) está activo para la renovación diaria.
- [ ] Los servidores SaaS propios tienen su licencia con plan `saas` y `BYTAHEX_LICENSE_MODE=saas`.

## Límites conocidos

- Quien controla el servidor y el código puede modificar BytaPOS para saltarse la verificación. La firma impide **falsificar** licencias, pero no impide editar el código. La Fase 6 (ionCube) eleva esa barrera.
- `server_denial` y la marca de reloj son metadatos locales sin firma. Alguien con escritura en `storage/` puede borrarlos, pero el token sigue venciendo en su `offline_until`.
- El webhook `security-alerts/webhook` está exento a propósito: recibe alertas firmadas con HMAC y escribe sus recibos incluso sin licencia o en modo restringido.
- La revocación se aplica en la próxima renovación exitosa. Una instalación aislada opera hasta su `offline_until`.
