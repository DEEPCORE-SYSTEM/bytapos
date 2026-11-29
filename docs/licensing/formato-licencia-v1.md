# Licencias Bytahex — Formato v1

Contrato compartido entre el **servidor de licencias** (`licencias.bytahex.com`) y **BytaPOS**.
Implementación de referencia: `app/Services/Licensing/`.

## 1. Token

Una sola línea ASCII, máximo 8192 bytes:

```
BYTA1.<kid>.<base64url(payload)>.<base64url(firma)>
```

| Parte | Regla |
|---|---|
| `BYTA1` | Prefijo de versión. Otro valor → `unsupported_version`. |
| `kid` | `[A-Za-z][A-Za-z0-9_-]{0,31}` (inicia con letra). Identifica la clave pública. |
| payload | JSON UTF-8, máximo 4096 bytes, base64url **sin relleno y canónico**. |
| firma | Ed25519 *detached*, exactamente 64 bytes. |

## 2. Mensaje firmado

```
"BYTAHEX-LICENSE-v1" || 0x00 || kid || 0x00 || payload_bytes
```

- El servidor serializa el payload **una sola vez** y firma esos bytes exactos.
- BytaPOS verifica la firma sobre los bytes recibidos **antes** de decodificar el JSON.
- El `kid` está dentro de lo firmado para que no pueda cambiarse por otra clave confiable.

## 3. Payload

Ejemplo con formato legible (los bytes firmados reales van **sin espacios ni saltos de línea**, ver abajo):

```json
{
  "v": 1,
  "license_id": "BYTA-7F3K-0001",
  "activation_id": "act-1",
  "installation_id": "inst-0f8e2c4a9b7d4e61a3c5",
  "domain": "pos.ferreteria.pe",
  "modules": ["core", "facturacion", "repair"],
  "plan": "pro",
  "issued_at": "2026-12-01T00:00:00Z",
  "expires_at": "2027-12-01T00:00:00Z",
  "offline_until": "2026-12-08T00:00:00Z"
}
```

| Campo | Regla |
|---|---|
| `v` | Entero `1`. |
| `license_id`, `activation_id` | `[A-Za-z0-9-]{1,64}`. |
| `installation_id` | `[A-Za-z0-9-]{16,64}`. Se genera aleatoriamente una sola vez en la instalación. |
| `domain` | Ya normalizado (ver §4). Si no lo está, el payload es inválido. |
| `modules` | Lista (no objeto) de `[a-z0-9_-]{1,40}`, sin duplicados, máximo 64. |
| `plan` | `[a-z0-9_-]{1,40}`. |
| fechas | UTC, exactamente `YYYY-MM-DDTHH:MM:SSZ`, fecha real. |
| relaciones | `expires_at > issued_at` y `offline_until >= issued_at`. |

Bytes canónicos del ejemplo (lo que se firma):

```
{"v":1,"license_id":"BYTA-7F3K-0001","activation_id":"act-1","installation_id":"inst-0f8e2c4a9b7d4e61a3c5","domain":"pos.ferreteria.pe","modules":["core","facturacion","repair"],"plan":"pro","issued_at":"2026-12-01T00:00:00Z","expires_at":"2027-12-01T00:00:00Z","offline_until":"2026-12-08T00:00:00Z"}
```

**Serialización canónica obligatoria.** Los bytes firmados deben ser exactamente
`json_encode(payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)` con los campos en el
orden de la tabla, sin espacios, sin campos adicionales y sin claves duplicadas. BytaPOS
reserializa el payload validado y lo compara byte a byte con lo firmado. Un campo nuevo
requiere una versión nueva del formato (`v: 2`, prefijo `BYTA2`).

## 4. Normalización de dominio

