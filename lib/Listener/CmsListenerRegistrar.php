<?php

/**
 * Portaliq Cms Listener Registrar
 *
 * The CMS content, page-guard and publication-report listener registrations,
 * split out of the listener registrar (phpmd coupling). The listeners, their
 * events and their order are unchanged.
 *
 * @category Listener
 * @package  OCA\Portaliq\Listener
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec exclude Structural composition root, no functional requirement.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Listener;

use OCP\AppFramework\Bootstrap\IRegistrationContext;

/**
 * Registers the CMS listeners.
 *
 * @spec exclude Structural composition root, no functional requirement.
 */
final class CmsListenerRegistrar {

	/**
	 * The CMS content listeners.
	 *
	 * Drop cached public content when a CMS object is written (ADR-086 §9).
	 * The read cache holds NEGATIVE results too, so without this a route keeps
	 * 404ing for the rest of the TTL after its page is created: the editor
	 * sees a broken site and is right.
	 *
	 * The media library's write rules (site-page-seo-history-and-media T06,
	 * T09): an image needs alternative text, and an item a published page uses
	 * is not deleted. OpenRegister honours a stopped pre-write event by
	 * refusing the write with its message.
	 *
	 * @param IRegistrationContext $context The registration context.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
	 */
	public function register(IRegistrationContext $context): void {
		(new CmsMediaListenerRegistrar())->register(context: $context);
		(new CmsWriteGuardListenerRegistrar())->register(context: $context);
		(new PortalAdminListenerRegistrar())->register(context: $context);
	}//end register()
}//end class
