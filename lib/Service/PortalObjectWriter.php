<?php

/**
 * Portaliq Portal Object Writer
 *
 * Creates objects in a contribution collection through OpenRegister on behalf of
 * an authenticated subject (the write side of ADR-046 actions). The subject
 * reference and tenant are injected server-side from the validated session —
 * never taken from the client payload — so a subject can only ever create
 * records owned by itself. Like the reader, it bypasses OR's NC-user RBAC /
 * multitenancy (portal subjects are not NC users) because Portaliq is the
 * trusted intermediary that scopes the write.
 *
 * Verified against OpenRegister 0.2.17: `ObjectService::saveObject($data, extend,
 * $register, $schema, uuid, _rbac, _multitenancy, ...)` takes register/schema as
 * dedicated arguments and returns the saved ObjectEntity.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T06
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectDeletion;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindOptions;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindTarget;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Kernel\Contracts\PortalObjectWriterInterface;
use OCA\Portaliq\Service\Tenancy\ActsForTheOrganisation;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Subject-scoped writer over OpenRegister for portal actions.
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T06
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) -- create, update and
 * delete share ONE ownership re-read (fetchOwnedObject) and one tenant rule;
 * moving a write path to another class would copy that boundary
 * (inbox-delete-own-messages added the delete).
 */
class PortalObjectWriter implements PortalObjectWriterInterface {

	use RunsInsideWriteContext;

	/**
	 * What OpenRegister throws when the owning app's hook stops a write.
	 */
	private const OWNER_REFUSAL = 'OCA\\OpenRegister\\Exception\\HookStoppedException';
	use ActsForTheOrganisation;
	use ObjectRowNormaliser;
	use ObjectServiceLookup;
	use PortalRowIdentity;
	use PortalScopeMatch;
	use TextPropertiesAsText;

	/**
	 * Why the last create or update was refused, as the store said it; ''
	 * when it was not (site-action-forms). Read by WriteRefusal, never sent.
	 *
	 * @var string
	 */
	private string $lastFailure = '';

