<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\Connection\ConnectionReporter;
use OCA\Portaliq\Service\IdTokenExpectation;
use OCA\Portaliq\Service\OidcClientService;
use OCA\Portaliq\Service\RsaPublicKeyPem;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\ICache;
use OCP\ICacheFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The broker calls fail closed: discovery and the JWKS fetch answer null on
 * a transport failure, a body that is no JSON or a key list that is missing,
 * and a cached document is served without a second fetch.
 *
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T03
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T04
 * @spec openspec/changes/adopt-connection-registry/specs/app-connections/spec.md#requirement-req-portaliq-conn-003-a-broker-call-reports-what-the-broker-answered-throttled
 */
#[CoversClass(OidcClientService::class)]
#[UsesClass(IdTokenExpectation::class)]
#[UsesClass(RsaPublicKeyPem::class)]
final class OidcClientServiceFailClosedTest extends TestCase {
	private const ISSUER    = 'https://broker.example';
	private const CLIENT_ID = 'rp';
	private const NONCE     = 'n-1';
	private const JWKS_URI  = 'https://broker.example/jwks';

	/**
	 * @var \OpenSSLAsymmetricKey
	 */
	private $key;

	/**
	 * What the reporter was told, as [issuer, answered].
	 *
	 * @var array<int, array{0: string, 1: bool}>
	 */
	private array $reported = [];

	protected function setUp(): void {
		$this->key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
	}

	private function service(IClient $client, ?ICache $cache = null): OidcClientService {
		$clientService = $this->createMock(IClientService::class);
		$clientService->method('newClient')->willReturn($client);
		if ($cache === null) {
			$cache = $this->createMock(ICache::class);
		}

		$cacheFactory = $this->createMock(ICacheFactory::class);
		$cacheFactory->method('createDistributed')->willReturn($cache);
		$reporter = $this->createMock(ConnectionReporter::class);
		$reporter->method('oidcDiscoveryFailed')->willReturnCallback(
			function (string $issuer, bool $answered): bool {
				$this->reported[] = [$issuer, $answered];
				return true;
			}
		);

		return new OidcClientService($clientService, $cacheFactory, $this->createMock(LoggerInterface::class), $reporter);
	}

	private function answering(mixed $body): IResponse {
		$response = $this->createMock(IResponse::class);
		$response->method('getBody')->willReturn($body);
		return $response;
	}

	private function b64Url(string $bytes): string {
		return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
	}

	private function jwks(): array {
		$details = openssl_pkey_get_details($this->key);
		return ['keys' => [['kty' => 'RSA', 'kid' => 'k1', 'n' => $this->b64Url($details['rsa']['n']), 'e' => $this->b64Url($details['rsa']['e'])]]];
	}

	private function token(array $header = ['alg' => 'RS256', 'kid' => 'k1']): string {
		$claims = ['iss' => self::ISSUER, 'aud' => self::CLIENT_ID, 'nonce' => self::NONCE, 'sub' => 's', 'iat' => time(), 'exp' => time() + 600];
		$signed = $this->b64Url((string)json_encode($header)) . '.' . $this->b64Url((string)json_encode($claims));
		openssl_sign($signed, $signature, $this->key, OPENSSL_ALGO_SHA256);
		return $signed . '.' . $this->b64Url($signature);
	}

	public function testACachedDiscoveryDocumentIsServedWithoutAFetch(): void {
		$cached = ['authorization_endpoint' => 'a', 'token_endpoint' => 't', 'jwks_uri' => 'j', 'end_session_endpoint' => ''];
		$cache  = $this->createMock(ICache::class);
		$cache->method('get')->with(self::ISSUER . '/.well-known/openid-configuration')->willReturn($cached);
		$client = $this->createMock(IClient::class);
		$client->expects($this->never())->method('get');

		$this->assertSame($cached, $this->service($client, $cache)->discover(self::ISSUER . '/'));
	}

	public function testAnUnreachableBrokerIsReportedAsNotAnswering(): void {
		$client = $this->createMock(IClient::class);
		$client->method('get')->willThrowException(new RuntimeException('connection refused'));

		$this->assertNull($this->service($client)->discover(self::ISSUER));
		$this->assertSame([[self::ISSUER, false]], $this->reported);
	}

