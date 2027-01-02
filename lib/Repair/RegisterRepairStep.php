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

use OCA\Portaliq\Kernel\Contracts\PortalRegisterContextInterface;
use OCP\Migration\IRepairStep;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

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
}//end class
