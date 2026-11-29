<?php

namespace App\Services\Licensing;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use RuntimeException;

/**
 * Persistencia local de la licencia en un archivo JSON con permisos 0600.
 *
 * - Lectura-modificación-escritura atómica bajo bloqueo exclusivo (mutate()).
 * - Escritura con archivo temporal + rename.
 * - Se rechazan enlaces simbólicos en el archivo, el directorio y el bloqueo.
 * - Operaciones de red (activar/renovar/liberar) se serializan con lockOperation()
 *   para que web y CLI no guarden respuestas en orden inverso.
 *
 * Contenido: installation_id, token firmado, activation_id, secreto de
 * activación (cifrado con APP_KEY), marca de reloj y último resultado de
 * renovación. El token es autenticado (firma); el resto son metadatos locales.
 */
class LicenseStateStore
{
    private const FIELDS = [
        'installation_id', 'token', 'activation_id', 'activation_secret',
        'high_water_mark', 'last_refresh_at', 'last_refresh_error', 'server_denial',
    ];

    public function __construct(
        private readonly string $path,
        private readonly Encrypter $encrypter,
    ) {}

    /**
     * @return array<string, string|null>
     */
    public function read(): array
    {
        $empty = array_fill_keys(self::FIELDS, null);

        if (is_link($this->path) || is_link(dirname($this->path)) || ! is_file($this->path)) {
            return $empty;
        }

        $raw = @file_get_contents($this->path, false, null, 0, 65536);
        $data = is_string($raw) ? json_decode($raw, true, 4) : null;
        if (! is_array($data)) {
            return $empty;
        }

        $state = [];
        foreach (self::FIELDS as $field) {
            $state[$field] = isset($data[$field]) && is_string($data[$field]) ? $data[$field] : null;
        }

        return $state;
    }

    /**
     * Fusiona cambios fijos con el estado actual (bajo bloqueo).
     *
     * @param  array<string, string|null>  $changes
     * @return array<string, string|null>
     */
    public function update(array $changes): array
    {
        return $this->mutate(fn () => $changes);
    }

    /**
     * Lee el estado bajo bloqueo exclusivo, aplica $callback (que devuelve los
     * cambios a fusionar, o null para no escribir) y guarda atómicamente.
     *
     * @param  callable(array<string, string|null>): (array<string, string|null>|null)  $callback
     * @return array<string, string|null>
     */
    public function mutate(callable $callback): array
    {
        return $this->withLock('.lock', function () use ($callback) {
            $current = $this->read();
            $changes = $callback($current);
            if ($changes === null) {
                return $current;
            }

            $state = array_merge($current, array_intersect_key($changes, array_flip(self::FIELDS)));
            $this->write($state);

            return $state;
        });
    }

    /**
     * Serializa operaciones de red sobre la licencia (activar, renovar, liberar).
     */
    public function lockOperation(callable $callback): mixed
    {
        return $this->withLock('.op.lock', $callback);
    }

    /**
     * Devuelve el installation_id persistido o lo genera una sola vez (bajo bloqueo).
     */
    public function installationId(): string
    {
        $state = $this->mutate(function (array $state) {
            if (is_string($state['installation_id']) && preg_match('/\Ainst-[a-f0-9]{32}\z/', $state['installation_id']) === 1) {
                return null;
            }

            return ['installation_id' => 'inst-'.bin2hex(random_bytes(16))];
        });

        return (string) $state['installation_id'];
    }

    public function encryptSecret(#[\SensitiveParameter] string $secret): string
    {
        return $this->encrypter->encryptString($secret);
    }

    /**
     * @return string|null|false null = no hay secreto; false = existe pero no se puede descifrar (APP_KEY cambió)
     */
    public function decryptSecret(?string $encrypted): string|null|false
    {
        if ($encrypted === null) {
            return null;
        }

        try {
            return $this->encrypter->decryptString($encrypted);
        } catch (DecryptException) {
            return false;
        }
    }

    private function withLock(string $suffix, callable $callback): mixed
    {
        $this->ensureDirectory();

        $lockPath = $this->path.$suffix;
        if (is_link($lockPath)) {
            throw new RuntimeException('El bloqueo de licencia no puede ser un enlace simbólico.');
        }

        $old = umask(0077);
        try {
            $lock = @fopen($lockPath, 'c');
        } finally {
            umask($old);
        }
        if ($lock === false || ! flock($lock, LOCK_EX)) {
            throw new RuntimeException('No se pudo bloquear el estado de licencia.');
        }

        try {
            return $callback();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function ensureDirectory(): void
    {
        $dir = dirname($this->path);
        if (is_link($dir)) {
            throw new RuntimeException('El directorio de licencia no puede ser un enlace simbólico.');
        }
        if (! is_dir($dir) && ! @mkdir($dir, 0700, true) && ! is_dir($dir)) {
            throw new RuntimeException('No se pudo crear el directorio de licencia.');
        }
    }

    private function write(array $state): void
    {
        if (is_link($this->path)) {
            throw new RuntimeException('El estado de licencia no puede ser un enlace simbólico.');
        }

        $tmp = $this->path.'.'.bin2hex(random_bytes(6)).'.tmp';
        $old = umask(0077);
        try {
            $ok = @file_put_contents($tmp, json_encode($state, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX);
        } finally {
            umask($old);
        }

        if ($ok === false || ! @chmod($tmp, 0600) || ! @rename($tmp, $this->path)) {
            @unlink($tmp);
            throw new RuntimeException('No se pudo guardar el estado de licencia.');
        }
    }
}
