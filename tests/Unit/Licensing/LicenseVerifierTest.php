<?php

namespace Tests\Unit\Licensing;

use App\Services\Licensing\Base64Url;
use App\Services\Licensing\LicenseEvaluation;
use App\Services\Licensing\LicenseException;
use App\Services\Licensing\LicenseKeyRing;
use App\Services\Licensing\LicenseSigner;
use App\Services\Licensing\LicenseState;
use App\Services\Licensing\LicenseToken;
use App\Services\Licensing\LicenseVerifier;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LicenseVerifierTest extends TestCase
{
    private const INSTALLATION = 'inst-0f8e2c4a9b7d4e61a3c5';
    private const DOMAIN = 'pos.ferreteria.pe';

    private array $keys;
    private LicenseSigner $signer;
    private LicenseVerifier $verifier;

    protected function setUp(): void
    {
        $this->keys = LicenseSigner::generateKeyPair('bx-test-1');
        $this->signer = self::signerFor($this->keys);
        $this->verifier = new LicenseVerifier(new LicenseKeyRing(['bx-test-1' => $this->keys['public_key']]));
    }

    private static function signerFor(array $pair): LicenseSigner
    {
        return new LicenseSigner($pair['kid'], Base64Url::decode($pair['secret_key']), Base64Url::decode($pair['public_key']));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'v' => 1,
            'license_id' => 'BYTA-7F3K-0001',
            'activation_id' => 'act-1',
            'installation_id' => self::INSTALLATION,
            'domain' => self::DOMAIN,
            'modules' => ['core', 'facturacion', 'repair'],
            'plan' => 'pro',
            'issued_at' => '2026-12-01T00:00:00Z',
            'expires_at' => '2027-12-01T00:00:00Z',
            'offline_until' => '2026-12-08T00:00:00Z',
        ], $overrides);
    }

    private function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable($time, new DateTimeZone('UTC'));
    }

    private function assertReason(string $reason, callable $fn): void
    {
        try {
            $fn();
            $this->fail('Se esperaba LicenseException '.$reason);
        } catch (LicenseException $e) {
            $this->assertSame($reason, $e->reason());
        }
    }

    public function test_valid_license_is_active(): void
    {
        $token = $this->signer->sign($this->payload());

        $result = $this->verifier->verify($token, self::INSTALLATION, 'https://www.POS.ferreteria.pe:8443/home', $this->at('2026-12-03T10:00:00Z'));

        $this->assertSame(LicenseState::Active, $result->state);
        $this->assertSame('bx-test-1', $result->kid);
        $this->assertTrue($result->allowsModule('repair'));
        $this->assertFalse($result->allowsModule('manufacturing'));
    }

    public function test_altered_payload_is_rejected(): void
    {
        $token = $this->signer->sign($this->payload());
        [$p, $kid, $payload, $sig] = explode('.', $token);

        $data = json_decode(Base64Url::decode($payload), true);
        $data['modules'][] = 'manufacturing';
        $forged = implode('.', [$p, $kid, Base64Url::encode(json_encode($data, JSON_UNESCAPED_SLASHES)), $sig]);

        $this->assertReason(LicenseException::BAD_SIGNATURE, fn () => $this->verifier->verify($forged, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_signature_from_another_key_is_rejected(): void
    {
        $other = LicenseSigner::generateKeyPair('bx-test-1');
        $token = self::signerFor($other)->sign($this->payload());

        $this->assertReason(LicenseException::BAD_SIGNATURE, fn () => $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_unknown_kid_is_rejected(): void
    {
        $other = LicenseSigner::generateKeyPair('bx-otra');
        $token = self::signerFor($other)->sign($this->payload());

        $this->assertReason(LicenseException::UNKNOWN_KEY, fn () => $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_kid_substitution_breaks_signature(): void
    {
        $second = LicenseSigner::generateKeyPair('bx-test-2');
        $verifier = new LicenseVerifier(new LicenseKeyRing([
            'bx-test-1' => $this->keys['public_key'],
            'bx-test-2' => $second['public_key'],
        ]));

        $token = $this->signer->sign($this->payload());
        $swapped = str_replace('.bx-test-1.', '.bx-test-2.', $token);

        $this->assertReason(LicenseException::BAD_SIGNATURE, fn () => $verifier->verify($swapped, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_key_rotation_trusts_previous_and_current_keys(): void
    {
        $new = LicenseSigner::generateKeyPair('bx-test-2');
        $verifier = new LicenseVerifier(new LicenseKeyRing([
            'bx-test-1' => $this->keys['public_key'],
            'bx-test-2' => $new['public_key'],
        ]));

        $old = $this->signer->sign($this->payload());
        $current = self::signerFor($new)->sign($this->payload());

        $this->assertTrue($verifier->verify($old, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z'))->isActive());
        $this->assertTrue($verifier->verify($current, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z'))->isActive());
    }

    public function test_domain_mismatch_is_rejected(): void
    {
        $token = $this->signer->sign($this->payload());

        $this->assertReason(LicenseException::DOMAIN_MISMATCH, fn () => $this->verifier->verify($token, self::INSTALLATION, 'otro-cliente.pe', $this->at('2026-12-03T00:00:00Z')));
        $this->assertReason(LicenseException::DOMAIN_MISMATCH, fn () => $this->verifier->verify($token, self::INSTALLATION, 'pos.ferreteria.pe.evil.com', $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_installation_mismatch_is_rejected(): void
    {
        $token = $this->signer->sign($this->payload());

        $this->assertReason(LicenseException::INSTALLATION_MISMATCH, fn () => $this->verifier->verify($token, 'inst-ffffffffffffffffffff', self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_expired_license_is_restricted_not_rejected(): void
    {
        $token = $this->signer->sign($this->payload(['offline_until' => '2027-12-31T00:00:00Z']));

        $result = $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2027-12-01T00:00:00Z'));

        $this->assertSame(LicenseState::Restricted, $result->state);
        $this->assertSame(LicenseEvaluation::REASON_EXPIRED, $result->reason);
        $this->assertFalse($result->allowsModule('core'));
    }

    public function test_offline_grace_boundary(): void
    {
        $token = $this->signer->sign($this->payload());

        $this->assertTrue($this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-08T00:00:00Z'))->isActive());

        $late = $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-08T00:00:01Z'));
        $this->assertSame(LicenseState::Restricted, $late->state);
        $this->assertSame(LicenseEvaluation::REASON_OFFLINE_GRACE_EXPIRED, $late->reason);
    }

    public function test_clock_before_issue_date_is_restricted(): void
    {
        $token = $this->signer->sign($this->payload());

        $within = $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-11-30T23:56:00Z'));
        $this->assertTrue($within->isActive());

        $result = $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-11-20T00:00:00Z'));
        $this->assertSame(LicenseEvaluation::REASON_CLOCK_INVALID, $result->reason);
    }

    public static function malformedTokens(): array
    {
        return [
            'vacío' => [''],
            'pocas partes' => ['BYTA1.bx-test-1.abc'],
            'demasiadas partes' => ['BYTA1.bx-test-1.a.b.c'],
            'kid inválido' => ['BYTA1.bx test.abc.def'],
            'base64 inválido' => ['BYTA1.bx-test-1.@@@.def'],
            'relleno' => ['BYTA1.bx-test-1.YWJj==.ZGVm'],
            'demasiado largo' => ['BYTA1.bx-test-1.'.str_repeat('A', LicenseToken::MAX_LENGTH).'.x'],
        ];
    }

    #[DataProvider('malformedTokens')]
    public function test_malformed_tokens_are_rejected(string $token): void
    {
        $this->expectException(LicenseException::class);
        $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z'));
    }

    public function test_wrong_prefix_is_unsupported(): void
    {
        $token = 'BYTA2'.substr($this->signer->sign($this->payload()), 5);

        $this->assertReason(LicenseException::UNSUPPORTED_VERSION, fn () => $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_wrong_signature_length_is_malformed(): void
    {
        [$p, $kid, $payload] = explode('.', $this->signer->sign($this->payload()));
        $token = implode('.', [$p, $kid, $payload, Base64Url::encode(str_repeat("\0", 32))]);

        $this->assertReason(LicenseException::MALFORMED, fn () => $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_signed_but_invalid_json_is_rejected(): void
    {
        $secret = Base64Url::decode($this->keys['secret_key']);
        $bytes = '{"v":1,';
        $sig = sodium_crypto_sign_detached(LicenseToken::signedMessage('bx-test-1', $bytes), $secret);
        $token = implode('.', ['BYTA1', 'bx-test-1', Base64Url::encode($bytes), Base64Url::encode($sig)]);

        $this->assertReason(LicenseException::INVALID_PAYLOAD, fn () => $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public static function invalidPayloads(): array
    {
        return [
            'versión' => [['v' => 2], LicenseException::UNSUPPORTED_VERSION],
            'versión string' => [['v' => '1'], LicenseException::UNSUPPORTED_VERSION],
            'fecha no canónica' => [['issued_at' => '2026-12-01 00:00:00'], LicenseException::INVALID_PAYLOAD],
            'fecha con zona' => [['issued_at' => '2026-12-01T00:00:00+05:00'], LicenseException::INVALID_PAYLOAD],
            'fecha imposible' => [['issued_at' => '2026-02-30T00:00:00Z'], LicenseException::INVALID_PAYLOAD],
            'vence antes de emitir' => [['expires_at' => '2026-11-01T00:00:00Z'], LicenseException::INVALID_PAYLOAD],
            'offline antes de emitir' => [['offline_until' => '2026-11-01T00:00:00Z'], LicenseException::INVALID_PAYLOAD],
            'módulo duplicado' => [['modules' => ['core', 'core']], LicenseException::INVALID_PAYLOAD],
            'módulo inválido' => [['modules' => ['Core!']], LicenseException::INVALID_PAYLOAD],
            'módulos como objeto' => [['modules' => ['a' => 'core']], LicenseException::INVALID_PAYLOAD],
            'dominio sin normalizar' => [['domain' => 'WWW.Pos.Ferreteria.pe'], LicenseException::INVALID_PAYLOAD],
            'installation corto' => [['installation_id' => 'abc'], LicenseException::INVALID_PAYLOAD],
            'license_id tipo' => [['license_id' => 123], LicenseException::INVALID_PAYLOAD],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_signer_refuses_invalid_payloads(array $overrides, string $reason): void
    {
        $this->assertReason($reason, fn () => $this->signer->sign($this->payload($overrides)));
    }

    public function test_key_ring_rejects_bad_keys(): void
    {
        $this->assertReason(LicenseException::INVALID_KEY, fn () => new LicenseKeyRing(['bx-1' => Base64Url::encode('corta')]));
        $this->assertReason(LicenseException::INVALID_KEY, fn () => new LicenseKeyRing(['bx 1' => $this->keys['public_key']]));
        $this->assertReason(LicenseException::INVALID_KEY, fn () => new LicenseKeyRing(['bx-1' => '%%%']));
    }

    private function signRaw(string $bytes, string $kid = 'bx-test-1', ?string $secret = null): string
    {
        $secret ??= Base64Url::decode($this->keys['secret_key']);
        $sig = sodium_crypto_sign_detached(LicenseToken::signedMessage($kid, $bytes), $secret);

        return implode('.', ['BYTA1', $kid, Base64Url::encode($bytes), Base64Url::encode($sig)]);
    }

    public static function nonCanonicalSignedJson(): array
    {
        $base = '{"v":1,"license_id":"BYTA-7F3K-0001","activation_id":"act-1","installation_id":"inst-0f8e2c4a9b7d4e61a3c5","domain":"pos.ferreteria.pe","modules":%s,"plan":"pro","issued_at":"2026-12-01T00:00:00Z","expires_at":"2027-12-01T00:00:00Z","offline_until":"2026-12-08T00:00:00Z"%s}';

        return [
            'modules como objeto vacío' => [sprintf($base, '{}', '')],
            'modules como objeto indexado' => [sprintf($base, '{"0":"core"}', '')],
            'clave duplicada' => [sprintf($base, '["core"]', ',"plan":"enterprise"')],
            'campo extra' => [sprintf($base, '["core"]', ',"x":1')],
            'espacios' => [str_replace(',"plan"', ', "plan"', sprintf($base, '["core"]', ''))],
            'raíz lista' => ['[1,2,3]'],
            'fecha con NUL' => [str_replace('2026-12-01T00:00:00Z', '2026-12-01T00:00:00Z\\u0000', sprintf($base, '["core"]', ''))],
        ];
    }

    #[DataProvider('nonCanonicalSignedJson')]
    public function test_signed_non_canonical_json_is_rejected(string $json): void
    {
        $this->expectException(LicenseException::class);
        $this->verifier->verify($this->signRaw($json), self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z'));
    }

    public function test_canonical_signed_json_matches_signer_output(): void
    {
        $token = $this->signer->sign($this->payload());
        [, , $payload] = explode('.', $token);

        $this->assertTrue($this->verifier->verify($this->signRaw(Base64Url::decode($payload)), self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z'))->isActive());
    }

    public function test_nul_in_date_is_license_exception_not_value_error(): void
    {
        $this->assertReason(LicenseException::INVALID_PAYLOAD, fn () => $this->signer->sign($this->payload(['issued_at' => "2026-12-01T00:00:00Z\0"])));
    }

    public function test_kid_substitution_with_same_public_key_breaks_signature(): void
    {
        // Ambos kid apuntan a la MISMA clave pública: solo el kid firmado lo impide.
        $verifier = new LicenseVerifier(new LicenseKeyRing([
            'bx-test-1' => $this->keys['public_key'],
            'bx-alias' => $this->keys['public_key'],
        ]));
        $token = $this->signer->sign($this->payload());

        $this->assertReason(LicenseException::BAD_SIGNATURE, fn () => $verifier->verify(str_replace('.bx-test-1.', '.bx-alias.', $token), self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_non_canonical_base64_trailing_bits_are_rejected(): void
    {
        [$p, $kid, $payload, $sig] = explode('.', $this->signer->sign($this->payload()));
        // La firma (64 bytes) termina con 2 bits sobrantes en base64: alterarlos no cambia los bytes.
        $last = substr($sig, -1);
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
        $tampered = substr($sig, 0, -1).$alphabet[strpos($alphabet, $last) ^ 1];

        $this->assertReason(LicenseException::MALFORMED, fn () => $this->verifier->verify(implode('.', [$p, $kid, $payload, $tampered]), self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_oversized_payload_is_rejected_before_signature(): void
    {
        $token = $this->signRaw(str_repeat('a', LicenseToken::MAX_PAYLOAD_BYTES + 1));

        $this->assertReason(LicenseException::MALFORMED, fn () => $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_deep_json_is_rejected(): void
    {
        $token = $this->signRaw(str_repeat('[', 50).str_repeat(']', 50));

        $this->assertReason(LicenseException::INVALID_PAYLOAD, fn () => $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z')));
    }

    public function test_clock_rollback_below_high_water_mark_is_restricted(): void
    {
        $token = $this->signer->sign($this->payload());

        $result = $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z'), $this->at('2026-12-09T00:00:00Z'));
        $this->assertSame(LicenseEvaluation::REASON_CLOCK_INVALID, $result->reason);

        $ok = $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-03T00:00:00Z'), $this->at('2026-12-03T00:04:00Z'));
        $this->assertTrue($ok->isActive());
    }

    public function test_tolerated_rollback_cannot_reactivate_restricted_license(): void
    {
        $token = $this->signer->sign($this->payload());

        // La marca ya pasó offline_until; el reloj retrocede 2 minutos (dentro de la tolerancia).
        $result = $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-07T23:59:00Z'), $this->at('2026-12-08T00:01:00Z'));

        $this->assertSame(LicenseState::Restricted, $result->state);
        $this->assertSame(LicenseEvaluation::REASON_OFFLINE_GRACE_EXPIRED, $result->reason);
    }

    public function test_sub_second_boundaries(): void
    {
        $token = $this->signer->sign($this->payload());

        $this->assertFalse($this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-12-08T00:00:00.000001Z'))->isActive());
        $this->assertTrue($this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-11-30T23:55:00Z'))->isActive());
        $this->assertSame(LicenseEvaluation::REASON_CLOCK_INVALID, $this->verifier->verify($token, self::INSTALLATION, self::DOMAIN, $this->at('2026-11-30T23:54:59.999999Z'))->reason);
    }

    public function test_ipv6_license_round_trips(): void
    {
        foreach (['::1' => 'http://[::1]:8000', '2001:db8::1' => '2001:0DB8:0000:0000:0000:0000:0000:0001'] as $domain => $current) {
            $token = $this->signer->sign($this->payload(['domain' => $domain]));
            $this->assertTrue($this->verifier->verify($token, self::INSTALLATION, $current, $this->at('2026-12-03T00:00:00Z'))->isActive());
        }
    }

    public function test_signer_rejects_incoherent_secret_key(): void
    {
        $a = Base64Url::decode($this->keys['secret_key']);
        $b = Base64Url::decode(LicenseSigner::generateKeyPair('bx-test-1')['secret_key']);
        $mixed = substr($a, 0, 32).substr($b, 32);

        $this->assertReason(LicenseException::INVALID_KEY, fn () => new LicenseSigner('bx-test-1', $mixed, substr($b, 32)));
        $this->assertReason(LicenseException::INVALID_KEY, fn () => new LicenseSigner('bx-test-1', $a, substr($b, 32)));
        $this->assertInstanceOf(LicenseSigner::class, new LicenseSigner('bx-test-1', $a, Base64Url::decode($this->keys['public_key'])));
    }

    public function test_numeric_kid_is_not_allowed(): void
    {
        $this->assertReason(LicenseException::INVALID_KEY, fn () => LicenseSigner::generateKeyPair('123'));
        $this->assertReason(LicenseException::INVALID_KEY, fn () => new LicenseKeyRing(['123' => $this->keys['public_key']]));
    }

    public function test_exception_messages_do_not_leak_token(): void
    {
        $token = $this->signer->sign($this->payload());

        try {
            $this->verifier->verify($token, self::INSTALLATION, 'otro.pe', $this->at('2026-12-03T00:00:00Z'));
            $this->fail();
        } catch (LicenseException $e) {
            $this->assertStringNotContainsString(self::DOMAIN, $e->getMessage());
            $this->assertStringNotContainsString(self::INSTALLATION, $e->getMessage());
        }
    }
}
