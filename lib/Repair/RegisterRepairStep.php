<?php

/**
 * Portaliq Register Repair Step
 *
 * @category Repair
 * @package  OCA\Portaliq\Repair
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
 * @spec exclude Shared base of the repair steps; the @spec of each step covers what it repairs.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Repair;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindTarget;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Kernel\Contracts\PortalRegisterContextInterface;
use OCP\Migration\IRepairStep;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * A repair step that reads and writes rows of the portaliq register.
 *
 * It holds what every such step is built from: the container (OpenRegister's
 * object service may be absent), the context that points the object service at
 * a schema, and the logger that names a row that could not be written.
 */
abstract class RegisterRepairStep implements IRepairStep {

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface             $container Resolves OpenRegister's object service, which may be absent.
	 * @param PortalRegisterContextInterface $context   Points the object service at a schema.
	 * @param LoggerInterface                $logger    Names a row that could not be read or written.
	 */
	public function __construct(
		protected readonly ContainerInterface $container,
		protected readonly PortalRegisterContextInterface $context,
		protected readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Write one row back to its schema, logging instead of throwing when it cannot be written.
	 *
	 * @param object               $objectService OpenRegister's object service.
	 * @param array<string, mixed> $row           The row to store.
	 * @param string               $uuid          The row's uuid.
	 * @param array{register: string, schema: string} $target The register and schema the row belongs to.
	 * @param string               $failureLog    The warning logged when the write fails.
	 *
	 * @return bool True when the row was written.
	 */
	protected function storeRow(object $objectService, array $row, string $uuid, array $target, string $failureLog): bool {
		try {
			$objectService->saveObject(
				object: $row,
				options: new ObjectSaveOptions(
					target: new ObjectFindTarget(register: $target['register'], schema: $target['schema']),
					uuid: $uuid
				),
				_rbac: false,
				_multitenancy: false
			);
		} catch (Throwable $e) {
			$this->logger->warning($failureLog, ['uuid' => $uuid, 'reason' => $e->getMessage()]);

			return false;
		}

		return true;
	}//end storeRow()
}//end class
