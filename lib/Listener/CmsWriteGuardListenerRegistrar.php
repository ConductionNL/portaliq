<?php

/**
 * CMS write guard listener registrations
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

use OCA\OpenRegister\Event\ObjectCreatingEvent;
use OCA\OpenRegister\Event\ObjectUpdatingEvent;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

/**
 * The CMS write guards on a create or update: portal images and
 * organisation type, glossary relations, form bindings, pages, notices and
 * publication reports. CmsListenerRegistrar calls this class second, so the
 * order of every event's listeners is unchanged.
 *
 * @spec exclude Structural composition root, no functional requirement.
 */
final class CmsWriteGuardListenerRegistrar {

	/**
	 * Register the listeners.
	 *
	 * @param IRegistrationContext $context The registration context.
	 *
	 * @return void
	 *
	 * @spec exclude Structural composition root, no functional requirement.
	 */
	public function register(IRegistrationContext $context): void {
		// A portal's logo, favicon and hero image: its own media only, and a
		// favicon that is a PNG, SVG or ICO (portal-identity-from-the-admin).
		self::registerOnEvents(
			context: $context,
			events: [ObjectCreatingEvent::class, ObjectUpdatingEvent::class],
			listener: PortalImagesGuardListener::class,
		);

		// A portal's organisation type: a concept of the TOOI scheme, its label
		// stored beside it (portal-identity-from-the-admin REQ-PIA-003).
		self::registerOnEvents(
			context: $context,
			events: [ObjectCreatingEvent::class, ObjectUpdatingEvent::class],
			listener: PortalOrganisationTypeListener::class,
		);

		// A glossary term relates only to terms of its own portal (portal-cms-content-model).
		self::registerOnEvents(
			context: $context,
			events: [ObjectCreatingEvent::class, ObjectUpdatingEvent::class],
			listener: GlossaryRelationGuardListener::class,
		);

		// A published form binding fits its destination (submit-creates-the-case-directly REQ-PIFO-007).
		self::registerOnEvents(
			context: $context,
			events: [ObjectCreatingEvent::class, ObjectUpdatingEvent::class],
			listener: BindingDestinationGuardListener::class,
		);

		$this->registerPageGuards(context: $context);

		// A notice ends after it starts (operate-maintenance-notice REQ-OMN-003).
		self::registerOnEvents(
			context: $context,
			events: [ObjectCreatingEvent::class, ObjectUpdatingEvent::class],
			listener: NoticeWriteGuardListener::class,
		);

		$this->registerPublicationReportGuard(context: $context);
	}//end register()

	/**
	 * A page takes no route its portal already has in that language, and names
	 * a portal that exists (portal-cms-admin-ui): both guards check every
	 * create and update.
	 *
	 * @param IRegistrationContext $context The registration context.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/specs/portaliq-cms/spec.md#requirement-publishing-must-refuse-content-that-would-render-broken
	 */
	private function registerPageGuards(IRegistrationContext $context): void {
		foreach ([ObjectCreatingEvent::class, ObjectUpdatingEvent::class] as $event) {
			$context->registerEventListener($event, PageRouteGuardListener::class);
			$context->registerEventListener($event, PagePortalGuardListener::class);
		}
	}//end registerPageGuards()

	/**
	 * Error reports on publications need an existing owner
	 * (publication-error-reports-and-withheld-notices REQ-PER-001): the guard
	 * checks every portal create and update.
	 *
	 * @param IRegistrationContext $context The registration context.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-publication-error-reports-and-withheld-notices/specs/portal-federated-search/spec.md#requirement-error-reports-are-opt-in-and-need-a-named-owner-req-per-001
	 */
	private function registerPublicationReportGuard(IRegistrationContext $context): void {
		foreach ([ObjectCreatingEvent::class, ObjectUpdatingEvent::class] as $event) {
			$context->registerEventListener($event, PortalReportOwnerGuardListener::class);
		}
	}//end registerPublicationReportGuard()

	/**
	 * Register one listener on several events, in the order given.
	 *
	 * @param IRegistrationContext $context  The registration context.
	 * @param array<int,string>    $events   The event classes.
	 * @param string               $listener The listener class.
	 *
	 * @return void
	 */
	private static function registerOnEvents(IRegistrationContext $context, array $events, string $listener): void {
		foreach ($events as $event) {
			$context->registerEventListener($event, $listener);
		}
	}//end registerOnEvents()
}//end class
