<?php

/**
 * PushSubscriptionControllerTest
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
 * @spec openspec/changes/push-notifications-quiet-hours/design.md#api-design
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PushSubscriptionController;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;

/**
 * @spec openspec/changes/push-notifications-quiet-hours/design.md#api-design
 */
class PushSubscriptionControllerTest extends TestCase {

	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	private function controller(?array $subject, object $objectService): PushSubscriptionController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');

		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn($subject);

		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(fn (string $id) => ($id === self::OS) ? $objectService : throw new RuntimeException('no service'));

		return new PushSubscriptionController($request, $session, $container, $this->createMock(LoggerInterface::class));
	}//end controller()

	private function fakeObjectService(array $existingRows = []): object {
		return new class($existingRows) {
			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			public ?string $uuid = null;

			public function __construct(
				private array $rows,
			) {
			}//end __construct()

			public function setRegister(string $register): self {
				return $this;
			}//end setRegister()

			public function setSchema(string $schema): self {
				return $this;
			}//end setSchema()

			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				$rows = $this->rows;

				// The store answers the filters as OpenRegister does: a row
				// matches only when every filtered property equals the value.
				$rows = array_values(array_filter($rows, static function (array $row) use ($config): bool {
					foreach (($config['filters'] ?? []) as $key => $value) {
						if (($row[$key] ?? null) !== $value) {
							return false;
						}
					}

					return true;
				}));

				return $rows;
			}//end findAll()

			/**
			 * @param array<string,mixed> $object
			 */
			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved = $object;
				$this->uuid = $uuid;
				return $object;
			}//end saveObject()
		};
	}//end fakeObjectService()

	public function testSubscribeFailsClosedWithoutAResolvedSubject(): void {
		$objectService = $this->fakeObjectService();
		$response = $this->controller(null, $objectService)->subscribe('https://push.example.org/x');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
	}//end testSubscribeFailsClosedWithoutAResolvedSubject()

	public function testSubscribeSavesTheSubjectsOwnSubscription(): void {
		$objectService = $this->fakeObjectService();
		$response = $this->controller(['subjectRef' => 'guardian-1'], $objectService)->subscribe('https://fcm.googleapis.com/fcm/send/abc', ['p256dh' => 'k']);

		$this->assertSame(Http::STATUS_NO_CONTENT, $response->getStatus());
		$this->assertSame('guardian-1', $objectService->saved['subjectRef']);
		$this->assertTrue($objectService->saved['active']);
	}//end testSubscribeSavesTheSubjectsOwnSubscription()

	public function testSubscribeRefusesAnEndpointOutsideTheKnownPushServices(): void {
		$objectService = $this->fakeObjectService();
		$controller = $this->controller(['subjectRef' => 'guardian-1'], $objectService);

		foreach (['', 'http://fcm.googleapis.com/fcm/send/abc', 'https://push.example.org/x', 'https://fcm.googleapis.com.evil.example/x', 'https://evilfcm.googleapis.com.example/x'] as $endpoint) {
			$this->assertSame(Http::STATUS_BAD_REQUEST, $controller->subscribe($endpoint)->getStatus(), $endpoint);
		}

		$this->assertSame([], $objectService->saved);
		$this->assertSame(Http::STATUS_NO_CONTENT, $controller->subscribe('https://web.push.apple.com/QGx')->getStatus());
	}//end testSubscribeRefusesAnEndpointOutsideTheKnownPushServices()

	public function testUnsubscribeIsSuccessfulEvenWhenNoSubscriptionExisted(): void {
		$objectService = $this->fakeObjectService([]);
		$response = $this->controller(['subjectRef' => 'guardian-1'], $objectService)->unsubscribe('https://push.example.org/x');

		$this->assertSame(Http::STATUS_NO_CONTENT, $response->getStatus());
	}//end testUnsubscribeIsSuccessfulEvenWhenNoSubscriptionExisted()

	public function testUnsubscribeDeactivatesAnExistingSubscription(): void {
		$objectService = $this->fakeObjectService([
			['id' => 'sub-other', 'subjectRef' => 'guardian-1', 'endpoint' => 'https://push.example.org/other'],
			['id' => 'sub-1', 'subjectRef' => 'guardian-1', 'endpoint' => 'https://push.example.org/x'],
		]);
		$response = $this->controller(['subjectRef' => 'guardian-1'], $objectService)->unsubscribe('https://push.example.org/x');

		$this->assertSame(Http::STATUS_NO_CONTENT, $response->getStatus());
		$this->assertFalse($objectService->saved['active']);
		$this->assertSame('sub-1', $objectService->uuid, 'the subscription of this endpoint is the one switched off');
	}//end testUnsubscribeDeactivatesAnExistingSubscription()

	/**
	 * A store whose findAll answers $rows verbatim and whose save may throw.
	 *
	 * @param mixed $rows       What findAll returns.
	 * @param bool  $saveThrows Whether saveObject throws.
	 * @param bool  $findThrows Whether findAll throws.
	 */
	private function rawObjectService(mixed $rows, bool $saveThrows = false, bool $findThrows = false): object {
		return new class($rows, $saveThrows, $findThrows) {
			public ?string $uuid = null;

			/**
			 * @var array<string,mixed>
			 */
			public array $saved = [];

			public int $saves = 0;

			public function __construct(
				private mixed $rows,
				private bool $saveThrows,
				private bool $findThrows,
			) {
			}//end __construct()

			public function setRegister(string $register): self {
				return $this;
			}//end setRegister()

			public function setSchema(string $schema): self {
				return $this;
			}//end setSchema()

			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): mixed {
				if ($this->findThrows === true) {
					throw new RuntimeException('store down');
				}

				return $this->rows;
			}//end findAll()

			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$this->saves++;
				if ($this->saveThrows === true) {
					throw new RuntimeException('save failed');
				}

				$this->saved = $object;
				$this->uuid  = $options->uuid;
				return $object;
			}//end saveObject()
		};
	}//end rawObjectService()

	/**
	 * A controller whose container has no ObjectService.
	 *
	 * @param array<string,mixed>|null $subject The resolved subject.
	 */
	private function controllerWithoutStore(?array $subject): PushSubscriptionController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn($subject);
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('no service'));

		return new PushSubscriptionController($request, $session, $container, $this->createMock(LoggerInterface::class));
	}//end controllerWithoutStore()

	public function testSubscribeAnswersServerErrorWithoutAnObjectService(): void {
		$response = $this->controllerWithoutStore(['subjectRef' => 'g'])->subscribe('https://fcm.googleapis.com/x');

		$this->assertSame(Http::STATUS_INTERNAL_SERVER_ERROR, $response->getStatus());
		$this->assertSame(['error' => 'server_error'], $response->getData());
	}//end testSubscribeAnswersServerErrorWithoutAnObjectService()

	public function testSubscribeAnswersServerErrorWhenTheSaveFails(): void {
		$store    = $this->rawObjectService([], saveThrows: true);
		$response = $this->controller(['subjectRef' => 'g'], $store)->subscribe('https://fcm.googleapis.com/x');

		$this->assertSame(Http::STATUS_INTERNAL_SERVER_ERROR, $response->getStatus());
		$this->assertSame(1, $store->saves);
	}//end testSubscribeAnswersServerErrorWhenTheSaveFails()

	public function testSubscribeSavesAFreshRowWhenTheLookupFails(): void {
		$store    = $this->rawObjectService([], findThrows: true);
		$response = $this->controller(['subjectRef' => 'g'], $store)->subscribe('https://fcm.googleapis.com/x');

		$this->assertSame(Http::STATUS_NO_CONTENT, $response->getStatus());
		$this->assertNull($store->uuid);
	}//end testSubscribeSavesAFreshRowWhenTheLookupFails()

	public function testSubscribeSavesAFreshRowWhenThePageIsNotAList(): void {
		$store    = $this->rawObjectService('not a list');
		$response = $this->controller(['subjectRef' => 'g'], $store)->subscribe('https://fcm.googleapis.com/x');

		$this->assertSame(Http::STATUS_NO_CONTENT, $response->getStatus());
		$this->assertNull($store->uuid);
	}//end testSubscribeSavesAFreshRowWhenThePageIsNotAList()

	public function testSubscribeReusesTheIdFromTheSelfEnvelopeAndSkipsNonRows(): void {
		$endpoint = 'https://fcm.googleapis.com/x';
		$entity   = new class($endpoint) implements \JsonSerializable {
			public function __construct(
				private string $endpoint,
			) {
			}//end __construct()

			public function jsonSerialize(): array {
				return ['subjectRef' => 'g', 'endpoint' => $this->endpoint, '@self' => ['id' => 'sub-self']];
			}//end jsonSerialize()
		};
		$store    = $this->rawObjectService(['scalar', ['subjectRef' => 'other', 'endpoint' => $endpoint, 'id' => 'x'], $entity]);
		$response = $this->controller(['subjectRef' => 'g'], $store)->subscribe($endpoint);

		$this->assertSame(Http::STATUS_NO_CONTENT, $response->getStatus());
		$this->assertSame('sub-self', $store->uuid);
	}//end testSubscribeReusesTheIdFromTheSelfEnvelopeAndSkipsNonRows()

	public function testSubscribeSavesAFreshRowWhenTheMatchHasNoId(): void {
		$endpoint = 'https://fcm.googleapis.com/x';
		$store    = $this->rawObjectService([['subjectRef' => 'g', 'endpoint' => $endpoint, '@self' => 'nope']]);
		$response = $this->controller(['subjectRef' => 'g'], $store)->subscribe($endpoint);

		$this->assertSame(Http::STATUS_NO_CONTENT, $response->getStatus());
		$this->assertNull($store->uuid);
	}//end testSubscribeSavesAFreshRowWhenTheMatchHasNoId()

	public function testUnsubscribeFailsClosedWithoutAResolvedSubject(): void {
		$store    = $this->rawObjectService([]);
		$response = $this->controller(null, $store)->unsubscribe('https://fcm.googleapis.com/x');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
		$this->assertSame(0, $store->saves);
	}//end testUnsubscribeFailsClosedWithoutAResolvedSubject()

	public function testUnsubscribeAnswersServerErrorWithoutAnObjectService(): void {
		$response = $this->controllerWithoutStore(['subjectRef' => 'g'])->unsubscribe('https://fcm.googleapis.com/x');

		$this->assertSame(Http::STATUS_INTERNAL_SERVER_ERROR, $response->getStatus());
	}//end testUnsubscribeAnswersServerErrorWithoutAnObjectService()

	public function testUnsubscribeAnswersServerErrorWhenTheSaveFails(): void {
		$endpoint = 'https://fcm.googleapis.com/x';
		$store    = $this->rawObjectService([['id' => 'sub-1', 'subjectRef' => 'g', 'endpoint' => $endpoint]], saveThrows: true);
		$response = $this->controller(['subjectRef' => 'g'], $store)->unsubscribe($endpoint);

		$this->assertSame(Http::STATUS_INTERNAL_SERVER_ERROR, $response->getStatus());
		$this->assertSame(1, $store->saves);
	}//end testUnsubscribeAnswersServerErrorWhenTheSaveFails()
}//end class
