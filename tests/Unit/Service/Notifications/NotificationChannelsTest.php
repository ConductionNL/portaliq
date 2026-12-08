<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Notifications;

use OCA\Portaliq\Service\Notifications\NotificationChannels;
use OCA\Portaliq\Service\Notifications\PushDeliveryService;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The push channel: nothing is sent to a resident without a device, a
 * transport that throws or refuses is logged as `failed`, and without a
 * reader no device is ever found.
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
 */
#[CoversClass(NotificationChannels::class)]
class NotificationChannelsTest extends TestCase {

	/**
	 * A resident without a registered device gets no push and nothing to log.
	 *
	 * @return void
	 */
	public function testAResidentWithoutADeviceGetsNoPush(): void {
		$push = $this->push();
		$push->expects($this->never())->method('deliver');

		$channels = new NotificationChannels($push, $this->reader(devices: []));

		$this->assertNull($channels->push(subjectRef: 'resident-1', title: 'Title', body: 'Body'));
	}//end testAResidentWithoutADeviceGetsNoPush()

	/**
	 * A transport that throws is logged as failed, not sent.
	 *
	 * @return void
	 */
	public function testAThrowingTransportIsLoggedAsFailed(): void {
		$push = $this->push();
		$push->expects($this->once())->method('deliver')
			->with('resident-1', 'Title', 'Body')
			->willThrowException(new RuntimeException('push gateway down'));

		$channels = new NotificationChannels($push, $this->reader(devices: [['endpoint' => 'https://push.example/1']]));

		$this->assertSame('failed', $channels->push(subjectRef: 'resident-1', title: 'Title', body: 'Body'));
	}//end testAThrowingTransportIsLoggedAsFailed()

	/**
	 * A delivered push is `sent`; a refused one is `failed`.
	 *
	 * @return void
	 */
	public function testADeliveredPushIsSentAndARefusedOneFailed(): void {
		$push = $this->push();
		$push->method('deliver')->willReturnOnConsecutiveCalls(true, false);

		$channels = new NotificationChannels($push, $this->reader(devices: [['endpoint' => 'https://push.example/1']]));

		$this->assertSame('sent', $channels->push(subjectRef: 'resident-1', title: 'T', body: 'B'));
		$this->assertSame('failed', $channels->push(subjectRef: 'resident-1', title: 'T', body: 'B'));
	}//end testADeliveredPushIsSentAndARefusedOneFailed()

	/**
	 * Without a reader no device is ever found and no push is sent.
	 *
	 * @return void
	 */
	public function testWithoutAReaderThereIsNoDevice(): void {
		$channels = new NotificationChannels();

		$this->assertFalse($channels->hasDevice(subjectRef: 'resident-1'));
		$this->assertNull($channels->push(subjectRef: 'resident-1', title: 'T', body: 'B'));
	}//end testWithoutAReaderThereIsNoDevice()

	/**
	 * A push service double.
	 *
	 * @return PushDeliveryService
	 */
	private function push(): PushDeliveryService {
		return $this->getMockBuilder(PushDeliveryService::class)
			->disableOriginalConstructor()
			->onlyMethods(['deliver'])
			->getMock();
	}//end push()

	/**
	 * A reader answering the resident's push subscriptions.
	 *
	 * @param array<int, array<string, mixed>> $devices The stored subscriptions.
	 *
	 * @return ScopedCollectionReaderInterface
	 */
	private function reader(array $devices): ScopedCollectionReaderInterface {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef) use ($devices): array {
				$this->assertSame('pushSubscription', $schema);
				$this->assertSame('resident-1', $subjectRef);
				return $devices;
			}
		);

		return $reader;
	}//end reader()
}//end class
