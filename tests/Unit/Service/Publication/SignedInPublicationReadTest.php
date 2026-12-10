<?php

/**
 * SignedInPublicationRead: the portal's key and the resident's level, or 404.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-signed-in-reader-opens-a-publication-for-signed-in-readers-req-psr-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Publication;

use OCA\Portaliq\Service\InstanceLoopback;
use OCA\Portaliq\Service\Publication\SignedInPublicationRead;
use OCP\Http\Client\IResponse;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * The trusted read for a signed-in resident.
 */
class SignedInPublicationReadTest extends TestCase {

	/**
	 * The requests the loopback received: path and headers.
	 *
	 * @var list<array{path: string, headers: array<string, string>}>
	 */
	private array $requests = [];

	/**
	 * Build the read with a loopback answering `$status` / `$body`.
	 *
	 * @param array<string, string> $settings The app settings.
	 * @param int                   $status   The answer's status.
	 * @param mixed                 $body     The answer's body.
	 * @param bool                  $throws   The loopback throws.
	 *
	 * @return SignedInPublicationRead
	 */
	private function reads(array $settings, int $status=200, mixed $body=null, bool $throws=false): SignedInPublicationRead {
		$loopback = $this->createMock(InstanceLoopback::class);
		$loopback->method('request')->willReturnCallback(
			function (string $method, string $path, array $options) use ($status, $body, $throws): IResponse {
				$this->requests[] = ['path' => $path, 'headers' => $options['headers']];
				if ($throws === true) {
					throw new RuntimeException('down');
				}

				$response = $this->createMock(IResponse::class);
				$response->method('getStatusCode')->willReturn($status);
				$response->method('getBody')->willReturn(json_encode($body));

				return $response;
			}
		);
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueString')->willReturnCallback(
			static fn (string $app, string $key, string $default=''): string => ($settings[$key] ?? $default)
		);

		return new SignedInPublicationRead(loopback: $loopback, appConfig: $config, logger: new NullLogger());
	}//end reads()

	/**
	 * The key and catalogue a configured portal holds.
	 *
	 * @return array<string, string>
	 */
	private static function configured(): array {
		return [
			SignedInPublicationRead::KEY_SETTING     => 'oc_portal_key',
			SignedInPublicationRead::CATALOG_SETTING => 'publications',
		];
	}//end configured()

	public function testASubstantialResidentIsServedWithTheKeyAndTheLevel(): void {
		$read = $this->reads(settings: self::configured(), body: ['id' => 'pub-1', 'title' => 'Verslag']);

		$this->assertSame(
			expected: ['status' => 200, 'body' => ['id' => 'pub-1', 'title' => 'Verslag']],
			actual: $read->read(id: 'pub-1', subject: ['trust' => 'substantial'])
		);
		$this->assertSame(expected: '/index.php/apps/opencatalogi/api/publications/pub-1', actual: $this->requests[0]['path']);
		$this->assertSame(expected: 'Bearer oc_portal_key', actual: $this->requests[0]['headers']['Authorization']);
		$this->assertSame(expected: 'substantial', actual: $this->requests[0]['headers']['X-Reader-Assurance']);
	}//end testASubstantialResidentIsServedWithTheKeyAndTheLevel()

	public function testALowSessionNeverAsks(): void {
		$read = $this->reads(settings: self::configured(), body: ['id' => 'pub-1']);

		$this->assertSame(expected: 404, actual: $read->read(id: 'pub-1', subject: ['trust' => 'low'])['status']);
		$this->assertSame(expected: 404, actual: $read->read(id: 'pub-1', subject: [])['status']);
		$this->assertSame(expected: [], actual: $this->requests);
	}//end testALowSessionNeverAsks()

	public function testAPortalWithoutAKeyNeverAsks(): void {
		$read = $this->reads(settings: [SignedInPublicationRead::CATALOG_SETTING => 'publications'], body: ['id' => 'pub-1']);

		$this->assertSame(expected: 404, actual: $read->read(id: 'pub-1', subject: ['trust' => 'high'])['status']);
		$this->assertSame(expected: [], actual: $this->requests);
	}//end testAPortalWithoutAKeyNeverAsks()

	public function testAMalformedIdNeverAsks(): void {
		$read = $this->reads(settings: self::configured(), body: ['id' => 'x']);

		$this->assertSame(expected: 404, actual: $read->read(id: '../settings', subject: ['trust' => 'high'])['status']);
		$this->assertSame(expected: [], actual: $this->requests);
	}//end testAMalformedIdNeverAsks()

	public function testARefusalIsNotFound(): void {
		$this->assertSame(
			expected: ['status' => 404, 'body' => null],
			actual: $this->reads(settings: self::configured(), status: 404, body: ['message' => 'Not found'])->read(id: 'pub-1', subject: ['trust' => 'high'])
		);
	}//end testARefusalIsNotFound()

	public function testAnotherObjectIsNotFound(): void {
		$this->assertSame(
			expected: 404,
			actual: $this->reads(settings: self::configured(), body: ['id' => 'pub-2'])->read(id: 'pub-1', subject: ['trust' => 'high'])['status']
		);
	}//end testAnotherObjectIsNotFound()

	public function testAFailedCallIsNotFound(): void {
		$this->assertSame(
			expected: 404,
			actual: $this->reads(settings: self::configured(), throws: true)->read(id: 'pub-1', subject: ['trust' => 'high'])['status']
		);
	}//end testAFailedCallIsNotFound()


	public function testAnAnswerThatIsNoObjectIsNotFound(): void {
		$this->assertSame(
			expected: 404,
			actual: $this->reads(settings: self::configured(), body: 'pub-1')->read(id: 'pub-1', subject: ['trust' => 'high'])['status']
		);
	}//end testAnAnswerThatIsNoObjectIsNotFound()

	public function testAMalformedSelfStillMatchesByUuid(): void {
		$body = ['@self' => 'broken', 'uuid' => 'pub-1', 'title' => 'Verslag'];

		$this->assertSame(
			expected: ['status' => 200, 'body' => $body],
			actual: $this->reads(settings: self::configured(), body: $body)->read(id: 'pub-1', subject: ['trust' => 'high'])
		);
	}//end testAMalformedSelfStillMatchesByUuid()
}//end class