	/**
	 * Whether the last create or update failed because the app that owns the
	 * record refused it (OpenRegister's creating or updating hook stopped
	 * the write), as opposed to a value the store refused or a store failure.
	 *
	 * @var boolean
	 */
	private bool $lastRefusedByOwner = false;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For resolving OpenRegister services.
	 * @param LoggerInterface $logger The logger.
	 * @param PortalSchemaReader|null $schemaReader Reads the target schema so a
	 *                                              create on an `array` scope
	 *                                              field stamps a one-element
	 *                                              list. Absent (the three
	 *                                              controllers that build the
	 *                                              writer by hand) means the
	 *                                              single-value stamp.
	 * @param PortalWriteContext|null $writeContext Marks this writer's saves as
	 *                                              portaliq's own, so the change
	 *                                              listener does not report them.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
		private readonly ?PortalSchemaReader $schemaReader = null,
		private readonly ?PortalWriteContext $writeContext = null,
	) {
	}//end __construct()

	/**
	 * Create an object owned by the subject.
	 *
	 * @param string $register The register slug/id.
	 * @param string $schema The schema slug.
	 * @param string $scopeField The field stamped with the subject ref.
	 * @param string $subjectRef The server-derived subject reference.
	 * @param string $organisation The tenant to stamp (may be empty).
	 * @param array<string, mixed> $data The client-supplied fields (already whitelisted).
	 *
	 * @return array<string, mixed>|null The created object, or null on failure.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T06
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-write-must-keep-a-verified-list-and-stamp-a-list-for-an-array-scope-field
	 */
	public function createObject(
		string $register,
		string $schema,
		string $scopeField,
		string $subjectRef,
		string $organisation,
		array $data,
	): ?array {
		$this->forgetOutcome();
		$objectService = $this->actingObjectService(organisation: $organisation);
		if ($objectService === null) {
			return null;
		}

		$data = $this->stamp(schema: $schema, scopeField: $scopeField, subjectRef: $subjectRef, organisation: $organisation, data: $data);

		return $this->saveCreated(objectService: $objectService, register: $register, schema: $schema, data: $data);
	}//end createObject()

	/**
	 * Save a new, already stamped row and return it normalised. A refusal by
	 * the store is logged and recorded as the last failure, and answers null.
	 *
	 * @param object               $objectService OpenRegister's ObjectService, acting for the tenant.
	 * @param string               $register      The register slug/id.
	 * @param string               $schema        The schema slug.
	 * @param array<string, mixed> $data          The stamped row.
	 *
	 * @return array<string, mixed>|null The created object, or null on failure.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T06
	 */
	private function saveCreated(object $objectService, string $register, string $schema, array $data): ?array {
		try {
			$saved = $this->insideWriteContext(write: static fn () => $objectService->saveObject(
				object: $data,
				options: new ObjectSaveOptions(target: new ObjectFindTarget(register: $register, schema: $schema)),
				_rbac: false,
				_multitenancy: false
			));
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: OR write failed', ['schema' => $schema, 'reason' => $e->getMessage()]);
			$this->recordFailure(failure: $e);
			return null;
		}

		return $this->normalise(row: $saved);
	}//end saveCreated()

	/**
	 * Create an object with NO ownership stamp — the anonymous sibling of
	 * `createObject()` (portal-page-provisioning). There is no subject: no
	 * `scopeField`/`subjectRef` and no `organisation` is written, whatever
	 * the caller passes in `$data` (already whitelisted by the controller).
	 * The write still goes through OpenRegister's normal `saveObject()`
	 * (`_rbac`/`_multitenancy` off, same trusted-intermediary convention as
	 * every other portal write), so `ObjectCreatedEvent` still fires and any
	 * `x-openregister-flows` declared on the target schema still run —
	 * unchanged, automatic, no code here touches that path.
	 *
	 * The row is stamped with the SYSTEM identity as owner even when the
	 * browser holds a Nextcloud session (`SaveActor::$unowned`, REQ-PTB-012):
	 * a form that says it is not tied to an account must not be owned by
	 * whoever happens to be signed in to Nextcloud in the same browser.
	 *
	 * @param string $register The register slug/id.
	 * @param string $schema The schema slug.
	 * @param array<string, mixed> $data The client-supplied fields (already whitelisted + defaults applied).
	 * @param callable|null $onRefusal Called with OpenRegister's reason when the write fails, so a caller
	 *                                 such as the example-site install can say why instead of only that.
	 *
	 * @return array<string, mixed>|null The created object, or null on failure.
	 *
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-anonymous-submission-must-be-available-without-an-identity-provider
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-a-contributed-action-must-post-where-its-type-is-honoured-req-ptb-012
	 */
	public function createAnonymousObject(string $register, string $schema, array $data, ?callable $onRefusal=null): ?array {
		$objectService = $this->objectService();
		if ($objectService === null) {
			if ($onRefusal !== null) {
				$onRefusal('OpenRegister is not available');
			}

			return null;
		}

		$options = (new UnownedSaveOptions())->forTarget(register: $register, schema: $schema);
		try {
			$saved = $this->insideWriteContext(write: static fn () => $objectService->saveObject(
				object: $data,
				options: $options,
				_rbac: false,
				_multitenancy: false
			));
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: OR anonymous write failed', ['schema' => $schema, 'reason' => $e->getMessage()]);
			if ($onRefusal !== null) {
				$onRefusal($e->getMessage());
			}

			return null;
		}

		return $this->normalise(row: $saved);
	}//end createAnonymousObject()

	/**
	 * Count objects in a register/schema matching a set of property filters
	 * (portal-session-hardening-v2 — the count-only metrics exposure). Uses
	 * OpenRegister's native `count()` rather than fetching rows, so the audit
	 * trail's contents never travel through this path — only a number does.
	 * Fails closed to 0 when OpenRegister is unavailable or errors; a metrics
	 * endpoint must never 500 because the audit register is unreachable.
	 *
	 * @param string $register The register slug/id.
	 * @param string $schema The schema slug.
	 * @param array<string, mixed> $filters Property filters (e.g. `['verb' => 'login']`).
	 *
	 * @return int The matching count, or 0 on failure.
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T10
	 */
	public function countObjects(string $register, string $schema, array $filters = []): int {
		$objectService = $this->objectService();
		if ($objectService === null) {
			return 0;
		}

		try {
			$objectService->setRegister(register: $register);
			$objectService->setSchema(schema: $schema);
			return $objectService->count(config: ['filters' => $filters]);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: OR count failed', ['schema' => $schema, 'reason' => $e->getMessage()]);
			return 0;
		}
	}//end countObjects()

	/**
	 * Update an object owned by the subject (portal-scoped-crud, ADR-062
	 * Phase 1 — closes the write-IDOR concern, Conduction/portaliq#16).
	 *
	 * SECURITY INVARIANT: ownership is re-verified against OpenRegister BEFORE
	 * any write; the client-supplied id is NEVER trusted; the scope field is
	 * re-stamped on the merged data. The flow is: (1) re-read the existing
	 * object by id and confirm `row[scopeField] === subjectRef` plus the tenant
	 * check — the SAME per-row boundary the reader enforces — returning null
	 * (→ 404, no write) if it is not the subject's; (2) merge the already-
	 * whitelisted `$data` onto the existing object; (3) keep the stored
	 * organisation as it is: the tenant is stamped on create only, so an
	 * update never overwrites it and never adds one; (4) re-stamp the scope
	 * field so a patch can never move a row out of the subject's scope even
	 * if the scope field somehow reached the whitelist; (5) save with the id
	 * preserved via `uuid` so OR updates, not creates.
	 * Fails closed to null on OR errors and on any ownership failure.
	 *
	 * @param string $register The register slug/id.
	 * @param string $schema The schema slug.
	 * @param string $scopeField The field that must own the row.
	 * @param string $subjectRef The server-derived subject reference.
	 * @param string $organisation The subject's tenant, used only in the
	 *                             ownership check (may be empty). It is never
	 *                             written on update.
	 * @param string $id The client-supplied object id (never trusted).
	 * @param array<string, mixed>|\Closure $data The client-supplied fields (already whitelisted), or a closure that returns them from the verified row.
	 *
	 * @return array<string, mixed>|null The updated object, or null on ownership/OR failure.
	 *
	 * @spec openspec/changes/archive/2026-09-07-portal-scoped-crud/tasks.md#T2
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-write-must-keep-a-verified-list-and-stamp-a-list-for-an-array-scope-field
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-update-must-send-a-stored-text-property-back-as-text
	 */
	public function updateObject(
		string $register,
		string $schema,
		string $scopeField,
		string $subjectRef,
		string $organisation,
		string $id,
		array|\Closure $data,
	): ?array {
		$this->forgetOutcome();
		$objectService = $this->updateService(id: $id, organisation: $organisation);
		if ($objectService === null) {
			return null;
		}

		// VERIFY OWNERSHIP FIRST — re-read the row by id and confirm it is
		// the subject's. No write happens unless this returns the owned row.
		$scope    = compact('register', 'schema', 'scopeField', 'subjectRef', 'organisation', 'id');
		$existing = $this->verifiedRow(objectService: $objectService, scope: $scope);
		if ($existing === null) {
			return null;
		}

		return $this->saveUpdate(objectService: $objectService, scope: $scope, existing: $existing, data: $data);
	}//end updateObject()

	/**
	 * Merge the client's fields into a row already verified as the subject's
	 * own, save it and return it normalised, or null when the store refuses.
	 *
	 * A callable decides the fields from the verified row, so a write that
	 * depends on the stored value (the first read moment) cannot race a
	 * second read.
	 *
	 * @param object                        $objectService OpenRegister's ObjectService.
	 * @param array<string, string>         $scope         register, schema, scopeField, subjectRef, organisation and id.
	 * @param array<string, mixed>          $existing      The verified, owned row.
	 * @param array<string, mixed>|\Closure $data          The client's fields, or a closure returning them.
	 *
	 * @return array<string, mixed>|null The updated object, or null on failure.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-update-must-send-a-stored-text-property-back-as-text
	 */
	private function saveUpdate(object $objectService, array $scope, array $existing, array|\Closure $data): ?array {
		$data   = $this->fieldsOf(data: $data, existing: $existing);
		$merged = $this->mergedUpdate(existing: $existing, data: $data, scopeField: $scope['scopeField'], subjectRef: $scope['subjectRef']);
		$saved  = $this->saveMerged(
			objectService: $objectService,
			write: [
				'register' => $scope['register'],
				'schema'   => $scope['schema'],
				'id'       => $scope['id'],
				'row'      => $this->rowAsWritten(schema: $scope['schema'], merge: ['row' => $merged, 'written' => $data]),
			]
		);
		if ($saved === null) {
			return null;
		}

		return $this->normalise(row: $saved);
	}//end saveUpdate()

	/**
	 * A merged row as the store takes it back: a text property the store read
	 * back as a structure goes back as text, or the store refuses the whole
	 * row (case-write-keeps-text-properties-as-text).
	 *
	 * @param string               $schema The schema the row is saved under.
	 * @param array<string, mixed> $merge  The merged `row` and the `written` fields the client wrote.
	 *
	 * @return array<string, mixed> The row to save.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-update-must-send-a-stored-text-property-back-as-text
	 */
	private function rowAsWritten(string $schema, array $merge): array {
		return $this->textPropertiesAsText(
			schema: $this->schemaReader?->readSchema(slug: $schema),
			row: $merge['row'],
			written: $merge['written']
		);
	}//end rowAsWritten()

	/**
	 * Save a merged row under the id it came from, so OR updates that row.
	 *
	 * @param object               $objectService The service the write goes through.
	 * @param array<string, mixed> $write         The register, schema and id the row is saved under (id kept so OR updates it), and the `row`.
	 *
	 * @return mixed The saved row, or null when the store refused it.
	 *
	 * @spec openspec/changes/archive/2026-09-07-portal-scoped-crud/tasks.md#T2
	 */
	private function saveMerged(object $objectService, array $write): mixed {
		try {
			return $this->insideWriteContext(write: static fn () => $objectService->saveObject(
				object: $write['row'],
				options: self::saveOptions(write: $write),
				_rbac: false,
				_multitenancy: false
			));
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: OR update failed', ['schema' => $write['schema'], 'reason' => $e->getMessage()]);
			$this->recordFailure(failure: $e);
			return null;
		}
	}//end saveMerged()

	/**
	 * The options that save a row over the one with its id.
	 *
	 * @param array<string, mixed> $write The register, schema and id the row is saved under.
	 *
	 * @return ObjectSaveOptions The options.
	 */
	private static function saveOptions(array $write): ObjectSaveOptions {
		return new ObjectSaveOptions(
			target: new ObjectFindTarget(register: $write['register'], schema: $write['schema']),
			uuid: $write['id']
		);
	}//end saveOptions()

	/**
	 * The ObjectService an update writes through, acting for the tenant, or
	 * null when there is no id to update or no service.
	 *
	 * @param string $id           The client-supplied object id.
	 * @param string $organisation The subject's tenant (may be empty).
	 *
	 * @return object|null
	 *
	 * @spec openspec/changes/archive/2026-09-07-portal-scoped-crud/tasks.md#T2
	 */
	private function updateService(string $id, string $organisation): object|null {
		if ($id === '') {
			return null;
		}

		return $this->actingObjectService(organisation: $organisation);
	}//end updateService()

	/**
	 * The object an update saves: the client fields merged onto the row just
	 * verified as the subject's own, with the stored organisation kept and
	 * the scope field re-stamped.
	 *
	 * @param array<string, mixed> $existing The verified, owned row.
	 * @param array<string, mixed> $data The whitelisted fields (a closure was already asked for them with the verified row).
	 * @param string $scopeField The row field carrying the subject reference (may be empty).
	 * @param string $subjectRef The server-derived subject reference.
	 *
	 * @return array<string, mixed> The object to save.
	 *
	 * @spec openspec/changes/archive/2026-09-07-portal-scoped-crud/tasks.md#T2
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-write-must-keep-a-verified-list-and-stamp-a-list-for-an-array-scope-field
	 */
	private function mergedUpdate(array $existing, array $data, string $scopeField, string $subjectRef): array {
		// (2) Merge the whitelisted fields onto the existing object; drop the
		// OR-managed `@self` envelope (id/schema/register travel as explicit
		// save arguments, not as object data).
		$merged = array_merge($existing, $data);
		unset($merged['@self']);

		// (3) The stored organisation stays exactly as it is. The tenant was
		// decided when the object was created; `$organisation` only takes part
		// in the ownership check. An update never overwrites it and never
		// adds one, whatever the subject's portal is or the payload says.
		unset($merged['organisation']);
		if (array_key_exists('organisation', $existing) === true) {
			$merged['organisation'] = $existing['organisation'];
		}

		// (4) RE-STAMP the scope field AFTER the merge, so a client value can
		// never win: a patch can never move the row out of scope. A verified
		// membership list is re-stamped with the stored list itself: it
		// already contains the subject, and portaliq never edits who else is
		// on it.
		if ($scopeField !== '') {
			$merged[$scopeField] = $subjectRef;
			if ($this->isScopeList(stored: ($existing[$scopeField] ?? null)) === true) {
				$merged[$scopeField] = $existing[$scopeField];
			}
		}

		return $merged;
	}//end mergedUpdate()

	/**
	 * The fields to write: the array as given, or what the closure decides from the verified row.
	 *
	 * @param array<string, mixed>|\Closure $data     The fields, or a closure that returns them.
	 * @param array<string, mixed>          $existing The row just verified as the subject's own.
	 *
	 * @return array<string, mixed> The fields to merge.
	 */
	private function fieldsOf(array|\Closure $data, array $existing): array {
		if ($data instanceof \Closure) {
			return (array)$data($existing);
		}

		return $data;
	}//end fieldsOf()

	/**
	 * Clear what the last write reported, so a read of it never describes an earlier call.
	 *
	 * @return void
	 */
	private function forgetOutcome(): void {
		$this->lastFailure        = '';
		$this->lastRefusedByOwner = false;
	}//end forgetOutcome()

	/**
	 * Why the last create or update was refused, as the store said it, or ''
	 * (site-action-forms). The text stays on the server: WriteRefusal reads
	 * only a field name and a kind from it.
	 *
	 * @return string The refusal, or ''.
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-refused-answer-must-say-in-plain-words-which-field-to-change
	 */
	public function lastFailure(): string {
		return $this->lastFailure;
	}//end lastFailure()

	/**
	 * Whether the last create or update failed because the app that owns the
	 * record refused it before it was stored (OpenRegister's
	 * `HookStoppedException`, e.g. decidiq refusing a reaction on a closed
	 * consultation).
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-refusal-by-the-records-own-app-must-read-as-no-longer-possible-req-orr-001
	 */
	public function lastRefusedByOwner(): bool {
		return $this->lastRefusedByOwner;
	}//end lastRefusedByOwner()

	/**
	 * Keep why a write failed: the store's text for WriteRefusal, and whether
	 * the owning app refused it. The class is named by string so portaliq
	 * loads without OpenRegister.
	 *
	 * @param Throwable $failure What the write threw.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-refusal-by-the-records-own-app-must-read-as-no-longer-possible-req-orr-001
	 */
	private function recordFailure(Throwable $failure): void {
		$this->lastFailure        = $failure->getMessage();
		$this->lastRefusedByOwner = is_a($failure, self::OWNER_REFUSAL);
	}//end recordFailure()

	/**
	 * Delete ONE row, only when it is the subject's alone: the same ownership
	 * re-read as updateObject() (scope field and tenant), and a row whose
	 * scope field is a list naming anyone else is refused too, so a delete
	 * can never take a row away from another subject. Without a scope field
	 * nothing is deleted. Every refusal and an unknown id answer the same
	 * false, so the caller can give one 404 with no existence oracle.
	 *
	 * @param string $register The register slug/id.
	 * @param string $schema The schema slug.
	 * @param string $scopeField The field that must own the row.
	 * @param string $subjectRef The server-derived subject reference.
	 * @param string $organisation The subject's tenant (may be empty).
	 * @param string $id The client-supplied id (never trusted).
	 *
	 * @return bool True when the row was the subject's and is deleted.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
	 */
	public function deleteObject(
		string $register,
		string $schema,
		string $scopeField,
		string $subjectRef,
		string $organisation,
		string $id,
	): bool {
		$objectService = $this->actingObjectService(organisation: $organisation);
		if ($this->cannotDelete(id: $id, scopeField: $scopeField, subjectRef: $subjectRef, objectService: $objectService) === true) {
			return false;
		}

		$existing = $this->verifiedRow(
			objectService: $objectService,
			scope: compact('register', 'schema', 'scopeField', 'subjectRef', 'organisation', 'id')
		);
		if ($this->isMissingOrShared(existing: $existing, scopeField: $scopeField, subjectRef: $subjectRef) === true) {
			return false;
		}

		$uuid = $this->rowUuid(row: $existing, fallback: $id);
		return $this->deleteRow(objectService: $objectService, uuid: $uuid, register: $register, schema: $schema);
	}//end deleteObject()

	/**
	 * The identifier a row is stored under: its `@self` uuid or id, else its
	 * own uuid or id, else the id the client sent.
	 *
	 * @param array<string, mixed> $row      The row.
	 * @param string               $fallback The id to use when the row names none.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
	 */
	private function rowUuid(array $row, string $fallback): string {
		return (string)($row['@self']['uuid'] ?? $row['@self']['id'] ?? $row['uuid'] ?? $row['id'] ?? $fallback);
	}//end rowUuid()

	/**
	 * The ownership re-read of fetchOwnedObject(), taking the target and the
	 * subject as one scope so the update and the delete share one call.
	 *
	 * @param object                $objectService OpenRegister's ObjectService.
	 * @param array<string, string> $scope         register, schema, scopeField, subjectRef, organisation and id.
	 *
	 * @return array<string, mixed>|null The owned row, or null.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-direct-scope-field-must-match-a-single-value-or-strict-list-membership
	 */
	private function verifiedRow(object $objectService, array $scope): ?array {
		return $this->fetchOwnedObject(
			objectService: $objectService,
			register: $scope['register'],
			schema: $scope['schema'],
			scopeField: $scope['scopeField'],
			subjectRef: $scope['subjectRef'],
			organisation: $scope['organisation'],
			id: $scope['id']
		);
	}//end verifiedRow()

	/**
	 * Whether a delete is refused before anything is read: no id, no scope
	 * field, no subject reference, or no ObjectService.
	 *
	 * @param string      $id            The client-supplied id.
	 * @param string      $scopeField    The field that must own the row.
	 * @param string      $subjectRef    The server-derived subject reference.
	 * @param object|null $objectService OpenRegister's ObjectService, or null.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
	 */
	private function cannotDelete(string $id, string $scopeField, string $subjectRef, object|null $objectService): bool {
		return $id === '' || $scopeField === '' || $subjectRef === '' || $objectService === null;
	}//end cannotDelete()

	/**
	 * Whether the owned row is absent, or its scope field is a list naming
	 * anyone besides the subject.
	 *
	 * @param array<string, mixed>|null $existing   The owned row, or null.
	 * @param string                    $scopeField The field that must own the row.
	 * @param string                    $subjectRef The server-derived subject reference.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
	 */
	private function isMissingOrShared(array|null $existing, string $scopeField, string $subjectRef): bool {
		$stored = ($existing[$scopeField] ?? null);
		return $existing === null || (is_array($stored) === true && array_values(array_unique($stored)) !== [$subjectRef]);
	}//end isMissingOrShared()

	/**
	 * Delete a verified row; an OpenRegister failure is logged and answers false.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param string $uuid          The row's stored identifier.
	 * @param string $register      The register slug/id.
	 * @param string $schema        The schema slug.
	 *
	 * @return bool True when the row is deleted.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
	 */
	private function deleteRow(object $objectService, string $uuid, string $register, string $schema): bool {
		try {
			$deleted = $this->insideWriteContext(
				write: static fn () => $objectService->deleteObject(
					new ObjectDeletion(uuid: $uuid, target: new ObjectFindTarget(register: $register, schema: $schema)),
					_rbac: false,
					_multitenancy: false
				)
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: OR delete failed', ['schema' => $schema, 'reason' => $e->getMessage()]);
			return false;
		}

		return $deleted !== false;
	}//end deleteRow()

	/**
	 * Re-read a row by id and return it ONLY when it is the subject's: the row
	 * must carry the exact subject ref at `scopeField` (or a list that
	 * contains it) and pass the tenant check — the SAME per-row ownership
	 * boundary the reader's verifyScope enforces. The client-supplied id is
	 * matched in-memory against the row's identifier candidates (best-effort
	 * query-side filter). Any mismatch —
	 * foreign owner, wrong tenant, or non-existent id — returns null, so the
	 * caller writes nothing and the controller cannot leak an existence oracle.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param string $register The register slug/id.
	 * @param string $schema The schema slug.
	 * @param string $scopeField The field that must own the row.
	 * @param string $subjectRef The subject's reference.
	 * @param string $organisation The subject's tenant (may be empty).
	 * @param string $id The client-supplied id/uuid.
	 *
	 * @return array<string, mixed>|null The owned row, or null.
	 *
	 * @spec openspec/changes/archive/2026-09-07-portal-scoped-crud/tasks.md#T2
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-direct-scope-field-must-match-a-single-value-or-strict-list-membership
	 */
	private function fetchOwnedObject(
		object $objectService,
		string $register,
		string $schema,
		string $scopeField,
		string $subjectRef,
		string $organisation,
		string $id,
	): ?array {
		$row = $this->candidateRow(objectService: $objectService, register: $register, schema: $schema, id: $id);
		if ($row === null || $this->ownedBy(row: $row, scopeField: $scopeField, subjectRef: $subjectRef, organisation: $organisation) === false) {
			return null;
		}

		return $row;
	}//end fetchOwnedObject()

	/**
	 * The row an id selects, normalised, or null when it cannot be read, does
	 * not exist, or does not carry the requested id.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param string $register      The register slug/id.
	 * @param string $schema        The schema slug.
	 * @param string $id            The client-supplied id/uuid.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-09-07-portal-scoped-crud/tasks.md#T2
	 */
	private function candidateRow(object $objectService, string $register, string $schema, string $id): array|null {
		$entity = $this->entityById(objectService: $objectService, register: $register, schema: $schema, id: $id);
		if ($entity === null) {
			return null;
		}

		$row = $this->normalise(row: $entity);
		if ($row === null) {
			return null;
		}

		// Confirm the resolved row carries the requested id (defence).
		if (in_array($id, $this->rowIds(row: $row), true) === false) {
			return null;
		}

		return $row;
	}//end candidateRow()

	/**
	 * The entity stored under an id, or null when the read fails.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param string $register      The register slug/id.
	 * @param string $schema        The schema slug.
	 * @param string $id            The client-supplied id/uuid.
	 *
	 * @return mixed
	 *
	 * @spec openspec/changes/archive/2026-09-07-portal-scoped-crud/tasks.md#T2
	 */
	private function entityById(object $objectService, string $register, string $schema, string $id): mixed {
		// OR only honours DATA-property filters, so findAll(filters:['id'=>…])
		// does NOT select by identifier — fetch by id directly with find().
		try {
			return $objectService->find(
				id: $id,
				options: new ObjectFindOptions(register: $register, schema: $schema),
				_rbac: false,
				_multitenancy: false
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: OR ownership read failed', ['schema' => $schema, 'reason' => $e->getMessage()]);
			return null;
		}
	}//end entityById()

	/**
	 * THE ownership boundary — identical to the reader's verifyScope. The
	 * client id only SELECTS a candidate; the row's own stored scopeField
	 * value decides whether the subject may touch it: an equal single value
	 * or a list that contains it, the one rule the reader uses too. The
	 * tenant check follows.
	 *
	 * @param array<string, mixed> $row          The candidate row.
	 * @param string               $scopeField   The field that must own the row.
	 * @param string               $subjectRef   The subject's reference.
	 * @param string               $organisation The subject's tenant (may be empty).
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-direct-scope-field-must-match-a-single-value-or-strict-list-membership
	 */
	private function ownedBy(array $row, string $scopeField, string $subjectRef, string $organisation): bool {
		if ($scopeField !== '' && $this->scopeMatches(stored: ($row[$scopeField] ?? null), scopeValue: $subjectRef) === false) {
			return false;
		}

		if ($this->organisationMatches(row: $row, organisation: $organisation) === false) {
			return false;
		}

		return true;
	}//end ownedBy()

	/**
	 * The server-side ownership stamps a create writes over the client's data.
	 *
	 * The stamps ALWAYS win over any client-supplied value. An `array` scope
	 * field gets the subject's ref as a one-element list. Shared by a create
	 * here and by a draft saved through OpenRegister's submit service, so a
	 * draft that is sent later carries the same owner a create would.
	 *
	 * @param string               $schema       The schema slug.
	 * @param string               $scopeField   The scope field, or '' for none.
	 * @param string               $subjectRef   The stamp value.
	 * @param string               $organisation The organisation, or ''.
	 * @param array<string, mixed> $data         The data.
	 *
	 * @return array<string, mixed> The stamped data.
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
	 */
	public function stamp(string $schema, string $scopeField, string $subjectRef, string $organisation, array $data): array {
		if ($scopeField !== '') {
			$data[$scopeField] = $this->createStamp(schema: $schema, scopeField: $scopeField, subjectRef: $subjectRef);
		}

		if ($organisation !== '') {
			$data['organisation'] = $organisation;
		}

		return $data;
	}//end stamp()

	/**
	 * The ownership value a create writes at the scope field: the subject's
	 * ref as a one-element list when the target schema types the field as
	 * `array`, else the single ref. The schema only picks the shape; both
	 * shapes hold the subject's own ref and nothing else. An absent reader or
	 * an unreadable schema keeps the single value, and a wrong shape can only
	 * make OpenRegister refuse the write.
	 *
	 * @param string $schema The target schema slug.
	 * @param string $scopeField The scope field being stamped.
	 * @param string $subjectRef The server-derived subject reference.
	 *
	 * @return string|array<int, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-write-must-keep-a-verified-list-and-stamp-a-list-for-an-array-scope-field
	 */
	private function createStamp(string $schema, string $scopeField, string $subjectRef): string|array {
		$definition = $this->schemaReader?->readSchema(slug: $schema);
		if (($definition['properties'][$scopeField]['type'] ?? null) === 'array') {
			return [$subjectRef];
		}

		return $subjectRef;
	}//end createStamp()

}//end class
