<?php

/**
 * Portaliq RunsInsideWriteContext
 *
 * Lets a writer run an OpenRegister write inside the portal's write context.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2027 Conduction B.V.
 *
 * @category  Service
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-is-not-told-about-their-own-change-req-nap-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * The write step the portal's writers share. The using class holds the
 * context as `$writeContext` (a PortalWriteContext or null).
 */
trait RunsInsideWriteContext {

	/**
	 * Run an OpenRegister write inside the write context, so the change
	 * listener knows portaliq itself made it.
	 *
	 * @param callable $write The write.
	 *
	 * @return mixed What the write returned.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-is-not-told-about-their-own-change-req-nap-003
	 */
	private function insideWriteContext(callable $write): mixed {
		if ($this->writeContext === null) {
			return $write();
		}

		return $this->writeContext->run(write: $write);
	}//end insideWriteContext()
}//end trait
