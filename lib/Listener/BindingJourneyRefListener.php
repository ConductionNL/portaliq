<?php

/**
 * Portaliq Binding Journey Ref
 *
 * When a form binding is saved without a `journeyRef`, the journey buildiq
 * authors for its form is filled in before the write (buildiq
 * form-journey-for-a-bound-form T04; decided 29 Nov 2026), so the form offers
 * "Save and continue later". Nothing else of the binding changes, and a write
 * is never refused here.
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
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Listener;

use OCA\OpenRegister\Event\ObjectCreatingEvent;
use OCA\OpenRegister\Event\ObjectUpdatingEvent;
use OCA\Portaliq\Kernel\Contracts\BindingJourneyAuthorInterface;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Fills a saved binding's journey reference.
 *
 * @template-implements IEventListener<Event>
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
class BindingJourneyRefListener implements IEventListener {
	use SchemaWriteGuard;

	/**
	 * The slug of the schema this listener fills.
	 */
	private const GUARDED_SCHEMA = 'portalFormBinding';

	/**
	 * How this listener names itself in the log.
	 */
	private const GUARD_NAME = 'binding journey';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface            $container Resolves OpenRegister's schema mapper.
	 * @param BindingJourneyAuthorInterface $journeys  Asks buildiq for the form's journey.
	 * @param LoggerInterface               $logger    Logs a schema that could not be read.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly BindingJourneyAuthorInterface $journeys,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Fill the journey reference of a binding being written.
	 *
	 * @param ObjectCreatingEvent|ObjectUpdatingEvent $event  The pre-write event.
	 * @param object                                  $entity The object being written.
	 *
	 * @return void
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter) -- SchemaWriteGuard calls
	 * check(event:, entity:) by name; filling the reference needs the entity only.
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	protected function check(ObjectCreatingEvent|ObjectUpdatingEvent $event, object $entity): void {
		$binding = (array)($entity->getObject() ?? []);
		if (trim((string)($binding['journeyRef'] ?? '')) !== '' || $this->guardsSchema(schema: (string)$entity->getSchema()) === false) {
			return;
		}

		$filled = $this->journeys->withJourney(binding: $binding);
		if ($filled !== $binding) {
			$entity->setObject($filled);
		}
	}//end check()
}//end class
