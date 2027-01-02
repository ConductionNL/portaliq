<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use DateInterval;
use DateTimeImmutable;
use Opis\JsonSchema\Validator;
use OCA\Portaliq\Service\OidcStateStoreService;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use PHPUnit\Framework\TestCase;

/**
 * portal-oidc-broker-login T02: single-use, TTL-bounded OIDC `state` storage
 * — the CSRF/replay guard the callback depends on. An unknown state, a
 * replayed (already-`used`) state, and an expired state all fail closed to
 * null; a state is marked `used` as part of a successful `consume()`, so a
 * second consumption of the SAME state — the replay case — also fails.
 *
 * @spec openspec/changes/portal-oidc-broker-login/tasks.md#T02
 * @spec openspec/specs/supplier-portal/spec.md#scenario-every-validation-failure-is-an-identical-generic-error
 */
class OidcStateStoreServiceTest extends TestCase {
	use PendingLoginTrait;


	public function testCreateThenConsumeReturnsTheStoredPayload(): void {
		$service = $this->serviceWithStore();

		$created = $this->startLogin($service, state: 'state-1', nonce: 'nonce-1', codeVerifier: 'verifier-1', org: 'gemeente-x', provider: 'eherkenning', returnTo: '/portal');
		$this->assertTrue($created);

		$consumed = $service->consume(state: 'state-1');
		$this->assertSame(
			['nonce' => 'nonce-1', 'codeVerifier' => 'verifier-1', 'org' => 'gemeente-x', 'provider' => 'eherkenning', 'returnTo' => '/portal', 'route' => 'oidc', 'silent' => false, 'portal' => ''],
			$consumed
		);

	}//end testCreateThenConsumeReturnsTheStoredPayload()

	/**
	 * portal-scoping-and-auth Task 4: an OIDC and a broker row both keep the
	 * portal the login started on, fit the real portalOidcState schema, and
	 * hand it back once consumed, so the callback binds the session to it.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
	 */
	public function testARowKeepsThePortalTheLoginStartedOn(): void {
		$store   = [];
		$service = $this->serviceWithStore(store: $store);

		$this->assertTrue($this->startLogin($service, state: 'state-p', nonce: 'nonce-p', codeVerifier: 'verifier-p', org: 'gemeente-x', provider: 'digid', returnTo: '/portal', portal: 'portal-a'));
		$this->assertTrue($service->createBroker(state: 'relay-p', org: 'gemeente-x', provider: 'digid', returnTo: '/portal', portal: 'portal-b'));

		$register   = json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Settings/portaliq_register.json'), true);
		$schema     = $register['components']['schemas']['portalOidcState'];
		$jsonSchema = json_decode((string)json_encode(['type' => 'object', 'required' => $schema['required'], 'properties' => $schema['properties'], 'additionalProperties' => false]), false);
		foreach ($store as $row) {
			unset($row['uuid']);
			$this->assertTrue((new Validator())->validate(json_decode((string)json_encode($row), false), $jsonSchema)->isValid(), 'the row fits portalOidcState with nothing undeclared');
		}

		$this->assertSame('portal-a', $service->consume(state: 'state-p')['portal']);
		$this->assertSame('portal-b', $service->consume(state: 'relay-p')['portal']);
	}//end testARowKeepsThePortalTheLoginStartedOn()

