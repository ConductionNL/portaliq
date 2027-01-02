<?php

/**
 * Portaliq Reviewer Object Writer
 *
 * The one write portaliq makes as the logged-in user rather than as itself.
 *
 * Accepting a change proposal must land on the record with the reviewer's own
 * rights, not with portaliq's trusted-intermediary posture: the audit trail
 * has to name the person who accepted it, and a reviewer who may not write the
 * record must not be able to write it by proxy. So this goes through
 * OpenRegister with RBAC and multitenancy ON and fails closed on anything it
 * cannot do.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Proposals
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
 * @spec openspec/specs/change-proposal-queue/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Proposals;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectPatch;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindTarget;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Writes a record as the reviewer, with their rights.
 *
 * @spec openspec/specs/change-proposal-queue/spec.md
 */
class ReviewerObjectWriter {
	/**
	 * OpenRegister's object service, resolved lazily.
	 */
	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container Resolves OpenRegister's service.
	 * @param LoggerInterface $logger Records a refused write.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Write the accepted values onto the record, in one update.
	 *
	 * @param string $register The register the record lives in.
	 * @param string $schema The schema the record lives in.
	 * @param string $id The record.
	 * @param array<string, mixed> $values The properties to write.
	 *
	 * @return bool True when the write landed.
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	public function write(string $register, string $schema, string $id, array $values): bool {
		if ($this->isComplete(register: $register, schema: $schema, id: $id, values: $values) === false) {
			return false;
		}

		return $this->saveAsReviewer(register: $register, schema: $schema, id: $id, values: $values);
	}//end write()

	/**
	 * Whether the record is named and there is something to write.
	 *
	 * @param string               $register The register the record lives in.
	 * @param string               $schema   The schema the record lives in.
	 * @param string               $id       The record.
	 * @param array<string, mixed> $values   The properties to write.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 */
	private function isComplete(string $register, string $schema, string $id, array $values): bool {
		if ($register === '' || $schema === '' || $id === '' || $values === []) {
			return false;
		}

		return true;
	}//end isComplete()

	/**
	 * Save the values as the reviewer.
	 *
	 * @param string               $register The register the record lives in.
	 * @param string               $schema   The schema the record lives in.
	 * @param string               $id       The record.
	 * @param array<string, mixed> $values   The properties to write.
	 *
	 * @return bool True when the write landed.
	 *
	 * @spec openspec/specs/change-proposal-queue/spec.md
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
	 */
	private function saveAsReviewer(string $register, string $schema, string $id, array $values): bool {
		$objectService = $this->objectService();
		if ($objectService === null) {
			return false;
		}

		try {
			if ($this->canPatch(objectService: $objectService) === true) {
				return $this->patchAsReviewer(objectService: $objectService, target: compact('register', 'schema', 'id'), values: $values);
			}

			return $this->replaceAsReviewer(objectService: $objectService, target: compact('register', 'schema', 'id'), values: $values);
		} catch (Throwable $refused) {
			$this->logger->warning('Portaliq: accepting a proposal was refused by OpenRegister: ' . $refused->getMessage());
			return false;
		}
	}//end saveAsReviewer()

	/**
	 * Merge the accepted properties into the stored record, as the reviewer.
	 *
	 * A merge, not a save of only the accepted properties: that replaced the
	 * object and OpenRegister refused it for the required properties it no
	 * longer carried (T07 live, a dossiq case: "caseType, title missing").
	 *
	 * @param object               $objectService The OpenRegister object service.
	 * @param array<string, mixed> $target        The register, schema and id.
	 * @param array<string, mixed> $values        The accepted properties.
	 *
	 * @return bool True when the record was written.
	 *
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
	 */
	private function patchAsReviewer(object $objectService, array $target, array $values): bool {
		$saved = $objectService->patchObject(
			patch: new ObjectPatch(
				objectId: $target['id'],
				data: $values,
				target: new ObjectFindTarget(register: $target['register'], schema: $target['schema'])
			),
			_rbac: true,
			_multitenancy: true
		);

		return $saved !== null;
	}//end patchAsReviewer()

	/**
	 * Save the values under the record's id, as the reviewer: their rights decide, and the audit trail names them.
	 *
	 * @param object               $objectService The OpenRegister object service.
	 * @param array<string, mixed> $target        The register, schema and id.
	 * @param array<string, mixed> $values        The values to save.
	 *
	 * @return bool True when the record was written.
	 *
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
	 */
	private function replaceAsReviewer(object $objectService, array $target, array $values): bool {
		$saved = $objectService->saveObject(
			object: $values,
			options: new ObjectSaveOptions(
				target: new ObjectFindTarget(register: $target['register'], schema: $target['schema']),
				uuid: $target['id']
			),
			_rbac: true,
			_multitenancy: true
		);

		return $saved !== null;
	}//end replaceAsReviewer()

	/**
	 * Whether this OpenRegister merges a partial write (patchObject with its ObjectPatch contract).
	 *
	 * @param object $objectService OpenRegister's object service.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
	 */
	private function canPatch(object $objectService): bool {
		return class_exists(ObjectPatch::class) === true && method_exists($objectService, 'patchObject') === true;
	}//end canPatch()

	/**
	 * OpenRegister's object service, or null when it is not installed.
	 *
	 * @return object|null
	 */
	private function objectService(): ?object {
		try {
			$service = $this->container->get(self::OBJECT_SERVICE);
		} catch (Throwable $missing) {
			return null;
		}

		if (is_object($service) === true) {
			return $service;
		}

		return null;
	}//end objectService()
}//end class
