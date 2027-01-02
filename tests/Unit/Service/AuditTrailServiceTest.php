<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\AuditTrailService;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use ReflectionClass;
use RuntimeException;

/**
 * consume-or-audit-trail-proof-records: a proof record is one row in
 * OpenRegister's audit trail (the real AuditTrail entity), carries no payload,
 * never fails the audited action, and the metrics count those rows per verb.
 *
 * @spec openspec/changes/archive/2026-09-30-consume-or-audit-trail-proof-records/tasks.md#T01
 * @spec openspec/changes/archive/2026-09-30-consume-or-audit-trail-proof-records/tasks.md#T03
 */
class AuditTrailServiceTest extends TestCase {
	/**
	 * The fake audit-trail mapper the service writes into.
	 *
	 * @var FakeAuditTrailMapper
	 */
	private FakeAuditTrailMapper $mapper;

	protected function setUp(): void {
		if (class_exists('OCA\\OpenRegister\\Db\\AuditTrail') === false) {
			$this->markTestSkipped('Set PORTALIQ_OPENREGISTER_LIB to an openregister lib/ to load the real AuditTrail entity.');
		}

		$this->mapper = new FakeAuditTrailMapper();
	}

	private function service(?LoggerInterface $logger = null, bool $withOpenRegister = true): AuditTrailService {
		$container = $this->createMock(ContainerInterface::class);
		if ($withOpenRegister === true) {
			$container->method('get')->with('OCA\\OpenRegister\\Db\\AuditTrailMapper')->willReturn($this->mapper);
		} else {
			$container->method('get')->willThrowException(new RuntimeException('openregister is not installed'));
		}

		return new AuditTrailService($container, $logger ?? $this->createMock(LoggerInterface::class));
	}

	public function testARecordIsOneOpenRegisterAuditRowWithNoPayload(): void {
		$target = '5b0f7c2e-1d7e-4a8f-9c3b-2f6a1e0d4c11';
		$this->service()->record('create', ['subjectRef' => 'party:123', 'organisation' => 'org-a', 'register' => 'dossiq', 'schema' => 'cases', 'id' => $target, 'jti' => 'jti-1', 'appId' => 'dossiq']);

		$this->assertCount(1, $this->mapper->rows);
		$row = $this->mapper->rows[0];
		$this->assertInstanceOf('OCA\\OpenRegister\\Db\\AuditTrail', $row);
		$this->assertSame('portaliq.create', $row->getAction());
		$this->assertSame('party:123', $row->getUser());
		$this->assertSame('jti-1', $row->getSession());
		$this->assertSame('org-a', $row->getOrganisationId());
		$this->assertSame($target, $row->getObjectUuid());
		$this->assertNotEmpty($row->getUuid());
		$this->assertNotNull($row->getCreated());
		// Exactly the target, never the object's payload.
		$this->assertSame(
			['appId' => 'dossiq', 'register' => 'dossiq', 'schema' => 'cases', 'targetId' => $target],
			$row->getChanged()
		);
	}

	public function testTheDownloadHookCallShapeRecordsWithDefaults(): void {
		$this->service()->record('login', ['subjectRef' => 'party:9', 'organisation' => 'org-b', 'register' => 'portaliq', 'schema' => 'session', 'id' => '']);

		$row = $this->mapper->rows[0];
		$this->assertSame('portaliq.login', $row->getAction());
		$this->assertNull($row->getSession());
		$this->assertNull($row->getObjectUuid());
		$this->assertSame('portaliq', $row->getChanged()['appId']);
	}

	public function testAnAppendedFactKeepsItsUuidTimeAndDetailAndLeavesEmptyPartsUnset(): void {
		$created = new \DateTime('2026-01-02T03:04:05+00:00');
		$this->service()->append(
			fact: ['verb' => 'audience', 'subjectRef' => 'party:1', 'organisation' => '', 'register' => 'r', 'schema' => 's', 'targetId' => 'not-a-uuid', 'jti' => '', 'detail' => ['from' => 'client', 'to' => 'staff', 'bad' => 3]],
			uuid: 'u-1',
			created: $created
		);

		$row = $this->mapper->rows[0];
		$this->assertSame(['u-1', 'portaliq.audience', 'party:1', 'party:1'], [$row->getUuid(), $row->getAction(), $row->getUser(), $row->getUserName()]);
		$this->assertSame($created, $row->getCreated());
		$this->assertNull($row->getSession());
		$this->assertNull($row->getOrganisationId());
		$this->assertNull($row->getObjectUuid());
		$this->assertSame(
			['appId' => 'portaliq', 'register' => 'r', 'schema' => 's', 'targetId' => 'not-a-uuid', 'detail' => ['from' => 'client', 'to' => 'staff']],
			$row->getChanged()
		);
	}

	public function testAFailureIsLoggedAndNeverThrown(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning');

		$this->service(logger: $logger, withOpenRegister: false)->record('create', ['subjectRef' => 'party:1', 'organisation' => 'org', 'register' => 'r', 'schema' => 's', 'id' => 'x']);
		$this->assertSame([], $this->mapper->rows);
	}

	public function testTheMetricsCountThePortalRowsPerVerb(): void {
		$service = $this->service();
		$service->record('login', ['subjectRef' => 'party:1', 'organisation' => 'org', 'register' => 'portaliq', 'schema' => 'session', 'id' => '']);
		$service->record('login', ['subjectRef' => 'party:2', 'organisation' => 'org', 'register' => 'portaliq', 'schema' => 'session', 'id' => '']);
		$service->record('download', ['subjectRef' => 'party:1', 'organisation' => 'org', 'register' => 'dossiq', 'schema' => 'cases', 'id' => 'x']);
		// A row OpenRegister wrote itself for an object create is not a portal proof record.
		$this->mapper->rows[] = $this->mapper->foreignRow('create');

		$counts = $service->countsByVerb();

		$this->assertSame(['create' => 0, 'update' => 0, 'forward' => 0, 'download' => 1, 'login' => 2, 'logout' => 0, 'refresh' => 0, 'complete' => 0, 'claim' => 0, 'audience' => 0, 'admin-revoke' => 0, 'preview' => 0], $counts);
	}

	public function testTheCountsAreZeroWithoutOpenRegister(): void {
		$counts = $this->service(withOpenRegister: false)->countsByVerb();

		$this->assertSame(array_fill_keys(AuditTrailService::VERBS, 0), $counts);
	}

	public function testTheServiceCanWriteNowhereButTheAuditTrail(): void {
		$parameters = (new ReflectionClass(AuditTrailService::class))->getConstructor()->getParameters();
		$types = array_map(static fn ($parameter): string => (string)$parameter->getType(), $parameters);

		$this->assertSame([ContainerInterface::class, LoggerInterface::class], $types);
	}
}