	public function testADiscoveryBodyThatIsNoJsonIsReportedAsAnswered(): void {
		$client = $this->createMock(IClient::class);
		$client->method('get')->willReturnOnConsecutiveCalls($this->answering('<html>'), $this->answering(''));
		$service = $this->service($client);

		$this->assertNull($service->discover(self::ISSUER));
		$this->assertNull($service->discover(self::ISSUER));
		$this->assertSame([[self::ISSUER, true], [self::ISSUER, true]], $this->reported);
	}

	public function testABodyThatCannotBeReadIsNoDocument(): void {
		$response = $this->createMock(IResponse::class);
		$response->method('getBody')->willThrowException(new RuntimeException('stream closed'));
		$client = $this->createMock(IClient::class);
		$client->method('get')->willReturn($response);

		$this->assertNull($this->service($client)->discover(self::ISSUER));
		$this->assertSame([[self::ISSUER, true]], $this->reported);
	}

	public function testAnAuthorizeEndpointWithAQueryGetsTheParametersAppended(): void {
		$url = $this->service($this->createMock(IClient::class))->buildAuthorizationUrl(
			authorizeEndpoint: 'https://broker.example/authorize?realm=demo',
			clientId: 'rp',
			redirectUri: 'https://portal.example/cb',
			scopes: ['openid'],
			state: 's',
			nonce: 'n',
			codeChallenge: 'c'
		);

		$this->assertStringStartsWith('https://broker.example/authorize?realm=demo&', $url);
		$this->assertSame(1, substr_count($url, '?'));
	}

	public function testAValidTokenAgainstTheCachedKeysNeedsNoFetch(): void {
		$cache = $this->createMock(ICache::class);
		$cache->method('get')->with(self::JWKS_URI)->willReturn($this->jwks());
		$client = $this->createMock(IClient::class);
		$client->expects($this->never())->method('get');

		$claims = $this->service($client, $cache)->verifyIdToken($this->token(), self::JWKS_URI, self::ISSUER, self::CLIENT_ID, self::NONCE);

		$this->assertSame('s', $claims['sub']);
	}

	public function testATokenIsRefusedWhenTheRefetchFails(): void {
		$client = $this->createMock(IClient::class);
		$client->expects($this->exactly(2))->method('get')->willThrowException(new RuntimeException('down'));

		$this->assertNull($this->service($client)->verifyIdToken($this->token(), self::JWKS_URI, self::ISSUER, self::CLIENT_ID, self::NONCE));
	}

	public function testAJwksWithoutAKeyListIsRefused(): void {
		$client = $this->createMock(IClient::class);
		$client->expects($this->exactly(2))->method('get')->willReturn($this->answering((string)json_encode(['keys' => 'none'])));
		$cache = $this->createMock(ICache::class);
		$cache->expects($this->never())->method('set');

		$this->assertNull($this->service($client, $cache)->verifyIdToken($this->token(), self::JWKS_URI, self::ISSUER, self::CLIENT_ID, self::NONCE));
	}

	public function testWithoutAJwksAddressNothingIsFetched(): void {
		$client = $this->createMock(IClient::class);
		$client->expects($this->never())->method('get');

		$this->assertNull($this->service($client)->verifyIdToken($this->token(), '', self::ISSUER, self::CLIENT_ID, self::NONCE));
	}

	public function testAHeaderThatIsNoJsonIsRefused(): void {
		$parts    = explode('.', $this->token());
		$parts[0] = $this->b64Url('not json');

		$this->assertNull($this->service($this->createMock(IClient::class))->validateIdTokenAgainstJwks(implode('.', $parts), $this->jwks(), self::ISSUER, self::CLIENT_ID, self::NONCE));
	}

	public function testAKeyWithoutModulusIsRefused(): void {
		$jwks = $this->jwks();
		$jwks['keys'][0]['n'] = '';

		$this->assertNull($this->service($this->createMock(IClient::class))->validateIdTokenAgainstJwks($this->token(), $jwks, self::ISSUER, self::CLIENT_ID, self::NONCE));
		$this->assertNotNull($this->service($this->createMock(IClient::class))->validateIdTokenAgainstJwks($this->token(), $this->jwks(), self::ISSUER, self::CLIENT_ID, self::NONCE));
	}
}
