<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Kernel\Contracts\PortalIdentityMailerInterface;
use OCA\Portaliq\Kernel\Contracts\WaitingAccountInvitationInterface;
use OCA\Portaliq\Service\ClientSubscriptionSeats;
use OCA\Portaliq\Service\ClientTeamInviteMail;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;

/**
 * The seat limit a client may fill, and whether anything names one.
 */
final class ClientTeamInviteMailTest extends TestCase {
	/**
	 * @param int|null           $contracted The seats the subscriptions cover.
	 * @param array<string, int> $settings   The stored app settings by key.
	 */
	private function mail(?int $contracted, array $settings): ClientTeamInviteMail {
		$seats = $this->createMock(ClientSubscriptionSeats::class);
		$seats->method('contractedSeats')->willReturn($contracted);
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueInt')->willReturnCallback(
			static fn (string $app, string $key, int $default): int => ($settings[$key] ?? $default)
		);

		return new ClientTeamInviteMail(
			$this->createMock(WaitingAccountInvitationInterface::class),
			$this->createMock(PortalIdentityMailerInterface::class),
			$config,
			$seats
		);
	}

	public function testNothingNamingALimitIsUnknownForThePageAndNoSeatForAnInvitation(): void {
		$mail = $this->mail(contracted: null, settings: []);

		$this->assertNull($mail->knownSeatLimit(clientOrganisation: 'acme'));
		$this->assertSame(0, $mail->seatLimit(clientOrganisation: 'acme'));
	}

	public function testTheSubscriptionsSeatsComeFirst(): void {
		$mail = $this->mail(contracted: 4, settings: ['clientSeatLimit.acme' => 9, 'clientSeatLimit' => 7]);

		$this->assertSame(4, $mail->knownSeatLimit(clientOrganisation: 'acme', account: ['subjectRef' => 'a1', 'organisation' => 't1']));
		$this->assertSame(4, $mail->seatLimit(clientOrganisation: 'acme', account: ['subjectRef' => 'a1', 'organisation' => 't1']));
	}

	public function testTheOrganisationsOwnSettingComesBeforeTheSharedOne(): void {
		$mail = $this->mail(contracted: null, settings: ['clientSeatLimit.acme' => 3, 'clientSeatLimit' => 7]);

		$this->assertSame(3, $mail->knownSeatLimit(clientOrganisation: 'acme'));
		$this->assertSame(7, $mail->knownSeatLimit(clientOrganisation: 'other'));
	}

	public function testAStoredZeroIsAKnownLimitOfNoSeats(): void {
		$mail = $this->mail(contracted: null, settings: ['clientSeatLimit' => 0]);

		$this->assertSame(0, $mail->knownSeatLimit(clientOrganisation: 'acme'));
		$this->assertSame(0, $mail->seatLimit(clientOrganisation: 'acme'));
	}
}
