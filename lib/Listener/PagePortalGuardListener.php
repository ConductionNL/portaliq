<?php

/**
 * Portaliq page portal guard: vetoes a page that names a portal that does not exist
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
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/specs/portaliq-cms/spec.md#requirement-publishing-must-refuse-content-that-would-render-broken
 */

declare(strict_types=1);

namespace OCA\Portaliq\Listener;

use OCA\OpenRegister\Event\ObjectCreatingEvent;
use OCA\OpenRegister\Event\ObjectUpdatingEvent;
use OCA\Portaliq\Service\PortalSlugLookup;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IL10N;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Vetoes a page write that names a portal no portal object carries. A page's
 * portal is a plain slug, so a typo would otherwise store a page that no site
 * ever serves. A page saved again on the portal it already had is not
 * re-checked, so a page whose portal was removed can still be edited.
 *
 * @template-implements IEventListener<Event>
 *
 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/specs/portaliq-cms/spec.md#requirement-publishing-must-refuse-content-that-would-render-broken
 */
class PagePortalGuardListener implements IEventListener {

	use SchemaWriteGuard;

	/**
	 * The slug of the schema this guard checks.
	 */
	private const GUARDED_SCHEMA = 'page';

	/**
	 * How this guard names itself in the log.
	 */
	private const GUARD_NAME = 'page portal guard';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface              $container Resolves OpenRegister's schema mapper.
	 * @param ScopedCollectionReaderInterface $portals   Reads the portal a page names.
	 * @param IL10N                           $l10n      Translates the refusal.
	 * @param LoggerInterface                 $logger    Logs a schema that cannot be read.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly ScopedCollectionReaderInterface $portals,
		private readonly IL10N $l10n,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Refuse the write when the page names a portal that does not exist.
	 *
	 * @param ObjectCreatingEvent|ObjectUpdatingEvent $event  The pre-write event.
	 * @param object                                  $entity The object being written.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/specs/portaliq-cms/spec.md#requirement-publishing-must-refuse-content-that-would-render-broken
	 */
	protected function check(ObjectCreatingEvent|ObjectUpdatingEvent $event, object $entity): void {
		if ($this->guardsSchema(schema: (string)$entity->getSchema()) === false) {
			return;
		}

		$portal = ((array)($entity->getObject() ?? []))['portal'] ?? '';
		if (is_string($portal) === false || $portal === '' || $this->keepsItsPortal(event: $event, portal: $portal) === true) {
			return;
		}

		if ((new PortalSlugLookup(reader: $this->portals))->find(slug: $portal) !== null) {
			return;
		}

		$event->stopPropagation();
		$event->setErrors(['message' => $this->l10n->t('There is no portal %s. Choose one of the existing portals.', [$portal])]);
	}//end check()

	/**
	 * Whether the write is an update that keeps the portal the page already had.
	 *
	 * @param ObjectCreatingEvent|ObjectUpdatingEvent $event  The pre-write event.
	 * @param string                                  $portal The portal slug the page names.
	 *
	 * @return bool True for an update on the same portal.
	 *
	 * @spec openspec/changes/archive/2026-11-25-portal-cms-admin-ui/specs/portaliq-cms/spec.md#requirement-publishing-must-refuse-content-that-would-render-broken
	 */
	private function keepsItsPortal(ObjectCreatingEvent|ObjectUpdatingEvent $event, string $portal): bool {
		if ($event instanceof ObjectCreatingEvent) {
			return false;
		}

		$before = (array)($event->getOldObject()?->getObject() ?? []);

		return ($before['portal'] ?? null) === $portal;
	}//end keepsItsPortal()
}//end class