	/**
	 * signin-integriq-broker-login T03: a broker row records its route, has no
	 * PKCE verifier, fits the real portalOidcState schema, and comes back
	 * marked `broker` once.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-broker-start-binds-the-login-to-one-organisation-and-one-provider-req-bel-002
	 */
	public function testBrokerRowRecordsItsRoute(): void {
		$store = [];
		$service = $this->serviceWithStore(store: $store);

		$this->assertTrue($service->createBroker(state: 'relay-1', org: 'gemeente-x', provider: 'digid', returnTo: '/portal'));

		$row = array_values($store)[0];
		unset($row['uuid']);
		$this->assertSame('broker', $row['route']);
		$this->assertArrayNotHasKey('codeVerifier', $row);

		$register = json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Settings/portaliq_register.json'), true);
		$schema = $register['components']['schemas']['portalOidcState'];
		$jsonSchema = json_decode((string)json_encode(['type' => 'object', 'required' => $schema['required'], 'properties' => $schema['properties']]), false);
		$this->assertTrue((new Validator())->validate(json_decode((string)json_encode($row), false), $jsonSchema)->isValid(), 'the broker row fits portalOidcState');

		$consumed = $service->consume(state: 'relay-1');
		$this->assertSame('broker', $consumed['route']);
		$this->assertSame('digid', $consumed['provider']);
		$this->assertSame('', $consumed['codeVerifier']);
		$this->assertNull($service->consume(state: 'relay-1'), 'once');
	}//end testBrokerRowRecordsItsRoute()

	/**
	 * REQ-SIS-005: a silent start records `silent: true` on its row, the row
	 * fits the real portalOidcState schema with nothing undeclared, and the
	 * consumed row says it was silent.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T07
	 */
	public function testASilentRowRecordsTheFlag(): void {
		$store = [];
		$service = $this->serviceWithStore(store: $store);

		$this->assertTrue($this->startLogin($service, state: 'state-s', nonce: 'nonce-s', codeVerifier: 'verifier-s', org: 'gemeente-x', provider: 'digid', returnTo: '/portal', silent: true));

		$row = array_values($store)[0];
		unset($row['uuid']);
		$this->assertTrue($row['silent']);

		$register = json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Settings/portaliq_register.json'), true);
		$schema = $register['components']['schemas']['portalOidcState'];
		$jsonSchema = json_decode((string)json_encode(['type' => 'object', 'required' => $schema['required'], 'properties' => $schema['properties'], 'additionalProperties' => false]), false);
		$this->assertTrue((new Validator())->validate(json_decode((string)json_encode($row), false), $jsonSchema)->isValid(), 'the silent row fits portalOidcState');

		$this->assertTrue($service->consume(state: 'state-s')['silent']);

	}//end testASilentRowRecordsTheFlag()

	public function testConsumingAnUnknownStateFailsClosed(): void {
		$service = $this->serviceWithStore();

		$this->assertNull($service->consume(state: 'never-created'));

	}//end testConsumingAnUnknownStateFailsClosed()

	public function testConsumingTheSameStateTwiceFailsClosedTheSecondTime(): void {
		$service = $this->serviceWithStore();

		$this->startLogin($service, state: 'state-1', nonce: 'n', codeVerifier: 'v', org: 'o', provider: 'digid', returnTo: '/portal');

		$this->assertNotNull($service->consume(state: 'state-1'));
		// Replay — the SAME state a second time must fail closed.
		$this->assertNull($service->consume(state: 'state-1'));

	}//end testConsumingTheSameStateTwiceFailsClosedTheSecondTime()

	public function testAnExpiredStateFailsClosedEvenIfNeverConsumed(): void {
		$store = [];
		$service = $this->serviceWithStore($store);

		$this->startLogin($service, state: 'state-1', nonce: 'n', codeVerifier: 'v', org: 'o', provider: 'digid', returnTo: '/portal');
		// Backdate expiresAt into the past — simulates a stale round trip.
		$uuid = array_key_first($store);
		$store[$uuid]['expiresAt'] = (new DateTimeImmutable())->sub(new DateInterval('PT10M'))->format(DATE_ATOM);

		$this->assertNull($service->consume(state: 'state-1'));

	}//end testAnExpiredStateFailsClosedEvenIfNeverConsumed()

	public function testAnEmptyStateIsRejectedOnBothPaths(): void {
		$service = $this->serviceWithStore();

		$this->assertFalse($this->startLogin($service, state: '', nonce: 'n', codeVerifier: 'v', org: 'o', provider: 'digid', returnTo: '/portal'));
		$this->assertNull($service->consume(state: ''));

	}//end testAnEmptyStateIsRejectedOnBothPaths()

