<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalSchemaReader;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindOptions;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;

/**
 * Tests the OR writer: it degrades to null without OpenRegister, and — the
 * security-critical part — it STAMPS the subject ref + tenant server-side,
 * overriding any client-supplied value, and writes with OR RBAC bypassed.
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T06
 */
class PortalObjectWriterTest extends TestCase {

	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	public function testReturnsNullWhenOpenRegisterUnavailable(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('OR not installed'));

		$writer = new PortalObjectWriter($container, $this->createMock(LoggerInterface::class));
		$this->assertNull($writer->createObject('portaliq', 'exampleDocument', 'subjectRef', 's1', 'org-1', ['title' => 'X']));

	}//end testReturnsNullWhenOpenRegisterUnavailable()

	public function testAnUpdateWithoutOpenRegisterWritesNothing(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('OR not installed'));

		$writer = new PortalObjectWriter($container, $this->createMock(LoggerInterface::class));

		$this->assertNull($writer->updateObject('portaliq', 'exampleDocument', 'subjectRef', 's1', 'org-1', 'obj-1', ['title' => 'X']));
		$this->assertNull($writer->updateObject('portaliq', 'exampleDocument', 'subjectRef', 's1', 'org-1', '', ['title' => 'X']));

	}//end testAnUpdateWithoutOpenRegisterWritesNothing()

	/**
	 * A write the owning app's hook stopped is told apart from a store failure.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-refusal-by-the-records-own-app-must-read-as-no-longer-possible-req-orr-001
	 */
	public function testAWriteTheOwningAppRefusedIsMarkedAsSuch(): void {
		$writer = $this->writerThrowing(failure: new \OCA\OpenRegister\Exception\HookStoppedException(message: 'Could not verify the parent is open'));

		$created = $writer->createObject(
			register: 'decidiq',
			schema: 'consultation-reaction',
			scopeField: 'submitterId',
			subjectRef: 's1',
			organisation: 'org-1',
			data: ['body' => 'Te laat']
		);

		$this->assertNull(actual: $created);
		$this->assertTrue(condition: $writer->lastRefusedByOwner());
		$this->assertSame(expected: 'Could not verify the parent is open', actual: $writer->lastFailure());
	}//end testAWriteTheOwningAppRefusedIsMarkedAsSuch()

	/**
	 * Any other failure of the store is not an owner's refusal.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-refusal-by-the-records-own-app-must-read-as-no-longer-possible-req-orr-001
	 */
	public function testAStoreFailureIsNotAnOwnersRefusal(): void {
		$writer = $this->writerThrowing(failure: new RuntimeException(message: 'database is down'));

		$created = $writer->createObject(
			register: 'decidiq',
			schema: 'consultation-reaction',
			scopeField: 'submitterId',
			subjectRef: 's1',
			organisation: 'org-1',
			data: ['body' => 'Nu']
		);

		$this->assertNull(actual: $created);
		$this->assertFalse(condition: $writer->lastRefusedByOwner());
	}//end testAStoreFailureIsNotAnOwnersRefusal()

	/**
	 * A writer whose object service throws on save.
	 *
	 * @param \Throwable $failure What the save throws.
	 *
	 * @return PortalObjectWriter
	 */
	private function writerThrowing(\Throwable $failure): PortalObjectWriter {
		$objectService = new class($failure) {
			/**
			 * Constructor.
			 *
			 * @param \Throwable $failure What the save throws.
			 */
			public function __construct(private \Throwable $failure) {
			}

			/**
			 * Throws what it was given.
			 *
			 * @param array<string, mixed> $object        The object.
			 * @param ObjectSaveOptions    $options       The options.
			 * @param bool                 $_rbac         RBAC.
			 * @param bool                 $_multitenancy Multitenancy.
			 *
			 * @return array<string, mixed>
			 */
			public function saveObject(
				array $object,
				ObjectSaveOptions $options = new ObjectSaveOptions(),
				bool $_rbac = true,
				bool $_multitenancy = true
			): array {
				throw $this->failure;
			}
		};

		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			function (string $id) use ($objectService) {
				if ($id === self::OS) {
					return $objectService;
				}

				throw new RuntimeException('no service: ' . $id);
			}
		);

		return new PortalObjectWriter(container: $container, logger: $this->createMock(originalClassName: LoggerInterface::class));
	}//end writerThrowing()

	public function testStampsOwnershipOverClientInputAndBypassesRbac(): void {
		$objectService = new class {

			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			public mixed $register = null;

			public mixed $schema = null;

			public bool $rbac = true;

			public bool $multitenancy = true;

			/**
			 * @param array<string,mixed> $object
			 *
			 * @return array<string,mixed>
			 */
			public function saveObject(
				array $object,
				ObjectSaveOptions $options = new ObjectSaveOptions(),
				bool $_rbac = true,
				bool $_multitenancy = true
			): array {
				$extend = $options->extend;
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved = $object;
				$this->register = $register;
				$this->schema = $schema;
				$this->rbac = $_rbac;
				$this->multitenancy = $_multitenancy;
				return array_merge($object, ['id' => 'new-id']);
			}//end saveObject()
		};

		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			function (string $id) use ($objectService) {
				if ($id === self::OS) {
					return $objectService;
				}

				throw new RuntimeException('no service: ' . $id);
			}
		);

		$writer = new PortalObjectWriter($container, $this->createMock(LoggerInterface::class));
		// The client tries to smuggle a foreign subjectRef — it must be overwritten.
		$result = $writer->createObject('portaliq', 'exampleDocument', 'subjectRef', 's1', 'org-1', ['title' => 'X', 'subjectRef' => 'HACKER']);

		$this->assertSame('s1', $objectService->saved['subjectRef']);
		$this->assertSame('org-1', $objectService->saved['organisation']);
		$this->assertSame('X', $objectService->saved['title']);
		$this->assertSame('portaliq', $objectService->register);
		$this->assertSame('exampleDocument', $objectService->schema);
		$this->assertFalse($objectService->rbac);
		$this->assertFalse($objectService->multitenancy);
		$this->assertSame('new-id', $result['id']);

	}//end testStampsOwnershipOverClientInputAndBypassesRbac()

	public function testUpdateReturnsNullWhenOpenRegisterUnavailable(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('OR not installed'));

		$writer = new PortalObjectWriter($container, $this->createMock(LoggerInterface::class));
		$this->assertNull($writer->updateObject('portaliq', 'exampleDocument', 'subjectRef', 's1', 'org-1', 'd-1', ['title' => 'X']));

	}//end testUpdateReturnsNullWhenOpenRegisterUnavailable()

	/**
	 * Happy path: the subject patches its OWN object — only the whitelisted
	 * field changes, unrelated fields are preserved, the scope field is
	 * re-stamped, and the save targets the id (`uuid`) so OR UPDATES.
	 */
	public function testUpdatePatchesTheSubjectsOwnObjectAndReStampsScope(): void {
		$objectService = $this->updatableObjectService(
			[
				'exampleDocument' => [
					['id' => 'd-1', 'subjectRef' => 's1', 'organisation' => 'org-1', 'title' => 'Old', 'status' => 'open', 'internalNotes' => 'keep me'],
				],
			]
		);

		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);
		$result = $writer->updateObject('portaliq', 'exampleDocument', 'subjectRef', 's1', 'org-1', 'd-1', ['title' => 'New']);

		$this->assertTrue($objectService->saveCalled);
		// Whitelisted field changed; unrelated field preserved (a PATCH).
		$this->assertSame('New', $objectService->saved['title']);
		$this->assertSame('keep me', $objectService->saved['internalNotes']);
		// Scope re-stamped; the id preserved so OR updates, not creates.
		$this->assertSame('s1', $objectService->saved['subjectRef']);
		$this->assertSame('org-1', $objectService->saved['organisation']);
		$this->assertSame('d-1', $objectService->savedUuid);
		// The OR-managed @self envelope never round-trips into the save data.
		$this->assertArrayNotHasKey('@self', $objectService->saved);
		$this->assertFalse($objectService->rbac);
		$this->assertSame('New', $result['title']);

	}//end testUpdatePatchesTheSubjectsOwnObjectAndReStampsScope()

	/**
	 * case-write-keeps-text-properties-as-text: a text-only property the
	 * store read back as a list goes back as its JSON text; the written field
	 * goes as written.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-update-must-send-a-stored-text-property-back-as-text
	 */
	public function testAnUpdateSendsAStoredTextPropertyBackAsText(): void {
		$history = [['status' => 'ontvangen', 'enteredAt' => '2026-11-26T15:40:00+00:00']];
		$objectService = $this->updatableObjectService(
			rowsPerSchema: ['case' => [['id' => 'c-1', 'subjectRef' => 's1', 'organisation' => 'org-1', 'statusHistory' => $history, 'tags' => ['woo']]]]
		);
		$schemaReader = $this->createMock(originalClassName: PortalSchemaReader::class);
		$schemaReader->method('readSchema')->with('case')->willReturn(
			['properties' => ['statusHistory' => ['type' => 'string'], 'tags' => ['type' => 'array'], 'withdrawalReason' => ['type' => 'string']]]
		);
		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class),
			schemaReader: $schemaReader
		);

		$writer->updateObject(
			register: 'dossiq',
			schema: 'case',
			scopeField: 'subjectRef',
			subjectRef: 's1',
			organisation: 'org-1',
			id: 'c-1',
			data: static fn (array $row): array => ['withdrawalReason' => 'Niet meer nodig']
		);

		$this->assertSame(expected: '[{"status":"ontvangen","enteredAt":"2026-11-26T15:40:00+00:00"}]', actual: $objectService->saved['statusHistory']);
		$this->assertSame(expected: ['woo'], actual: $objectService->saved['tags']);
		$this->assertSame(expected: 'Niet meer nodig', actual: $objectService->saved['withdrawalReason']);
	}//end testAnUpdateSendsAStoredTextPropertyBackAsText()

	/**
	 * inbox-read-receipt-on-request T03: a closure decides the fields from the
	 * row the writer has just proven the subject's own, and a foreign row never
	 * reaches it.
	 *
	 * @spec openspec/changes/inbox-read-receipt-on-request/tasks.md#t03
	 */
	public function testAClosureDecidesTheFieldsFromTheVerifiedRow(): void {
		$objectService = $this->updatableObjectService(
			['portalMessage' => [['id' => 'm-1', 'subjectRef' => 's1', 'organisation' => 'org-1', 'readAt' => '2026-10-08T09:14:00Z']]]
		);
		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);
		$seen = null;

		$writer->updateObject('portaliq', 'portalMessage', 'subjectRef', 's1', 'org-1', 'm-1', static function (array $row) use (&$seen): array {
			$seen = $row['readAt'];
			return ['read' => true];
		});
		$this->assertSame('2026-10-08T09:14:00Z', $seen);
		$this->assertTrue($objectService->saved['read']);
		$this->assertSame('2026-10-08T09:14:00Z', $objectService->saved['readAt']);

		$called = false;
		$foreign = $writer->updateObject('portaliq', 'portalMessage', 'subjectRef', 'someone-else', 'org-1', 'm-1', static function (array $row) use (&$called): array {
			$called = true;
			return [];
		});
		$this->assertNull($foreign);
		$this->assertFalse($called);
	}//end testAClosureDecidesTheFieldsFromTheVerifiedRow()

	/**
	 * ISOLATION / IDOR (closes #16): the subject supplies an id it does NOT
	 * own. Ownership is re-verified against OpenRegister FIRST, so the write is
	 * REFUSED — saveObject is never called — and null is returned (→ 404).
	 */
	public function testUpdateRefusesToPatchAForeignOwnedObjectAndNeverWrites(): void {
		$objectService = $this->updatableObjectService(
			[
				'exampleDocument' => [
					// The row exists, but belongs to a DIFFERENT subject.
					['id' => 'd-2', 'subjectRef' => 's2', 'organisation' => 'org-1', 'title' => 'Victim'],
				],
			]
		);

		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);
		$result = $writer->updateObject('portaliq', 'exampleDocument', 'subjectRef', 's1', 'org-1', 'd-2', ['title' => 'HACKED']);

		$this->assertNull($result);
		// THE pin: the write NEVER happened — ownership is verified before any save.
		$this->assertFalse($objectService->saveCalled);

	}//end testUpdateRefusesToPatchAForeignOwnedObjectAndNeverWrites()

	/**
	 * ISOLATION: a foreign tenant's row (same scope value) is also refused
	 * before any write.
	 */
	public function testUpdateRefusesAForeignTenantBeforeAnyWrite(): void {
		$objectService = $this->updatableObjectService(
			[
				'exampleDocument' => [
					['id' => 'd-3', 'subjectRef' => 's1', 'organisation' => 'org-2', 'title' => 'Other tenant'],
				],
			]
		);

		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);
		$this->assertNull($writer->updateObject('portaliq', 'exampleDocument', 'subjectRef', 's1', 'org-1', 'd-3', ['title' => 'X']));
		$this->assertFalse($objectService->saveCalled);

	}//end testUpdateRefusesAForeignTenantBeforeAnyWrite()

	public function testUpdateReturnsNullForANonExistentIdWithoutWriting(): void {
		$objectService = $this->updatableObjectService(
			[
				'exampleDocument' => [
					['id' => 'd-1', 'subjectRef' => 's1', 'title' => 'Mine'],
				],
			]
		);

		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);
		$this->assertNull($writer->updateObject('portaliq', 'exampleDocument', 'subjectRef', 's1', '', 'nope', ['title' => 'X']));
		$this->assertFalse($objectService->saveCalled);

	}//end testUpdateReturnsNullForANonExistentIdWithoutWriting()

	/**
	 * Defense in depth: even if a caller sneaks the scope field into `$data`
	 * (it should never be whitelisted), it is re-stamped to the subject's ref
	 * — a patch can never move a row out of the subject's scope.
	 */
	public function testUpdateReStampsScopeEvenWhenClientSneaksItIn(): void {
		$objectService = $this->updatableObjectService(
			[
				'exampleDocument' => [
					['id' => 'd-1', 'subjectRef' => 's1', 'organisation' => 'org-1', 'title' => 'Mine'],
				],
			]
		);

		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);
		// Client tries to smuggle a foreign subjectRef into the patch body.
		$writer->updateObject('portaliq', 'exampleDocument', 'subjectRef', 's1', 'org-1', 'd-1', ['title' => 'New', 'subjectRef' => 'HACKER']);

		$this->assertTrue($objectService->saveCalled);
		$this->assertSame('s1', $objectService->saved['subjectRef']);

	}//end testUpdateReStampsScopeEvenWhenClientSneaksItIn()

	public function testUpdateFailsClosedOnOpenRegisterWriteError(): void {
		$objectService = $this->updatableObjectService(
			[
				'exampleDocument' => [
					['id' => 'd-1', 'subjectRef' => 's1', 'organisation' => 'org-1', 'title' => 'Mine'],
				],
			],
			throwOnSave: true
		);

		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);
		$this->assertNull($writer->updateObject('portaliq', 'exampleDocument', 'subjectRef', 's1', 'org-1', 'd-1', ['title' => 'X']));

	}//end testUpdateFailsClosedOnOpenRegisterWriteError()

	/**
	 * LIST MEMBERSHIP (portal-scope-list-membership): a subject on a shared
	 * list may patch the row, and the stored list is kept whole. A client
	 * value for the scope field never wins, so a patch can neither drop the
	 * other members nor add anyone.
	 */
	public function testUpdateOnAListScopeFieldContainingTheRefKeepsTheList(): void {
		$objectService = $this->updatableObjectService(
			[
				'submission' => [
					['id' => 'sub-1', 'learnerRefs' => ['learner-1', 'learner-2'], 'feedbackText' => 'old'],
				],
			]
		);

		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);
		$result = $writer->updateObject('learniq', 'submission', 'learnerRefs', 'learner-1', '', 'sub-1', ['feedbackText' => 'new', 'learnerRefs' => ['intruder']]);

		$this->assertTrue($objectService->saveCalled);
		$this->assertSame(['learner-1', 'learner-2'], $objectService->saved['learnerRefs']);
		$this->assertSame('new', $objectService->saved['feedbackText']);
		$this->assertSame('sub-1', $objectService->savedUuid);
		$this->assertSame('new', $result['feedbackText']);

	}//end testUpdateOnAListScopeFieldContainingTheRefKeepsTheList()

	/**
	 * ISOLATION / IDOR: a list without the subject's value, and an empty list,
	 * are refused before any write.
	 */
	public function testUpdateRefusesAListScopeFieldWithoutTheRef(): void {
		$objectService = $this->updatableObjectService(
			[
				'submission' => [
					['id' => 'sub-2', 'learnerRefs' => ['learner-2']],
					['id' => 'sub-3', 'learnerRefs' => []],
					['id' => 'sub-4', 'learnerRefs' => ['value' => 'learner-1']],
					// A list match does not skip the tenant check.
					['id' => 'sub-5', 'learnerRefs' => ['learner-1'], 'organisation' => 'org-2'],
				],
			]
		);

		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);
		$this->assertNull($writer->updateObject('learniq', 'submission', 'learnerRefs', 'learner-1', 'org-1', 'sub-5', ['feedbackText' => 'X']));

		$this->assertNull($writer->updateObject('learniq', 'submission', 'learnerRefs', 'learner-1', '', 'sub-2', ['feedbackText' => 'X']));
		$this->assertNull($writer->updateObject('learniq', 'submission', 'learnerRefs', 'learner-1', '', 'sub-3', ['feedbackText' => 'X']));
		$this->assertNull($writer->updateObject('learniq', 'submission', 'learnerRefs', 'learner-1', '', 'sub-4', ['feedbackText' => 'X']));
		$this->assertFalse($objectService->saveCalled);

	}//end testUpdateRefusesAListScopeFieldWithoutTheRef()

	/**
	 * CREATE on an `array` scope field: the stamp is the subject's own ref as
	 * a one-element list, overwriting any client value.
	 */
	public function testCreateStampsAOneElementListForAnArrayScopeField(): void {
		$objectService = $this->updatableObjectService([]);
		$schemaReader = $this->createMock(PortalSchemaReader::class);
		$schemaReader->method('readSchema')->with('submission')->willReturn(
			['slug' => 'submission', 'properties' => ['learnerRefs' => ['type' => 'array', 'items' => ['type' => 'string']]]]
		);

		$writer = new PortalObjectWriter($this->container($objectService), $this->createMock(LoggerInterface::class), $schemaReader);
		$writer->createObject('learniq', 'submission', 'learnerRefs', 'learner-1', '', ['assignmentId' => 'a-1', 'learnerRefs' => ['intruder']]);

		$this->assertTrue($objectService->saveCalled);
		$this->assertSame(['learner-1'], $objectService->saved['learnerRefs']);
		$this->assertSame('a-1', $objectService->saved['assignmentId']);

	}//end testCreateStampsAOneElementListForAnArrayScopeField()

	/**
	 * CREATE on any other scope field keeps the single-value stamp: a string
	 * property, an unreadable schema, and no schema reader at all.
	 */
	public function testCreateStampsTheSingleValueWhenTheSchemaIsNotAnArray(): void {
		$stringSchema = $this->createMock(PortalSchemaReader::class);
		$stringSchema->method('readSchema')->willReturn(['properties' => ['subjectRef' => ['type' => 'string']]]);
		$unreadable = $this->createMock(PortalSchemaReader::class);
		$unreadable->method('readSchema')->willReturn(null);

		foreach ([$stringSchema, $unreadable, null] as $schemaReader) {
			$objectService = $this->updatableObjectService([]);
			$writer = new PortalObjectWriter($this->container($objectService), $this->createMock(LoggerInterface::class), $schemaReader);
			$writer->createObject('portaliq', 'exampleDocument', 'subjectRef', 's1', '', ['title' => 'X', 'subjectRef' => ['HACKER']]);

			$this->assertSame('s1', $objectService->saved['subjectRef']);
		}

	}//end testCreateStampsTheSingleValueWhenTheSchemaIsNotAnArray()

	/**
	 * The saved object is the stored row patched by the fields, in the stored
	 * key order: the envelope dropped, the organisation never added or changed,
	 * and the scope field re-stamped in place.
	 *
	 * @return void
	 */
	public function testUpdateSavesTheExactMergedRowAndNeverAddsAnOrganisation(): void {
		$objectService = $this->updatableObjectService(
			rowsPerSchema: [
				'exampleDocument' => [
					['@self' => ['id' => 'd-1'], 'id' => 'd-1', 'subjectRef' => 's1', 'title' => 'Old', 'status' => 'open'],
				],
			]
		);
		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);

		$writer->updateObject(
			register: 'portaliq',
			schema: 'exampleDocument',
			scopeField: 'subjectRef',
			subjectRef: 's1',
			organisation: '',
			id: 'd-1',
			data: ['organisation' => 'org-x', 'subjectRef' => 'other', 'note' => 'n']
		);

		$this->assertSame(
			expected: ['id' => 'd-1', 'subjectRef' => 's1', 'title' => 'Old', 'status' => 'open', 'note' => 'n'],
			actual: $objectService->saved
		);

	}//end testUpdateSavesTheExactMergedRowAndNeverAddsAnOrganisation()

	/**
	 * A stored organisation is put back after the patch, so it moves to the end
	 * of the saved row and keeps its stored value.
	 *
	 * @return void
	 */
	public function testUpdateKeepsTheStoredOrganisationAtTheEndOfTheRow(): void {
		$objectService = $this->updatableObjectService(
			rowsPerSchema: [
				'exampleDocument' => [
					['id' => 'd-1', 'organisation' => 'org-1', 'subjectRef' => 's1', 'title' => 'Old'],
				],
			]
		);
		$writer = new PortalObjectWriter(
			container: $this->container(objectService: $objectService),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);

		$writer->updateObject(
			register: 'portaliq',
			schema: 'exampleDocument',
			scopeField: 'subjectRef',
			subjectRef: 's1',
			organisation: 'org-1',
			id: 'd-1',
			data: ['organisation' => 'org-2', 'title' => 'New']
		);

		$this->assertSame(
			expected: ['id' => 'd-1', 'subjectRef' => 's1', 'title' => 'New', 'organisation' => 'org-1'],
			actual: $objectService->saved
		);

	}//end testUpdateKeepsTheStoredOrganisationAtTheEndOfTheRow()

	/**
	 * A container resolving OpenRegister's ObjectService to the given stub.
	 */
	private function container(object $objectService): ContainerInterface {
		$mock = $this->createMock(ContainerInterface::class);
		$mock->method('get')->willReturnCallback(
			function (string $id) use ($objectService) {
				if ($id === self::OS) {
					return $objectService;
				}

				throw new RuntimeException('no service: ' . $id);
			}
		);
		return $mock;
	}//end container()

	/**
	 * An ObjectService stand-in for the update path: findAll serves canned
	 * rows per schema (the ownership re-read), saveObject records the write and
	 * whether it was called at all (the IDOR pin).
	 */
	private function updatableObjectService(array $rowsPerSchema, bool $throwOnSave = false): object {
		return new class($rowsPerSchema, $throwOnSave) {
			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			public mixed $savedUuid = null;

			public bool $saveCalled = false;

			public bool $rbac = true;

			private string $schema = '';

			public function __construct(
				private array $rows,
				private bool $throwOnSave,
			) {
			}//end __construct()

			public function setRegister(string $register): self {
				return $this;
			}//end setRegister()

			public function setSchema(string $schema): self {
				$this->schema = $schema;
				return $this;
			}//end setSchema()

			/**
			 * @param array<string,mixed> $config
			 *
			 * @return array<int,array<string,mixed>>
			 */
			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				return ($this->rows[$this->schema] ?? []);
			}//end findAll()

			/**
			 * Fetch a single canned row by id/uuid (OR's by-identifier read).
			 *
			 * @return array<string,mixed>|null
			 */
			public function find(string $id, ?ObjectFindOptions $options = null, bool $_rbac = true, bool $_multitenancy = true): ?array {
				$register = $options?->register ?? '';
				$schema = $options?->schema ?? '';
				foreach (($this->rows[$schema] ?? []) as $row) {
					if (in_array($id, [($row['id'] ?? null), ($row['uuid'] ?? null)], true) === true) {
						return $row;
					}
				}

				return null;
			}//end find()

			/**
			 * @param array<string,mixed> $object
			 *
			 * @return array<string,mixed>
			 */
			public function saveObject(
				array $object,
				ObjectSaveOptions $options = new ObjectSaveOptions(),
				bool $_rbac = true,
				bool $_multitenancy = true
			): array {
				$extend = $options->extend;
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				if ($this->throwOnSave === true) {
					throw new RuntimeException('OR write failed');
				}

				$this->saveCalled = true;
				$this->saved = $object;
				$this->savedUuid = $uuid;
				$this->rbac = $_rbac;
				return $object;
			}//end saveObject()
		};

	}//end updatableObjectService()
}//end class
