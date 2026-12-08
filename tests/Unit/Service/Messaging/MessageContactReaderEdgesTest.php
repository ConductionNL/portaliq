<?php

/**
 * Unit tests for MessageContactReader's refusals and failures
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Messaging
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
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-a-resident-may-start-a-conversation-only-with-a-contact-of-their-own-record
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Messaging;

use OCA\Portaliq\Contribution\MessageContactsKeys;
use OCA\Portaliq\Contribution\TimelineProviderMethod;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalProviderLocatorInterface;
use OCA\Portaliq\Service\Messaging\MessageContactReader;
use OCA\Portaliq\Service\PortalObjectReader;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * A failed lookup, an unnamed row, a missing or failing provider and a
 * non-list answer all name nobody.
 *
 * @covers \OCA\Portaliq\Service\Messaging\MessageContactReader
 * @uses   \OCA\Portaliq\Contribution\MessageContactsKeys
 * @uses   \OCA\Portaliq\Contribution\TimelineProviderMethod
 * @uses   \OCA\Portaliq\Kernel\Support\SessionTrust
 *
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-a-resident-may-start-a-conversation-only-with-a-contact-of-their-own-record
 */
class MessageContactReaderEdgesTest extends TestCase {

	private const SUBJECT = ['subjectRef' => 'fatima', 'audience' => 'parent', 'trust' => 'substantial'];

	/**
	 * The logger.
	 *
	 * @var LoggerInterface&MockObject
	 */
	private LoggerInterface $logger;

	/**
	 * Build the logger.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->logger = $this->createMock(LoggerInterface::class);
	}//end setUp()

	/**
	 * A reader over one declaring collection.
	 *
	 * @param object|null $provider The app's provider.
	 * @param array       $rows     The owned rows.
	 * @param array|null  $record   The single read.
	 * @param bool        $fails    Whether the registry lookup throws.
	 *
	 * @return MessageContactReader
	 */
	private function reader(?object $provider, array $rows=[], ?array $record=null, bool $fails=false): MessageContactReader {
		$registry = $this->createMock(PortalContributionRegistryInterface::class);
		if ($fails === true) {
			$registry->method('aggregateFor')->willThrowException(new RuntimeException('registry down'));
		} else {
			$registry->method('aggregateFor')->willReturn([
				'contributions' => [[
					'app'         => 'learniq',
					'collections' => [[
						'id'       => 'enrolments',
						'contacts' => ['provider' => 'contactsFor', 'composeLabel' => 'Write'],
					]],
				]],
			]);
		}

		$objects = $this->createMock(PortalObjectReader::class);
		$objects->method('readCollection')->willReturn($rows);
		$objects->method('readObject')->willReturn($record);
		$locator = $this->createMock(PortalProviderLocatorInterface::class);
		$locator->method('locate')->willReturn($provider);

		return new MessageContactReader($registry, $objects, $locator, $this->logger, new MessageContactsKeys(), new TimelineProviderMethod());
	}//end reader()

	/**
	 * A provider answering the given value, or throwing.
	 *
	 * @param mixed $answer The answer, or a Throwable to throw.
	 *
	 * @return object
	 */
	private static function provider(mixed $answer): object {
		return new class($answer) {
			/**
			 * Constructor.
			 *
			 * @param mixed $answer The answer.
			 */
			public function __construct(private mixed $answer) {
			}

			/**
			 * The contacts of a record.
			 *
			 * @param string $id The record.
			 *
			 * @return mixed
			 */
			public function contactsFor(string $id): mixed {
				if ($this->answer instanceof \Throwable) {
					throw $this->answer;
				}

				return $this->answer;
			}
		};
	}//end provider()

	/**
	 * A failed registry lookup is logged and names nobody.
	 *
	 * @return void
	 */
	public function testAFailedLookupNamesNobody(): void {
		$this->logger->expects($this->once())->method('warning')
			->with('Portaliq: message contacts lookup failed', ['reason' => 'registry down']);

		$this->assertSame(
			['composeLabel' => '', 'composeHint' => '', 'contacts' => []],
			$this->reader(provider: null, fails: true)->contactsFor(self::SUBJECT)
		);
	}//end testAFailedLookupNamesNobody()

	/**
	 * Without both refs nothing is asked.
	 *
	 * @return void
	 */
	public function testAConversationNeedsBothRefs(): void {
		$reader = $this->reader(provider: self::provider([['staffRef' => 's1', 'name' => 'N']]), record: ['id' => 'r1']);
		$this->assertNull($reader->contactFor(self::SUBJECT, '', 'r1'));
		$this->assertNull($reader->contactFor(self::SUBJECT, 's1', ''));
	}//end testAConversationNeedsBothRefs()

	/**
	 * A row is named by id, uuid or @self id; one without an identity is skipped.
	 *
	 * @return void
	 */
	public function testRowsAreNamedByTheirIdentity(): void {
		$rows   = [['title' => 'nameless'], ['uuid' => 'u1'], ['@self' => ['id' => 'self-1']]];
		$result = $this->reader(provider: self::provider([['staffRef' => 's1', 'name' => 'Daan']]), rows: $rows)->contactsFor(self::SUBJECT);
		$this->assertSame('Write', $result['composeLabel']);
		$this->assertSame(['u1', 'self-1'], array_column($result['contacts'], 'recordRef'));
		$this->assertSame(['s1', 's1'], array_column($result['contacts'], 'staffRef'));
	}//end testRowsAreNamedByTheirIdentity()

	/**
	 * No provider, a non-list answer or a failing provider name nobody.
	 *
	 * @return void
	 */
	public function testAMissingOrFailingProviderNamesNobody(): void {
		$rows = [['id' => 'r1']];
		$this->assertSame([], $this->reader(provider: null, rows: $rows)->contactsFor(self::SUBJECT)['contacts']);
		$this->assertSame([], $this->reader(provider: self::provider('not a list'), rows: $rows)->contactsFor(self::SUBJECT)['contacts']);

		$this->logger->expects($this->once())->method('warning')->with(
			'Portaliq: message contacts provider failed',
			['app' => 'learniq', 'method' => 'contactsFor', 'reason' => 'provider down']
		);
		$failing = $this->reader(provider: self::provider(new RuntimeException('provider down')), rows: $rows, record: ['id' => 'r1']);
		$this->assertSame([], $failing->contactsFor(self::SUBJECT)['contacts']);
	}//end testAMissingOrFailingProviderNamesNobody()

	/**
	 * A record named but the person not: null.
	 *
	 * @return void
	 */
	public function testAPersonTheAppDoesNotNameIsRefused(): void {
		$reader = $this->reader(provider: self::provider([['staffRef' => 's1', 'name' => 'Daan']]), record: ['id' => 'r1']);
		$this->assertNull($reader->contactFor(self::SUBJECT, 's2', 'r1'));
		$this->assertSame('s1', $reader->contactFor(self::SUBJECT, 's1', 'r1')['staffRef']);
		$this->assertSame('', $reader->contactFor(self::SUBJECT, 's1', 'r1')['recordLink']);
	}//end testAPersonTheAppDoesNotNameIsRefused()
}//end class