	public function testAWriteFailureAtCreateFailsClosed(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('createObject')->willReturn(null);

		$reader = $this->createMock(PortalObjectReader::class);
		$service = new OidcStateStoreService($writer, $reader);

		$this->assertFalse($this->startLogin($service, state: 's', nonce: 'n', codeVerifier: 'v', org: 'o', provider: 'digid', returnTo: '/portal'));

	}//end testAWriteFailureAtCreateFailsClosed()

	/**
	 * Build a service backed by a tiny in-memory OR fake — the SAME pattern
	 * used by PortalSessionServiceTest. When a test needs to tamper with a
	 * stored row directly (e.g. backdating `expiresAt`), it passes its own
	 * `$store` variable BY REFERENCE so the fake writer/reader operate on
	 * that exact array.
	 *
	 * @param array<string, array<string, mixed>> $store The backing store
	 *                                                   (by reference — a
	 *                                                   caller may inspect/
	 *                                                   mutate it after calls).
	 *
	 * @return OidcStateStoreService
	 */
	private function serviceWithStore(array &$store = []): OidcStateStoreService {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('createObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, array $data) use (&$store) {
				$uuid = 'uuid-' . (count($store) + 1);
				$data['uuid'] = $uuid;
				$store[$uuid] = $data;
				return $data;
			}
		);
		$writer->method('updateObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, string $id, array $data) use (&$store) {
				if (isset($store[$id]) === false) {
					return null;
				}

				$store[$id] = array_merge($store[$id], $data);
				return $store[$id];
			}
		);

		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation = '', int $limit = 200) use (&$store) {
				$matches = [];
				foreach ($store as $row) {
					if (($row[$scopeField] ?? null) === $subjectRef) {
						$matches[] = $row;
					}
				}

				return $matches;
			}
		);

		return new OidcStateStoreService($writer, $reader);
	}//end serviceWithStore()

	/**
	 * A broker row needs a state; without one nothing is written.
	 *
	 * @return void
	 */
	public function testABrokerRowWithoutAStateIsRefusedWithoutAWrite(): void {
		$store   = [];
		$service = $this->serviceWithStore($store);

		$this->assertFalse($service->createBroker(state: '', org: 'o', provider: 'p', returnTo: '/portal'));
		$this->assertSame([], $store);
	}//end testABrokerRowWithoutAStateIsRefusedWithoutAWrite()

	/**
	 * A state whose expiry is missing or unreadable fails closed.
	 *
	 * @return void
	 */
	public function testAMissingOrUnreadableExpiryFailsClosed(): void {
		foreach (['', 'not a date at all'] as $expiresAt) {
			$store   = [];
			$service = $this->serviceWithStore($store);
			$this->startLogin($service, state: 'state-1', nonce: 'n', codeVerifier: 'v', org: 'o', provider: 'digid', returnTo: '/portal');
			$store['uuid-1']['expiresAt'] = $expiresAt;

			$this->assertNull($service->consume(state: 'state-1'), 'expiresAt: '.$expiresAt);
			$this->assertFalse($store['uuid-1']['used'], 'a state that fails closed is not marked used');
		}
	}//end testAMissingOrUnreadableExpiryFailsClosed()

	/**
	 * A state that cannot be marked used — no identifier, or the write
	 * fails — is never handed out.
	 *
	 * @return void
	 */
	public function testAStateThatCannotBeMarkedUsedIsNotHandedOut(): void {
		$store   = [];
		$service = $this->serviceWithStore($store);
		$this->startLogin($service, state: 'state-1', nonce: 'n', codeVerifier: 'v', org: 'o', provider: 'digid', returnTo: '/portal');
		$row = $store['uuid-1'];
		unset($row['uuid']);
		$store = ['anonymous' => $row];

		$this->assertNull($service->consume(state: 'state-1'), 'a row without an identifier');

		$store = ['uuid-9' => (['uuid' => 'uuid-gone'] + $row)];
		$this->assertNull($service->consume(state: 'state-1'), 'the used-mark write fails');
	}//end testAStateThatCannotBeMarkedUsedIsNotHandedOut()
}//end class
