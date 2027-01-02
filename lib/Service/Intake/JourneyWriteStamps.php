<?php

/**
 * Portaliq Journey Write Stamps
 *
 * The server-side stamps of a resident's journey run: the binding that
 * publishes the journey, and the values every write the run commits to that
 * binding's destination carries from the portal session, never from the
 * answers (decision 7 Dec 2026, option a).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Intake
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
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindOptions;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindTarget;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\ObjectRowNormaliser;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Which journeys a resident may run, and what their committed writes carry.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */
class JourneyWriteStamps {
	use ObjectRowNormaliser;

	/**
	 * OpenRegister's object service in the container.
	 *
	 * @var string
	 */
	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface                 $container The container OpenRegister's ObjectService comes from.
	 * @param LoggerInterface                    $logger    The logger.
	 * @param PortalFormBindingResolverInterface $bindings  The published form bindings.
	 * @param PortalAccountLookup|null           $accounts  The resident's account, for `fromAccount`.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
		private readonly PortalFormBindingResolverInterface $bindings,
		private readonly ?PortalAccountLookup $accounts = null,
	) {
	}//end __construct()

	/**
	 * The published binding whose `journeyRef` is this journey, or null: a
	 * journey no published binding names is not run through the portal.
	 *
	 * @param string $journeyId The journey object's uuid.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	public function bindingFor(string $journeyId): ?array {
		$journeyId = trim($journeyId);
		if ($journeyId === '') {
			return null;
		}

		try {
			$bindings = $this->bindings->allPublishedBindings();
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: published bindings could not be read for a journey', ['reason' => $e->getMessage()]);
			return null;
		}

		foreach ($bindings as $binding) {
			if (is_array($binding) === true && trim((string)($binding['journeyRef'] ?? '')) === $journeyId) {
				return $binding;
			}
		}

		return null;
	}//end bindingFor()

	/**
	 * The values a write to the binding's destination carries: the subject
	 * in its `subjectField`, and the account values its `fromAccount` names.
	 *
	 * @param array<string, mixed> $binding    The binding.
	 * @param string               $subjectRef The session's subject.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	public function valuesFor(array $binding, string $subjectRef): array {
		$destination = ($binding['destination'] ?? []);
		if (is_array($destination) === false) {
			return [];
		}

		$values      = [];
		$fromAccount = ($destination['fromAccount'] ?? null);
		if ($this->accounts !== null && is_array($fromAccount) === true && $fromAccount !== []) {
			$account = $this->accounts->bySubjectRef(subjectRef: $subjectRef);
			if ($account !== null) {
				$values = (new AccountStampedValues())->values(fromAccount: $fromAccount, account: $account);
			}
		}

		$subjectField = trim((string)($destination['subjectField'] ?? ''));
		if ($subjectField !== '') {
			$values[$subjectField] = $subjectRef;
		}

		return $values;
	}//end valuesFor()

	/**
	 * Stamp every object a step committed to the binding's destination.
	 *
	 * Only the objects OpenRegister's own answer names are touched; a write
	 * to any other register or schema keeps what the journey wrote.
	 *
	 * @param array<string, mixed>       $binding    The binding.
	 * @param string                     $subjectRef The session's subject.
	 * @param array<string, mixed>|null  $committed  The step's `committed` answer.
	 *
	 * @return int How many objects were stamped.
	 *
	 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
	 */
	public function stamp(array $binding, string $subjectRef, ?array $committed): int {
		$register = trim((string)($binding['destination']['register'] ?? ''));
		$schema   = trim((string)($binding['destination']['schema'] ?? ''));
		$ids      = $this->destinationIds(objects: (array)($committed['objects'] ?? []), register: $register, schema: $schema);
		$values   = $this->valuesFor(binding: $binding, subjectRef: $subjectRef);
		if ($ids === [] || $values === []) {
			return 0;
		}

		$stamped = 0;
		foreach ($ids as $id) {
			if ($this->stampOne(register: $register, schema: $schema, id: $id, values: $values) === true) {
				$stamped++;
			}
		}

		return $stamped;
	}//end stamp()

	/**
	 * The ids of the committed objects that landed in this register and schema.
	 *
	 * @param array<mixed> $objects  The committed objects `{as, id, register, schema}`.
	 * @param string       $register The destination's register slug.
	 * @param string       $schema   The destination's schema slug.
	 *
	 * @return list<string>
	 */
	private function destinationIds(array $objects, string $register, string $schema): array {
		$ids = [];
		if ($register === '' || $schema === '') {
			return $ids;
		}

		foreach ($objects as $object) {
			if (is_array($object) === false || (string)($object['register'] ?? '') !== $register || (string)($object['schema'] ?? '') !== $schema) {
				continue;
			}

			$id = trim((string)($object['id'] ?? ''));
			if ($id !== '') {
				$ids[] = $id;
			}
		}

		return $ids;
	}//end destinationIds()

	/**
	 * Read one object and save it with the stamps over its values.
	 *
	 * @param string               $register The register slug.
	 * @param string               $schema   The schema slug.
	 * @param string               $id       The object's uuid.
	 * @param array<string, mixed> $values   The stamps.
	 *
	 * @return bool
	 */
	private function stampOne(string $register, string $schema, string $id, array $values): bool {
		try {
			$objectService = $this->container->get(self::OBJECT_SERVICE);
			$row = $this->current(objectService: $objectService, target: [$register, $schema, $id]);
			if ($row === null) {
				return false;
			}

			$this->write(objectService: $objectService, target: [$register, $schema, $id], row: array_merge($row, $values));
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: a journey write could not be stamped', ['schema' => $schema, 'reason' => $e->getMessage()]);
			return false;
		}

		return true;
	}//end stampOne()

	/**
	 * The object as it is stored, without its `@self` block, or null when it
	 * is not there.
	 *
	 * @param object                                 $objectService OpenRegister's object service.
	 * @param array{0: string, 1: string, 2: string} $target        The register slug, schema slug and uuid.
	 *
	 * @return array<string, mixed>|null
	 */
	private function current(object $objectService, array $target): ?array {
		[$register, $schema, $id] = $target;
		$row = $this->normalise(
			row: $objectService->find(
				id: $id,
				options: new ObjectFindOptions(register: $register, schema: $schema),
				_rbac: false,
				_multitenancy: false
			)
		);
		if ($row === null) {
			return null;
		}

		unset($row['@self']);
		return $row;
	}//end current()

	/**
	 * Save the object under its own uuid.
	 *
	 * @param object                                 $objectService OpenRegister's object service.
	 * @param array{0: string, 1: string, 2: string} $target        The register slug, schema slug and uuid.
	 * @param array<string, mixed>                   $row           The values to save.
	 *
	 * @return void
	 */
	private function write(object $objectService, array $target, array $row): void {
		[$register, $schema, $id] = $target;
		$objectService->saveObject(
			object: $row,
			options: new ObjectSaveOptions(target: new ObjectFindTarget(register: $register, schema: $schema), uuid: $id),
			_rbac: false,
			_multitenancy: false
		);
	}//end write()
}//end class
