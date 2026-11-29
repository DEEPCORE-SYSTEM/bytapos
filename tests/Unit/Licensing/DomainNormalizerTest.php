<?php

namespace Tests\Unit\Licensing;

use App\Services\Licensing\DomainNormalizer;
use App\Services\Licensing\LicenseException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DomainNormalizerTest extends TestCase
{
    public static function validDomains(): array
    {
        return [
            ['pos.ferreteria.pe', 'pos.ferreteria.pe'],
            ['POS.Ferreteria.PE', 'pos.ferreteria.pe'],
            ['https://pos.ferreteria.pe/login?x=1', 'pos.ferreteria.pe'],
            ['http://pos.ferreteria.pe:8080', 'pos.ferreteria.pe'],
            ['pos.ferreteria.pe:8080/ruta', 'pos.ferreteria.pe'],
            ['www.ferreteria.pe', 'ferreteria.pe'],
            ['https://WWW.ferreteria.pe/', 'ferreteria.pe'],
            ['ferreteria.pe.', 'ferreteria.pe'],
            ['  ferreteria.pe  ', 'ferreteria.pe'],
            ['localhost', 'localhost'],
            ['http://localhost:8000', 'localhost'],
            ['192.168.1.20', '192.168.1.20'],
            ['http://192.168.1.20:8000', '192.168.1.20'],
            ['http://[::1]:8000', '::1'],
            ['http://[2001:DB8:0:0::1]/', '2001:db8::1'],
            ['panadería.pe', 'xn--panadera-i2a.pe'],
            ['wwwx.pe', 'wwwx.pe'],
            ['www.www.ferreteria.pe', 'ferreteria.pe'],
            ['::1', '::1'],
            ['2001:0db8:0000:0000:0000:0000:0000:0001', '2001:db8::1'],
            ['bücher.example。', 'xn--bcher-kva.example'],
            ['bücher.example.', 'xn--bcher-kva.example'],
            ['xn--bcher-kva.example', 'xn--bcher-kva.example'],
            ['ferreteria.pe/ruta://x', 'ferreteria.pe'],
        ];
    }

    #[DataProvider('validDomains')]
    public function test_normalizes(string $input, string $expected): void
    {
        $this->assertSame($expected, DomainNormalizer::normalize($input));
    }

    public static function invalidDomains(): array
    {
        return [
            [''],
            ['   '],
            ['http://'],
            ['user:pass@ferreteria.pe'],
            ['https://admin@ferreteria.pe'],
            ['ferre teria.pe'],
            ["ferreteria.pe\0.evil.com"],
            ['-ferreteria.pe'],
            ['ferreteria-.pe'],
            ['ferre_teria.pe'],
            ['999.1.1.1'],
            ['a..pe'],
            ['http://[zz::1]/'],
            [str_repeat('a', 64).'.pe'],
            ["ferreteria.pe\0"],
            ["ferreteria.pe\n"],
            ['ferreteria.pe..'],
            ['xn--a.example'],
            ['https://ferreteria.pe\\foo'],
            ['http://[::1]x'],
            ['http://[::1'],
            ['https://:443'],
        ];
    }

    #[DataProvider('invalidDomains')]
    public function test_rejects(string $input): void
    {
        $this->expectException(LicenseException::class);
        DomainNormalizer::normalize($input);
    }

    #[DataProvider('validDomains')]
    public function test_is_idempotent(string $input): void
    {
        $once = DomainNormalizer::normalize($input);
        $this->assertSame($once, DomainNormalizer::normalize($once));
    }

    public function test_equals_compares_normalized_forms(): void
    {
        $this->assertTrue(DomainNormalizer::equals('https://www.ferreteria.pe', 'FERRETERIA.pe:443'));
        $this->assertFalse(DomainNormalizer::equals('ferreteria.pe', 'ferreteria.pe.evil.com'));
    }
}