1. Se rechazan caracteres de control (incluido NUL), `\`, espacios internos y entradas mayores de 2048 bytes. Solo se recortan espacios exteriores.
2. Una IPv6 sin corchetes se acepta directamente. Si la entrada empieza con un esquema (`xxx://`), se trata como URL; de lo contrario se interpreta como host. Se descartan puerto, ruta y consulta. Si trae credenciales (`user@`), se rechaza.
3. IPv6 entre corchetes → se devuelve en forma comprimida y sin corchetes (`2001:db8::1`).
4. UTS#46 no transicional con reglas STD3: minúsculas, IDN convertido a punycode, A-labels `xn--` validadas y `。` mapeado a `.`.
5. Se admite **un** punto de raíz final; dos o más se rechazan.
6. Se eliminan **todos** los `www.` iniciales, de modo que `www.www.ejemplo.pe` y `ejemplo.pe` cuentan como el mismo dominio.
7. Se aceptan IPv4 y `localhost`, para instalaciones en red local.
8. Cada etiqueta debe cumplir `[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?`, el total no puede superar 253 caracteres y la última etiqueta no puede ser numérica.

La función es idempotente: `normalize(normalize(x)) == normalize(x)`.

**Cambio de dominio:** el cliente desactiva la instalación (o soporte libera la activación) y vuelve a activar con el dominio nuevo. El `installation_id` se conserva.

## 5. Orden de verificación (BytaPOS)

1. Tamaño, estructura y prefijo.
2. `kid` conocido → firma válida sobre los bytes exactos.
3. JSON válido (profundidad ≤ 8) → validación estricta del payload → verificación de la serialización canónica.
4. `installation_id` y dominio de la instalación coinciden.
5. Evaluación temporal:

| Condición | Estado | Motivo |
|---|---|---|
| `now + 300 s < issued_at` o `now + 300 s < high_water_mark` | Restricted | `clock_invalid` |
| `now >= expires_at` | Restricted | `expired` |
| `now > offline_until` | Restricted | `offline_grace_expired` |
| resto | Active | `ok` |

Las comparaciones usan el instante completo, con microsegundos. Los vencimientos (`expires_at`, `offline_until`) se evalúan con `max(now, high_water_mark)`, de modo que un retroceso dentro de la tolerancia no reactiva una licencia restringida. `high_water_mark` es el instante más reciente observado antes por la instalación; BytaPOS lo persiste (Fase 3) para detectar si el reloj se retrocede. Un operador que restaure a la vez el reloj y ese estado puede evadir la detección. Ese límite se acepta, y la renovación en línea lo corrige.

Si fallan los pasos 1–4, la licencia se trata como **inválida** (se considera que no hay licencia).
El paso 5 nunca rechaza: una licencia auténtica vencida queda en **modo restringido**. En ese modo se pueden hacer consultas e imprimir, pero se bloquean las escrituras comerciales nuevas y nunca se borran datos.

## 6. Códigos de error

`malformed`, `unsupported_version`, `unknown_key`, `bad_signature`, `invalid_payload`,
`installation_mismatch`, `domain_mismatch`, `invalid_domain`, `invalid_key`.
Los mensajes son genéricos y nunca incluyen el token, el dominio ni identificadores.

## 7. Claves y rotación

- Ed25519 (libsodium). BytaPOS solo incluye **claves públicas** en `config/licensing.php`, distribuidas con el código.
- Al cargar la clave privada, el firmador regenera el par desde la semilla y exige (parámetro obligatorio) la clave pública publicada para ese `kid`; si no coinciden, se niega a firmar.
- La clave privada vive solo en el servidor de licencias (gestor de secretos o variable protegida), con respaldo cifrado fuera de línea.
- Rotación: se publica la clave nueva en BytaPOS → se emite con el `kid` nuevo → cuando expiran las licencias antiguas, se retira el `kid` viejo.
- Si una clave se compromete, se retira su `kid` en una actualización y se reemiten las licencias con la clave nueva.

## 8. Revocación

La revocación se aplica en el **próximo contacto exitoso** con el servidor. Una instalación aislada sigue funcionando hasta `offline_until`. La revocación instantánea y la tolerancia a desconexión no pueden darse a la vez; `offline_until` define ese límite.
