<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\ClientTeamAccounts;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalObjectWriter;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the client team account reads and writes.
 */
class ClientTeamAccountsTest extends TestCase {
	private PortalAccountService&MockObject $accounts;

	private PortalAccountLookup&MockObject $lookup;

	private PortalObjectWriter&MockObject $writer;

	private ClientTeamAccounts $roster;

	protected function setUp(): void {
		$this->accounts = $this->createMock(PortalAccountService::class);
		$this->lookup   = $this->createMock(PortalAccountLookup::class);
		$this->writer   = $this->createMock(PortalObjectWriter::class);
		$this->roster   = new ClientTeamAccounts($this->accounts, $this->lookup, $this->writer);
	}

	public function testTheTeamIsReadFromTheLookup(): void {
		$this->lookup->expects($this->once())->method('byClientOrganisation')->with('zuiddrecht', 'conduction')->willReturn([['subjectRef' => 'a1']]);
		$this->assertSame([['subjectRef' => 'a1']], $this->roster->team('zuiddrecht', 'conduction'));
	}

	public function testTheOpenInvitationsAreCountedByTheLookup(): void {
		$this->lookup->expects($this->once())->method('openInvitations')->with('zuiddrecht', 'conduction')->willReturn(3);
		$this->assertSame(3, $this->roster->openInvitations('zuiddrecht', 'conduction'));
	}

	public function testARoleAlreadyHeldIsNotWrittenAgain(): void {
		$this->writer->expects($this->never())->method('updateObject');
		$this->assertTrue($this->roster->setRole(['clientRole' => 'member'], 'whatever'));
	}

	public function testARowWithoutAnIdentifierRefusesTheRole(): void {
		$this->lookup->method('identifierOf')->willReturn(null);
		$this->writer->expects($this->never())->method('updateObject');
		$this->assertFalse($this->roster->setRole(['clientRole' => 'member'], 'administrator'));
	}

	public function testAnExistingAccountIsNotInvitedAgain(): void {
		$this->accounts->method('provision')->willReturn(['subjectRef' => 'n1', 'isNew' => false]);
		$this->writer->expects($this->never())->method('updateObject');
		$this->assertNull($this->roster->invite('a@b.nl', 'conduction', 'zuiddrecht', 'member', 'a1'));
	}

	public function testAnInvitedColleagueGetsTheRoleAndTheInviter(): void {
		$this->accounts->method('provision')->willReturn(['subjectRef' => 'n1', 'isNew' => true]);
		$this->accounts->method('findBySubjectRef')->willReturn(['subjectRef' => 'n1']);
		$this->lookup->method('identifierOf')->willReturn('uuid-1');
		$this->writer->expects($this->once())->method('updateObject')->with(
			$this->anything(),
			$this->anything(),
			'',
			'',
			'',
			'uuid-1',
			['clientOrganisation' => 'zuiddrecht', 'clientRole' => 'administrator', 'invitedBy' => 'a1']
		)->willReturn(['id' => 'uuid-1']);
		$this->assertSame('n1', $this->roster->invite('a@b.nl', 'conduction', 'zuiddrecht', 'administrator', 'a1'));
	}
}
