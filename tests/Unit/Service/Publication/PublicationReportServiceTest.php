<?php

/**
 * PublicationReportService: the edges the controller tests do not reach.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Publication
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Publication;

use DateTime;
use OCA\Portaliq\Kernel\Contracts\PortalObjectWriterInterface;
use OCA\Portaliq\Service\Publication\PublicationReportService;
use OCA\Portaliq\Service\Publication\PublicationReportSwitch;
use OCA\Portaliq\Service\Publication\PublicPublicationRead;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\ICache;
use OCP\ICacheFactory;
use OCP\IGroupManager;
use OCP\IUserManager;
use OCP\Notification\IManager as INotificationManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * A refused store, an owner that names nobody, a failing notification and a
 * contact whose closing date cannot be read.
 */
#[CoversClass(PublicationReportService::class)]
#[UsesClass(PublicationReportSwitch::class)]
class PublicationReportServiceTest extends TestCase {
	private const PORTAL = [
		'slug'                        => 'zuiddrecht',
		'title'                       => 'Zuiddrecht',
		'publicationErrorReports'     => true,
		'publicationErrorReportOwner' => 'anna',
	];

	/**
	 * The service over doubles.
	 *
	 * @param PortalObjectWriterInterface|null $writer        The writer, or a default double.
	 * @param INotificationManager|null        $notifications The notification manager, or a default double.
	 * @param array<int, array<string, mixed>> $rows          The stored reports.
	 * @param LoggerInterface|null             $logger        The logger, or a default double.
	 *
	 * @return PublicationReportService
	 */
	private function service(
		?PortalObjectWriterInterface $writer = null,
		?INotificationManager $notifications = null,
		array $rows = [],
		?LoggerInterface $logger = null,
	): PublicationReportService {
		$publications = $this->createMock(PublicPublicationRead::class);
		$publications->method('read')->willReturn(['status' => PublicPublicationRead::FOUND, 'body' => ['id' => 'pub-1', 'title' => 'Besluit']]);

		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturn($rows);

		$users = $this->createMock(IUserManager::class);
		$users->method('userExists')->willReturnCallback(static fn (string $uid): bool => $uid === 'anna');

		$groups = $this->createMock(IGroupManager::class);
		$groups->method('get')->willReturn(null);
		$groups->method('isInGroup')->willReturn(false);

		$cache = $this->createMock(ICache::class);
		$cache->method('get')->willReturn(null);
		$caches = $this->createMock(ICacheFactory::class);
		$caches->method('createDistributed')->willReturn($cache);

		$time = $this->createMock(ITimeFactory::class);
		$time->method('getDateTime')->willReturnCallback(static fn (): DateTime => new DateTime('2026-10-02T10:00:00+00:00'));
		$time->method('getTime')->willReturn(1790000000);

		return new PublicationReportService(
			writer: ($writer ?? $this->createMock(PortalObjectWriterInterface::class)),
			reader: $reader,
			publications: $publications,
			users: $users,
			groups: $groups,
			notifications: ($notifications ?? $this->createMock(INotificationManager::class)),
			caches: $caches,
			time: $time,
			logger: ($logger ?? $this->createMock(LoggerInterface::class))
		);
	}//end service()

	/**
	 * A report the store refuses is a failure, and nobody is notified.
	 *
	 * @return void
	 */
	public function testARefusedStoreIsAFailure(): void {
		$writer = $this->createMock(PortalObjectWriterInterface::class);
		$writer->expects($this->once())->method('createAnonymousObject')->willReturn(null);
		$notifications = $this->createMock(INotificationManager::class);
		$notifications->expects($this->never())->method('notify');

		$this->assertSame(
			['outcome' => PublicationReportService::FAILED],
			$this->service(writer: $writer, notifications: $notifications)->submit(portal: self::PORTAL, input: ['description' => 'Fout', 'publication' => 'pub-1'])
		);
	}//end testARefusedStoreIsAFailure()

