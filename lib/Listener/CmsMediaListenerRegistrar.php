<?php

/**
 * CMS cache and media listener registrations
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

use OCA\OpenRegister\Event\ObjectCreatedEvent;
use OCA\OpenRegister\Event\ObjectCreatingEvent;
use OCA\OpenRegister\Event\ObjectDeletedEvent;
use OCA\OpenRegister\Event\ObjectDeletingEvent;
use OCA\OpenRegister\Event\ObjectLeavingEvent;
use OCA\OpenRegister\Event\ObjectUpdatedEvent;
use OCA\OpenRegister\Event\ObjectUpdatingEvent;
use OCA\Portaliq\Event\ArticleUsagesRequestedEvent;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

/**
 * The first CMS listeners: where an article is used, the CMS read cache,
 * and the media write guard. CmsListenerRegistrar calls this class first, so
 * the order of every event's listeners is unchanged.
 *
 * @spec exclude Structural composition root, no functional requirement.
 */
final class CmsMediaListenerRegistrar {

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
		// The pages that name an article answer where it is used (marketing-articles-from-pipelinq).
		$context->registerEventListener(ArticleUsagesRequestedEvent::class, ArticlePageUsagesListener::class);

		self::registerOnEvents(
			context: $context,
			events: [ObjectCreatedEvent::class, ObjectUpdatedEvent::class, ObjectDeletedEvent::class],
			listener: CmsCacheInvalidationListener::class,
		);

		// A move out of the register takes the row away like a delete.
		self::registerOnEvents(
			context: $context,
			events: [ObjectCreatingEvent::class, ObjectUpdatingEvent::class, ObjectDeletingEvent::class, ObjectLeavingEvent::class],
			listener: MediaWriteGuardListener::class,
		);
	}//end register()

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
