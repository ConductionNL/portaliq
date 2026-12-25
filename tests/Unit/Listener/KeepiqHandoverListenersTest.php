<?php

/**
 * Tests for ClientContactsListener and HandoverNoticeListener
 * (client-organisation-users; keepiq client-organisation-scope and
 * portal-handover).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Listener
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

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\Keepiq\Event\Handover\ClientContactsRequestedEvent;
use OCA\Keepiq\Event\Handover\PortalHandoverNoticeEvent;
use OCA\Portaliq\Kernel\Contracts\NotificationDispatchServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Listener\ClientContactsListener;
use OCA\Portaliq\Listener\HandoverNoticeListener;
use OCA\Portaliq\Service\Identity\PortalAccountsByClaim;
use OCP\EventDispatcher\Event;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

class KeepiqHandoverListenersTest extends TestCase {

	private const FATIMA = ['subjectRef' => 'fatima', 'displayName' => 'Fatima el Idrissi', 'clientRole' => 'administrator', 'lastLoginAt' => '2026-12-11T09:12:00+01:00'];

	private const BRAM = ['subjectRef' => 'bram', 'displayName' => 'Bram Kok', 'clientRole' => 'reader'];

	public function testTheClientsAccountsAnswerWithTheirRole(): void {
		$event = new ClientContactsRequestedEvent(clientId: 'client-zuiddrecht');
		(new ClientContactsListener(accounts: $this->accountsOfClient(), logger: new NullLogger()))->handle(event: $event);

		$this->assertSame(
			expected: [
				['subjectRef' => 'fatima', 'name' => 'Fatima el Idrissi', 'role' => 'administrator', 'isAdministrator' => true, 'lastActive' => '2026-12-11T09:12:00+01:00'],
				['subjectRef' => 'bram', 'name' => 'Bram Kok', 'role' => 'member', 'isAdministrator' => false, 'lastActive' => null],
			],
			actual: $event->contacts
		);
	}//end testTheClientsAccountsAnswerWithTheirRole()

	public function testTheAnswerNarrowsToTheSubjectsAsked(): void {
		$event = new ClientContactsRequestedEvent(clientId: 'client-zuiddrecht', subjectRefs: ['bram']);
		(new ClientContactsListener(accounts: $this->accountsOfClient(), logger: new NullLogger()))->handle(event: $event);

		$this->assertSame(expected: ['bram'], actual: array_column($event->contacts, 'subjectRef'));
	}//end testTheAnswerNarrowsToTheSubjectsAsked()

	public function testAnotherEventOrNoClientIsLeftAlone(): void {
		$accounts = $this->createMock(PortalAccountsByClaim::class);
		$accounts->expects($this->never())->method('find');
		$listener = new ClientContactsListener(accounts: $accounts, logger: new NullLogger());

		$listener->handle(event: new Event());
		$empty = new ClientContactsRequestedEvent(clientId: '');
		$listener->handle(event: $empty);
		$this->assertSame(expected: [], actual: $empty->contacts);
	}//end testAnotherEventOrNoClientIsLeftAlone()

	public function testAHandoverNoticeReachesOnlyRecipientsOfThatClient(): void {
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->method('findBySubjectRef')->willReturnCallback(static fn (string $ref): ?array => [
			'fatima'   => ['subjectRef' => 'fatima', 'organisation' => 'conduction', 'audience' => 'client', 'claims' => ['pipelinq' => ['clientOrganisation' => 'client-zuiddrecht']]],
			'other'    => ['subjectRef' => 'other', 'organisation' => 'conduction', 'audience' => 'client', 'claims' => ['pipelinq' => ['clientOrganisation' => 'client-noorderwaard']]],
			'inactive' => ['subjectRef' => 'inactive', 'status' => 'void', 'claims' => ['pipelinq' => ['clientOrganisation' => 'client-zuiddrecht']]],
		][$ref] ?? null);
		$sent    = [];
		$notices = $this->createMock(NotificationDispatchServiceInterface::class);
		$notices->method('dispatch')->willReturnCallback(static function (string $ruleKey, string $appId, array $subject, array $record = []) use (&$sent): void {
			$sent[] = [$ruleKey, $appId, $subject, $record];
		});

		(new HandoverNoticeListener(accounts: $accounts, notices: $notices))->handle(
			event: new PortalHandoverNoticeEvent(kind: 'waiting', clientId: 'client-zuiddrecht', recipients: ['fatima', 'other', 'inactive', 'unknown', 'fatima'])
		);

		$this->assertSame(
			expected: [['handover.waiting', 'keepiq', ['subjectRef' => 'fatima', 'organisation' => 'conduction', 'audience' => 'client'], []]],
			actual: $sent
		);
	}//end testAHandoverNoticeReachesOnlyRecipientsOfThatClient()

	public function testAFailingAccountReadIsLoggedAndTheAnswerStaysEmpty(): void {
		$accounts = $this->createMock(PortalAccountsByClaim::class);
		$accounts->method('find')->willThrowException(new \RuntimeException('reader down'));
		$logger = $this->createMock(\Psr\Log\LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with('Portaliq could not answer the client contacts');
		$event = new ClientContactsRequestedEvent(clientId: 'client-zuiddrecht');

		(new ClientContactsListener(accounts: $accounts, logger: $logger))->handle(event: $event);

		$this->assertSame(expected: [], actual: $event->contacts);
	}//end testAFailingAccountReadIsLoggedAndTheAnswerStaysEmpty()

	public function testAnUnknownKindSendsNothing(): void {
		$notices = $this->createMock(NotificationDispatchServiceInterface::class);
		$notices->expects($this->never())->method('dispatch');

		(new HandoverNoticeListener(accounts: $this->createMock(PortalAccountServiceInterface::class), notices: $notices))->handle(
			event: new PortalHandoverNoticeEvent(kind: 'value', clientId: 'client-zuiddrecht', recipients: ['fatima'])
		);
	}//end testAnUnknownKindSendsNothing()

	private function accountsOfClient(): PortalAccountsByClaim {
		$accounts = $this->createMock(PortalAccountsByClaim::class);
		$accounts->method('find')->willReturnCallback(function (string $appId, string $claim, string $value): array {
			$this->assertSame(expected: ['pipelinq', 'clientOrganisation', 'client-zuiddrecht'], actual: [$appId, $claim, $value]);
			return [self::FATIMA, self::BRAM, ['displayName' => 'No ref']];
		});

		return $accounts;
	}//end accountsOfClient()
}//end class
