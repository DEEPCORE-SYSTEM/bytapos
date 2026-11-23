<?php

namespace Tests\Unit;

use App\Utils\SecurityUtil;
use PHPUnit\Framework\TestCase;

class SecurityUtilTest extends TestCase
{
    public function test_sensitive_tokens_and_query_strings_are_removed_from_logged_urls(): void
    {
        $url = 'https://example.test/quote/secret-token?email=customer@example.test&token=other';

        $sanitized = SecurityUtil::sanitizeUrlForLog($url);

        $this->assertSame('https://example.test/quote/***REDACTED***', $sanitized);
        $this->assertStringNotContainsString('customer@example.test', $sanitized);
        $this->assertStringNotContainsString('secret-token', $sanitized);
    }

    public function test_nested_credentials_are_redacted_from_audit_data(): void
    {
        $sanitized = SecurityUtil::redactSensitiveData([
            'email' => 'customer@example.test',
            'gateway' => [
                'client_secret' => 'secret-value',
                'access_token' => 'token-value',
            ],
        ]);

        $this->assertSame('customer@example.test', $sanitized['email']);
        $this->assertSame('***REDACTED***', $sanitized['gateway']['client_secret']);
        $this->assertSame('***REDACTED***', $sanitized['gateway']['access_token']);
    }
}
