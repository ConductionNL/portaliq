<?php

/**
 * Portaliq CMS Cache Invalidation Listener
 *
 * Drops cached content for a portal the moment one of its objects is
 * written (ADR-086 §9).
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
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-public-content-reads-must-be-cached-keyed-by-audience
 */

declare(strict_types=1);

namespace OCA\Portaliq\Listener;

use OCA\OpenRegister\Event\ObjectCreatedEvent;
use OCA\OpenRegister\Event\ObjectDeletedEvent;
use OCA\OpenRegister\Event\ObjectUpdatedEvent;
use OCA\Portaliq\Kernel\Contracts\CmsReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PublishedPortalsInterface;
use OCA\Portaliq\Kernel\Contracts\SharedBlockPortalsInterface;
use OCA\Portaliq\Service\Cms\SharedBlockPortals;
use OCA\Portaliq\Kernel\AppIdentity;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Invalidates the CMS content cache on a content write.
 *
 * WHY EVENT-DRIVEN AND NOT EXPIRY. The read cache holds negative results too —
 * "there is no page at this route" is cached exactly like a page, because
 * otherwise every 404 would hit the database. That is correct until an editor
 * creates the missing page: with expiry alone, the route keeps 404ing for the
 * rest of the TTL while the object plainly exists, and the editor concludes
 * the CMS is broken. They would be right.
 *
 * This was not hypothetical. It happened during development on the very first
 * page created after the cache landed, and the symptom was a console 404 on a
 * page that rendered — the kind of thing that survives for months because
 * nothing looks wrong.
 *
 * @template-implements IEventListener<Event>
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-public-content-reads-must-be-cached-keyed-by-audience
 */
class CmsCacheInvalidationListener implements IEventListener {

	/**
	 * Schemas whose writes affect published content.
	 *
	 * @var string[]
	 */
	private const CMS_SCHEMAS = ['portal', 'menu', 'page', 'glossaryTerm', 'media', 'portalFaq', 'portalFinder', 'sharedBlock', 'form'];


	/**
	 * Constructor.
	 *
	 * @param CmsReaderInterface       $reader The reader owning the cache.
	 * @param LoggerInterface $logger The logger.
	 * @param PublishedPortalsInterface|null $portals Lists the portals of a shared block's organisation.
	 * @param SharedBlockPortalsInterface $blocks Tells which portals a write to a shared block can touch.
	 * @param ContainerInterface|null $container For OpenRegister's schema mapper; without it every write with a portal is treated as content.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly CmsReaderInterface $reader,
		private readonly LoggerInterface $logger,
		private readonly ?PublishedPortalsInterface $portals=null,
		private readonly SharedBlockPortalsInterface $blocks=new SharedBlockPortals(),
		private readonly ?ContainerInterface $container=null,
	) {
	}//end __construct()


	/**
	 * Handle an OpenRegister object write.
	 *
	 * @param Event $event The dispatched event.
	 *
	 * @return void
	 *
	 * @listener-placement inline cache-drop — removes cache keys, no I/O to a service and no write; deferring it would leave the stale entry readable.
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-public-content-reads-must-be-cached-keyed-by-audience
	 */
	public function handle(Event $event): void {
		if (
			($event instanceof ObjectCreatedEvent) === false
			&& ($event instanceof ObjectUpdatedEvent) === false
			&& ($event instanceof ObjectDeletedEvent) === false
		) {
			return;
		}

		try {
			$this->invalidateFor(event: $event);
		} catch (Throwable $e) {
			// Never let a cache concern break a write. A stale cache is a
			// nuisance; a failed save is data loss.
			$this->logger->warning('Portaliq: CMS cache invalidation failed', ['reason' => $e->getMessage()]);
		}
	}//end handle()


	/**
	 * Drop the cache of the written object's portal, or of its organisation's
	 * portals when it names none.
	 *
	 * @param ObjectCreatedEvent|ObjectUpdatedEvent|ObjectDeletedEvent $event The object write.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-public-content-reads-must-be-cached-keyed-by-audience
	 */
	private function invalidateFor(ObjectCreatedEvent|ObjectUpdatedEvent|ObjectDeletedEvent $event): void {
		$object = $event->getObject();
		$data = $object->getObject();
		if (is_array($data) === false) {
			return;
		}

		$portal = (string)($data['portal'] ?? $data['slug'] ?? '');
		if ($portal === '') {
			$this->invalidateOrganisation(data: $data);

			return;
		}

		// Asked only once the data names a portal, so a write without one
		// costs nothing extra. The cache holds nothing read from this schema
		// (a sign-in state, a mail log line, another app's object with a slug),
		// so clearing the portal's whole cache for it is work nobody asked for.
		if ($this->feedsNoContent(object: $object) === true) {
			return;
		}

		// Cheap enough to run unconditionally: this is a cache drop, not
		// I/O, and getting it wrong the other way (skipping an
		// invalidation) is invisible until someone reports stale content.
		$this->reader->invalidate(portal: $portal);
	}//end invalidateFor()


	/**
	 * Whether the written object's schema is known NOT to be one the content
	 * cache reads from.
	 *
	 * Every cached read goes through PortalRegisterContext, which resolves the
	 * schema PORTALIQ OWNS by slug, and reads only the CMS schemas. So a schema
	 * of another application, or a portaliq schema outside the CMS list, cannot
	 * change a cached answer. Anything unknown (no mapper, no owner recorded,
	 * a lookup that fails) answers false and keeps the invalidation: a missed
	 * drop is stale content, an extra one only costs time.
	 *
	 * @param object $object The written object.
	 *
	 * @return bool True when the write cannot touch cached content.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-public-content-reads-must-be-cached-keyed-by-audience
	 */
	private function feedsNoContent(object $object): bool {
		if ($this->container === null || method_exists($object, 'getSchema') === false) {
			return false;
		}

		try {
			$owner = (new SchemaIdMemo())->ownerOf(
				mapper: $this->container->get('OCA\\OpenRegister\\Db\\SchemaMapper'),
				schemaId: (string)$object->getSchema()
			);
		} catch (Throwable) {
			return false;
		}

		if ($owner === null) {
			return false;
		}

		if (strtolower($owner['application']) !== AppIdentity::APP_ID) {
			return true;
		}

		return in_array(strtolower($owner['slug']), array_map('strtolower', self::CMS_SCHEMAS), true) === false;
	}//end feedsNoContent()


	/**
	 * A shared block has no portal: clear every portal of its organisation.
	 *
	 * @param array<string, mixed> $data The written object's data.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-shared-page-blocks/tasks.md#t03
	 */
	private function invalidateOrganisation(array $data): void {
		if ($this->portals === null || $this->blocks->isBlock(data: $data) === false) {
			return;
		}

		foreach ($this->blocks->slugsFor(data: $data, portals: $this->portals->allPublishedPortals()) as $slug) {
			$this->reader->invalidate(portal: $slug);
		}
	}//end invalidateOrganisation()


	/**
	 * The schemas this listener cares about.
	 *
	 * Exposed for the unit test, so the list cannot drift from the schemas the
	 * reader actually caches without something noticing.
	 *
	 * @return string[] The schema slugs.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-public-content-reads-must-be-cached-keyed-by-audience
	 */
	public static function cmsSchemas(): array {
		return self::CMS_SCHEMAS;
	}//end cmsSchemas()


}//end class
