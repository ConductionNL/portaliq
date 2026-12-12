<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Kernel\Support;

use OCA\Portaliq\Kernel\Support\SessionSigningKey;
use OCA\Portaliq\Kernel\Support\SubjectAssertionIssuer;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Kernel\Support\SubjectAssertionIssuer
 * @uses \OCA\Portaliq\Kernel\Support\SessionSigningKey
 */
class SubjectAssertionIssuerTest extends TestCase {
	private function issuer(string $secret): SubjectAssertionIssuer {
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getValueString')->willReturn($secret);

		return new SubjectAssertionIssuer(new SessionSigningKey($appConfig));
	}

	public function testWithoutASecretNothingIsConfiguredAndNothingIssued(): void {
		$issuer = $this->issuer('');

		$this->assertFalse($issuer->isConfigured());
		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('no dedicated jwt_signing_secret configured');
		$issuer->issueAssertion(['subjectRef' => 'bsn:1']);
	}

	public function testATooShortSecretIsNotConfigured(): void {
		$this->assertFalse($this->issuer('short')->isConfigured());
	}
}
