<?php

/**
 * NewsControllerTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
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
 * @spec openspec/changes/news-and-newsletter-authoring/design.md#api-design
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\NewsController;
use OCA\Portaliq\Service\NewsAudienceOptions;
use OCP\AppFramework\Http;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindOptions;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;

/**
 * Staff authoring: an invalid target is refused before any write, a valid
 * one is created as a draft, and publish/unpublish flip status without
 * touching other fields.
 *
 * @spec openspec/changes/news-and-newsletter-authoring/design.md#api-design
 */
class NewsControllerTest extends TestCase {
	use StaffActionDoubleTrait;

	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	private function authenticatedUserSession(): IUserSession {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('staff-directie-1');

		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);

		return $userSession;
	}//end authenticatedUserSession()

	private function container(object $objectService): ContainerInterface {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			function (string $id) use ($objectService) {
				if ($id === self::OS) {
					return $objectService;
				}

				throw new RuntimeException('no service: ' . $id);
			}
		);

		return $container;
	}//end container()

	public function testCreateRefusesAnUnauthenticatedCaller(): void {
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn(null);

		$controller = new NewsController($this->createMock(IRequest::class), $userSession, $this->createMock(ContainerInterface::class), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));

		$this->expectException(\OCP\AppFramework\OCS\OCSForbiddenException::class);
		$controller->create('Title', 'Body', ['groupRefs' => ['groep-5a']]);
	}//end testCreateRefusesAnUnauthenticatedCaller()

	public function testCreateRejectsATargetWithNoDimension(): void {
		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->createMock(ContainerInterface::class), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));

		$response = $controller->create('Title', 'Body', []);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
	}//end testCreateRejectsATargetWithNoDimension()

	public function testCreateSavesADraftWithAValidTarget(): void {
		$objectService = new class {
			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved = $object;
				return array_merge($object, ['id' => 'n1']);
			}//end saveObject()
		};

		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->container($objectService), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));
		$response = $controller->create('Title', 'Body', ['groupRefs' => ['groep-5a']]);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame('draft', $objectService->saved['status']);
		$this->assertSame('staff-directie-1', $objectService->saved['authorRef']);
		$this->assertSame('n1', $response->getData()['id']);
	}//end testCreateSavesADraftWithAValidTarget()

	public function testPublishReturns404ForAMissingId(): void {
		$objectService = new class {
			public function find(string $id, ?ObjectFindOptions $options = null, bool $_rbac = true, bool $_multitenancy = true): mixed {
				$register = $options?->register;
				$schema = $options?->schema;
				return null;
			}//end find()
		};

		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->container($objectService), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));
		$response = $controller->publish('missing');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}//end testPublishReturns404ForAMissingId()

	public function testPublishFlipsStatusAndPreservesOtherFields(): void {
		$objectService = new class {
			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			public function find(string $id, ?ObjectFindOptions $options = null, bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options?->register;
				$schema = $options?->schema;
				return ['id' => $id, 'title' => 'X', 'status' => 'draft'];
			}//end find()

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved = $object;
				return $object;
			}//end saveObject()
		};

		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->container($objectService), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));
		$response = $controller->publish('n1');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame('published', $objectService->saved['status']);
		$this->assertSame('X', $objectService->saved['title']);
	}//end testPublishFlipsStatusAndPreservesOtherFields()

	/**
	 * Publishing stamps the moment on the item, from the server clock;
	 * taking it back clears it, so a draft never shows a publish date.
	 *
	 * @spec openspec/changes/news-publish-date/specs/portaliq-cms/spec.md#requirement-a-news-item-carries-the-moment-it-was-published
	 */
	public function testPublishStampsTheMomentAndTakeBackClearsIt(): void {
		$objectService = new class {
			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			/**
			 * @var array<string,mixed>
			 */
			public array $row = ['title' => 'X', 'status' => 'draft', 'publishedAt' => null];

			public function find(string $id, ?ObjectFindOptions $options = null, bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options?->register;
				$schema = $options?->schema;
				return ['id' => $id] + $this->row;
			}//end find()

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved = $object;
				$this->row = $object;
				return $object;
			}//end saveObject()
		};

		$clock = $this->createMock(ITimeFactory::class);
		$clock->method('getTime')->willReturn(1791018000);

		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->container($objectService), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION), null, $clock);

		$controller->publish('n1');
		$this->assertSame('published', $objectService->saved['status']);
		$this->assertSame('2026-10-03T09:00:00+00:00', $objectService->saved['publishedAt']);

		$controller->unpublish('n1');
		$this->assertSame('draft', $objectService->saved['status']);
		$this->assertNull($objectService->saved['publishedAt']);
	}//end testPublishStampsTheMomentAndTakeBackClearsIt()

	public function testUnpublishReturns404ForAMissingId(): void {
		$objectService = new class {
			public function find(string $id, ?ObjectFindOptions $options = null, bool $_rbac = true, bool $_multitenancy = true): mixed {
				$register = $options?->register;
				$schema = $options?->schema;
				return null;
			}//end find()
		};

		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->container($objectService), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));
		$response = $controller->unpublish('missing');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}//end testUnpublishReturns404ForAMissingId()

	public function testUnpublishRevertsToADraftAndPreservesOtherFields(): void {
		$objectService = new class {
			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			public function find(string $id, ?ObjectFindOptions $options = null, bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options?->register;
				$schema = $options?->schema;
				return ['id' => $id, 'title' => 'X', 'status' => 'published'];
			}//end find()

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved = $object;
				return $object;
			}//end saveObject()
		};

		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->container($objectService), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));
		$response = $controller->unpublish('n1');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame('draft', $objectService->saved['status']);
		$this->assertSame('X', $objectService->saved['title']);
	}//end testUnpublishRevertsToADraftAndPreservesOtherFields()
	/**
	 * An edit changes the title, body and audience and nothing else; a bad
	 * target is refused before any read.
	 *
	 * @spec openspec/changes/staff-news-screen/tasks.md#T1
	 */
	public function testUpdateChangesTheTextAndAudienceOnly(): void {
		$objectService = new class {
			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			public function find(string $id, ?ObjectFindOptions $options = null, bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options?->register;
				$schema = $options?->schema;
				return ['id' => $id, 'title' => 'Old', 'body' => 'Old body', 'target' => ['schoolRef' => 's'], 'status' => 'published', 'authorRef' => 'po-leerkracht-09'];
			}//end find()

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved = $object;
				return $object;
			}//end saveObject()
		};

		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->container($objectService), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));

		$this->assertSame(Http::STATUS_BAD_REQUEST, $controller->update('n1', 'New', 'New body', [])->getStatus());
		$this->assertSame([], $objectService->saved);

		$response = $controller->update('n1', 'New', 'New body', ['groupRefs' => ['groep-7']]);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame('New', $objectService->saved['title']);
		$this->assertSame('New body', $objectService->saved['body']);
		$this->assertSame(['groupRefs' => ['groep-7']], $objectService->saved['target']);
		$this->assertSame('published', $objectService->saved['status']);
		$this->assertSame('po-leerkracht-09', $objectService->saved['authorRef']);
	}//end testUpdateChangesTheTextAndAudienceOnly()

	/**
	 * Staff may put an item on one portal's public website; without a valid
	 * portal slug the item stays off it (site-school-blocks).
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-news-item-shows-on-a-portals-public-website-only-when-staff-put-it-there
	 */
	public function testCreatePutsAnItemOnOnePortalsWebsiteOnlyWithAPortal(): void {
		$objectService = new class {
			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved = $object;
				return $object;
			}//end saveObject()
		};

		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->container($objectService), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));

		$controller->create('T', 'B', ['schoolRef' => 's'], [], true, 'wilgenboom', ' hele school ');
		$this->assertTrue($objectService->saved['public']);
		$this->assertSame('wilgenboom', $objectService->saved['portal']);
		$this->assertSame('hele school', $objectService->saved['audienceLabel']);

		$controller->create('T', 'B', ['schoolRef' => 's'], [], true, '../other');
		$this->assertFalse($objectService->saved['public']);
		$this->assertSame('', $objectService->saved['portal']);

		$controller->create('T', 'B', ['schoolRef' => 's']);
		$this->assertFalse($objectService->saved['public'], 'an item is not public unless staff say so');
	}//end testCreatePutsAnItemOnOnePortalsWebsiteOnlyWithAPortal()

	/**
	 * A screen that does not send the website choice leaves it as it was, so
	 * editing the text never takes an item off the website by accident.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-news-item-shows-on-a-portals-public-website-only-when-staff-put-it-there
	 */
	public function testUpdateWithoutTheWebsiteChoiceKeepsIt(): void {
		$objectService = new class {
			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			public function find(string $id, ?ObjectFindOptions $options = null, bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options?->register;
				$schema = $options?->schema;
				return ['id' => $id, 'title' => 'Old', 'body' => 'B', 'target' => ['schoolRef' => 's'], 'status' => 'published', 'public' => true, 'portal' => 'wilgenboom'];
			}//end find()

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved = $object;
				return $object;
			}//end saveObject()
		};

		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->container($objectService), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));

		$controller->update('n1', 'New', 'B', ['schoolRef' => 's']);
		$this->assertTrue($objectService->saved['public']);
		$this->assertSame('wilgenboom', $objectService->saved['portal']);

		$controller->update('n1', 'New', 'B', ['schoolRef' => 's'], false);
		$this->assertFalse($objectService->saved['public']);
		$this->assertSame('', $objectService->saved['portal']);
	}//end testUpdateWithoutTheWebsiteChoiceKeepsIt()

	/**
	 * Editing and the audience choices need a signed-in Nextcloud user, like
	 * every other authoring endpoint.
	 *
	 * @spec openspec/changes/staff-news-screen/tasks.md#T1
	 */
	public function testUpdateAndAudiencesRefuseAnUnauthenticatedCaller(): void {
		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn(null);
		$controller = new NewsController($this->createMock(IRequest::class), $userSession, $this->createMock(ContainerInterface::class), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));

		$refused = 0;
		foreach ([fn () => $controller->update('n1', 'T', 'B', ['schoolRef' => 's']), fn () => $controller->audiences()] as $call) {
			try {
				$call();
			} catch (\OCP\AppFramework\OCS\OCSForbiddenException $e) {
				$refused++;
			}
		}

		$this->assertSame(2, $refused);
	}//end testUpdateAndAudiencesRefuseAnUnauthenticatedCaller()

	/**
	 * The audience choices come from NewsAudienceOptions.
	 *
	 * @spec openspec/changes/staff-news-screen/tasks.md#T2
	 */
	public function testAudiencesListsTheSchoolAndGroupChoices(): void {
		$options = $this->createMock(NewsAudienceOptions::class);
		$options->method('options')->willReturn(['schools' => [], 'groups' => [['id' => 'g7', 'label' => 'Groep 7']]]);
		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->createMock(ContainerInterface::class), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION), $options);

		$this->assertSame(['schools' => [], 'groups' => [['id' => 'g7', 'label' => 'Groep 7']]], $controller->audiences()->getData());
	}//end testAudiencesListsTheSchoolAndGroupChoices()

	/**
	 * A signed-in user without portal.author-news is refused by every staff method,
	 * before anything is read or written (#1094).
	 *
	 * @return void
	 */
	public function testEveryStaffMethodRefusesAUserWithoutTheAction(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->expects($this->never())->method('get');
		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $container, $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION, false));

		$refused = 0;
		$calls = [
			fn () => $controller->create('Title', 'Body', ['groupRefs' => ['groep-5a']]),
			fn () => $controller->update('n1', 'T', 'B', ['schoolRef' => 's']),
			fn () => $controller->audiences(),
			fn () => $controller->publish('n1'),
			fn () => $controller->unpublish('n1'),
		];
		foreach ($calls as $call) {
			try {
				$call();
			} catch (\OCP\AppFramework\OCS\OCSForbiddenException $e) {
				$refused++;
			}
		}

		$this->assertSame(count($calls), $refused);
	}//end testEveryStaffMethodRefusesAUserWithoutTheAction()

	/**
	 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/tasks.md#task-4
	 */
	public function testAnEventRefIsStoredWhenPlainAndKeptWhenNotSent(): void {
		$objectService = new class {
			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			public function find(string $id, ?ObjectFindOptions $options = null, bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options?->register;
				$schema = $options?->schema;
				return ['id' => $id, 'title' => 'Old', 'body' => 'B', 'target' => ['schoolRef' => 's'], 'status' => 'published', 'eventRef' => 'ev1'];
			}//end find()

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved = $object;
				return array_merge($object, ['id' => 'n1']);
			}//end saveObject()
		};

		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->container($objectService), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));

		$controller->create('T', 'B', ['schoolRef' => 's'], [], false, '', '', 'ev-1');
		$this->assertSame('ev-1', $objectService->saved['eventRef']);

		$controller->create('T', 'B', ['schoolRef' => 's'], [], false, '', '', '../etc/passwd');
		$this->assertSame('', $objectService->saved['eventRef'], 'an id that is not plain is not stored');

		$controller->update('n1', 'T', 'B', ['schoolRef' => 's']);
		$this->assertSame('ev1', $objectService->saved['eventRef'], 'an update that sends no event keeps it');

		$controller->update('n1', 'T', 'B', ['schoolRef' => 's'], null, '', '', 'ev-2');
		$this->assertSame('ev-2', $objectService->saved['eventRef']);

		$controller->update('n1', 'T', 'B', ['schoolRef' => 's'], null, '', '', '');
		$this->assertSame('', $objectService->saved['eventRef'], 'an empty event clears it');
	}//end testAnEventRefIsStoredWhenPlainAndKeptWhenNotSent()

	/**
	 * Without an audience-options reader the audiences are two empty lists.
	 *
	 * @return void
	 */
	public function testAudiencesAreEmptyWithoutAnOptionsReader(): void {
		$controller = new NewsController($this->createMock(IRequest::class), $this->authenticatedUserSession(), $this->createMock(ContainerInterface::class), $this->createMock(LoggerInterface::class), $this->staffActionAuth(NewsController::ACTION));

		$response = $controller->audiences();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['schools' => [], 'groups' => []], $response->getData());
	}//end testAudiencesAreEmptyWithoutAnOptionsReader()
}//end class
