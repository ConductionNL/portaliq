<?php

/**
 * Portaliq Container Service Lookup
 *
 * Reads an OpenRegister service by name from the container, or says it is
 * not there, so portaliq stays installable without OpenRegister.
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
 * @spec exclude shared lookup of the destination services
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use Throwable;

/**
 * An OpenRegister service by name. The using class has a `$container`.
 */
trait ResolvesContainerService {

	/**
	 * An OpenRegister service by name, or null when it is not there.
	 *
	 * @param string $name The class name.
	 *
	 * @return object|null
	 */
	private function resolve(string $name): ?object {
		try {
			$service = $this->container->get($name);
		} catch (Throwable) {
			return null;
		}

		if (is_object($service) === false) {
			return null;
		}

		return $service;
	}//end resolve()
}//end trait