	/**
	 * A report stores only the declared fields, trimmed and cut to length, with
	 * the publication's title, the owner, status new and the receive time.
	 *
	 * @return void
	 */
	public function testAReportStoresOnlyTheDeclaredFields(): void {
		$stored = null;
		$writer = $this->createMock(PortalObjectWriterInterface::class);
		$writer->method('createAnonymousObject')->willReturnCallback(
			static function (string $register, string $schema, array $data) use (&$stored): array {
				$stored = $data;
				return $data;
			}
		);

		$result = $this->service(writer: $writer)->submit(
			portal: self::PORTAL,
			input: [
				'description'  => '  Het besluit mist een bijlage  ',
				'contactEmail' => ' jan@example.nl ',
				'publication'  => 'pub-1',
				'document'     => str_repeat('d', 300),
				'ipAddress'    => '203.0.113.9',
			]
		);

		$this->assertSame(expected: PublicationReportService::OK, actual: $result['outcome']);
		$this->assertSame(
			expected: [
				'portal'           => 'zuiddrecht',
				'publication'      => 'pub-1',
				'publicationTitle' => 'Besluit',
				'document'         => str_repeat('d', 255),
				'description'      => 'Het besluit mist een bijlage',
				'contactEmail'     => 'jan@example.nl',
				'reportOwner'      => 'anna',
				'status'           => 'new',
				'receivedAt'       => '2026-10-02T10:00:00+00:00',
			],
			actual: $stored
		);
	}//end testAReportStoresOnlyTheDeclaredFields()

	/**
	 * A description that is not text is no description.
	 *
	 * @return void
	 */
	public function testADescriptionThatIsNotTextIsInvalid(): void {
		$this->assertSame(
			['outcome' => PublicationReportService::INVALID],
			$this->service()->submit(portal: self::PORTAL, input: ['description' => ['Fout'], 'publication' => 'pub-1'])
		);
	}//end testADescriptionThatIsNotTextIsInvalid()

	/**
	 * A notification that fails is logged; the report still counts as received.
	 *
	 * @return void
	 */
	public function testAFailingNotificationDoesNotLoseTheReport(): void {
		$writer = $this->createMock(PortalObjectWriterInterface::class);
		$writer->method('createAnonymousObject')->willReturnCallback(static fn (string $register, string $schema, array $data): array => $data + ['id' => 'r-1']);
		$notifications = $this->createMock(INotificationManager::class);
		$notifications->method('createNotification')->willThrowException(new \RuntimeException('down'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')
			->with('Portaliq: an error report notification failed', ['exception' => 'down']);

		$result = $this->service(writer: $writer, notifications: $notifications, logger: $logger)
			->submit(portal: self::PORTAL, input: ['description' => 'Fout', 'publication' => 'pub-1']);

		$this->assertSame(PublicationReportService::OK, $result['outcome']);
		$this->assertSame('r-1', $result['report']['id']);
	}//end testAFailingNotificationDoesNotLoseTheReport()

	/**
	 * Without an owner, or with one that is no user and no group, nobody is
	 * notified and nobody owns the reports.
	 *
	 * @return void
	 */
	public function testAnOwnerThatNamesNobodyHasNoRecipients(): void {
		$service = $this->service();

		$this->assertSame([], $service->recipients(portal: ['publicationErrorReportOwner' => '  ']));
		$this->assertSame([], $service->recipients(portal: ['publicationErrorReportOwner' => 'ghosts']));
		$this->assertSame(['anna'], $service->recipients(portal: self::PORTAL));
		$this->assertFalse($service->isOwner(portal: ['publicationErrorReportOwner' => ''], userId: 'anna'));
		$this->assertFalse($service->isOwner(portal: self::PORTAL, userId: ''));
		$this->assertTrue($service->isOwner(portal: self::PORTAL, userId: 'anna'));
	}//end testAnOwnerThatNamesNobodyHasNoRecipients()

	/**
	 * A portal without a slug has no reports.
	 *
	 * @return void
	 */
	public function testAPortalWithoutASlugHasNoReports(): void {
		$service = $this->service(rows: [['id' => 'r-1', 'portal' => '']]);

		$this->assertSame([], $service->reportsOf(portal: ['slug' => '']));
	}//end testAPortalWithoutASlugHasNoReports()

	/**
	 * A closing date that cannot be read erases nothing; a readable old one does.
	 *
	 * @return void
	 */
	public function testAnUnreadableClosingDateErasesNothing(): void {
		$writer = $this->createMock(PortalObjectWriterInterface::class);
		$writer->expects($this->once())->method('updateObject')
			->with('portaliq', 'publicationErrorReport', 'portal', 'zuiddrecht', '', 'old', ['contactEmail' => ''])
			->willReturn(['id' => 'old']);
		$rows = [
			['id' => 'bad', 'portal' => 'zuiddrecht', 'contactEmail' => 'a@b.nl', 'status' => 'handled', 'closedAt' => 'not a date'],
			['id' => 'old', 'portal' => 'zuiddrecht', 'contactEmail' => 'a@b.nl', 'status' => 'handled', 'closedAt' => '2026-01-01T00:00:00+00:00'],
		];

		$this->assertSame(1, $this->service(writer: $writer, rows: $rows)->eraseExpiredContacts(portal: self::PORTAL));
	}//end testAnUnreadableClosingDateErasesNothing()
}//end class
