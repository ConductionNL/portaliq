<?php

declare(strict_types=1);

/**
 * Tests for occ portaliq:account:provision.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Command
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 */

namespace OCA\Portaliq\Tests\Unit\Command;

use OCA\Portaliq\Command\AccountProvision;
use OCA\Portaliq\Kernel\Contracts\NextcloudAccountProvisionerInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\ClientTeamAccounts;
use OCP\IUser;
use OCP\IUserManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * The command carries the operator's word to the provisioner, and nothing more.
 */
class AccountProvisionTest extends TestCase {

	/**
	 * The provisioner double.
	 *
	 * @var NextcloudAccountProvisionerInterface&MockObject
	 */
	private NextcloudAccountProvisionerInterface $provisioner;

	/**
	 * Set up the doubles.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->provisioner = $this->createMock(NextcloudAccountProvisionerInterface::class);
	}//end setUp()

	/**
	 * Run the command.
	 *
	 * @param array<string, mixed> $input The arguments and options.
	 *
	 * @return array{0: int, 1: string} The exit code and the output.
	 */
	private function runCommand(array $input, ?ClientTeamAccounts $team=null, ?PortalAccountServiceInterface $accounts=null): array {
		$user = $this->createMock(IUser::class);
		$user->method('getDisplayName')->willReturn('Fatima El Idrissi');
		$users = $this->createMock(IUserManager::class);
		$users->method('get')->willReturn($user);

		$output = new BufferedOutput();
		$code = (new AccountProvision($this->provisioner, $users, $team, $accounts))->run(new ArrayInput($input), $output);

		return [$code, $output->fetch()];
	}//end runCommand()

	/**
	 * A vouched-for address reaches the provisioner verified, under the user id, as a client.
	 *
	 * @return void
	 */
	public function testAVouchedAddressIsProvisionedVerified(): void {
		$this->provisioner->expects($this->once())
			->method('provision')
			->with(
				'occ',
				'fatima.elidrissi',
				'mijn-conduction',
				'client',
				'',
				'f.elidrissi@zuiddrecht.example',
				'Fatima El Idrissi',
				true
			)
			->willReturn(['subjectRef' => 'fatima.elidrissi', 'status' => 'active', 'isNew' => true]);

		[$code, $text] = $this->runCommand(
			[
				'portal'           => 'mijn-conduction',
				'uid'              => 'fatima.elidrissi',
				'--email'          => 'f.elidrissi@zuiddrecht.example',
				'--verified-email' => true,
			]
		);

		$this->assertSame(0, $code);
		$this->assertStringContainsString('with a verified address', $text);
	}//end testAVouchedAddressIsProvisionedVerified()

	/**
	 * Without the flag the address is written unverified.
	 *
	 * @return void
	 */
	public function testWithoutTheFlagTheAddressIsNotVerified(): void {
		$this->provisioner->expects($this->once())
			->method('provision')
			->with('occ', 'bram.koster', 'mijn-conduction', 'client', '', 'b@example.org', 'Fatima El Idrissi', false)
			->willReturn(['subjectRef' => 'bram.koster', 'status' => 'active', 'isNew' => true]);

		[$code] = $this->runCommand(['portal' => 'mijn-conduction', 'uid' => 'bram.koster', '--email' => 'b@example.org']);

		$this->assertSame(0, $code);
	}//end testWithoutTheFlagTheAddressIsNotVerified()

	/**
	 * Vouching for no address is refused before anything is written: the
	 * user's own Nextcloud address is never taken as verified.
	 *
	 * @return void
	 */
	public function testVouchingWithoutAnAddressIsRefused(): void {
		$this->provisioner->expects($this->never())->method('provision');

		[$code, $text] = $this->runCommand(['portal' => 'mijn-conduction', 'uid' => 'fatima.elidrissi', '--verified-email' => true]);

		$this->assertSame(1, $code);
		$this->assertStringContainsString('--verified-email needs --email', $text);
	}//end testVouchingWithoutAnAddressIsRefused()

	/**
	 * A repeat says nothing changed and still exits 0, so a seed can run twice.
	 *
	 * @return void
	 */
	public function testARepeatChangesNothing(): void {
		$this->provisioner->method('provision')
			->willReturn(['subjectRef' => 'fatima.elidrissi', 'status' => 'active', 'isNew' => false]);

		[$code, $text] = $this->runCommand(['portal' => 'mijn-conduction', 'uid' => 'fatima.elidrissi']);

		$this->assertSame(0, $code);
		$this->assertStringContainsString('Nothing was changed', $text);
	}//end testARepeatChangesNothing()

	/**
	 * A refusal of the provisioner is said in words and exits 1.
	 *
	 * @return void
	 */
	public function testARefusalExitsOne(): void {
		$this->provisioner->method('provision')->willReturn('mode_not_offered');

		[$code, $text] = $this->runCommand(['portal' => 'mijn-conduction', 'uid' => 'fatima.elidrissi', '--audience' => 'business']);

		$this->assertSame(1, $code);
		$this->assertStringContainsString('does not offer sign-in with a Nextcloud account', $text);
	}//end testARefusalExitsOne()

	/**
	 * With --client-role=administrator the provisioned account is appointed
	 * its client's administrator, read back by the provisioner's subject.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/provision-client-administrator/specs/portal-nextcloud-account-login/spec.md#scenario-the-operator-appoints-the-first-client-administrator
	 */
	public function testTheOperatorAppointsTheFirstClientAdministrator(): void {
		$this->provisioner->method('provision')
			->willReturn(['subjectRef' => 'fatima.elidrissi', 'status' => 'active', 'isNew' => true]);
		$stored   = ['id' => 'acc-1', 'subjectRef' => 'fatima.elidrissi', 'clientRole' => 'member'];
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->expects($this->once())->method('findBySubjectRef')->with('fatima.elidrissi')->willReturn($stored);
		$team = $this->createMock(ClientTeamAccounts::class);
		$team->expects($this->once())->method('setRole')->with($stored, 'administrator')->willReturn(true);

		[$code, $text] = $this->runCommand(['portal' => 'mijn-commonground', 'uid' => 'fatima.elidrissi', '--client-role' => 'administrator'], $team, $accounts);

		$this->assertSame(0, $code);
		$this->assertStringContainsString('"fatima.elidrissi" is now a client administrator.', $text);
	}//end testTheOperatorAppointsTheFirstClientAdministrator()

	/**
	 * A role that could not be written exits 1 and says so.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/provision-client-administrator/specs/portal-nextcloud-account-login/spec.md#scenario-the-operator-appoints-the-first-client-administrator
	 */
	public function testARoleThatIsNotWrittenExitsOne(): void {
		$this->provisioner->method('provision')
			->willReturn(['subjectRef' => 'fatima.elidrissi', 'status' => 'active', 'isNew' => false]);
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->method('findBySubjectRef')->willReturn(null);
		$team = $this->createMock(ClientTeamAccounts::class);
		$team->expects($this->never())->method('setRole');

		[$code, $text] = $this->runCommand(['portal' => 'mijn-commonground', 'uid' => 'fatima.elidrissi', '--client-role' => 'administrator'], $team, $accounts);

		$this->assertSame(1, $code);
		$this->assertStringContainsString('client role could not be written', $text);
	}//end testARoleThatIsNotWrittenExitsOne()

	/**
	 * A role other than administrator or member is refused before anything is provisioned.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/provision-client-administrator/specs/portal-nextcloud-account-login/spec.md#scenario-a-role-that-is-not-a-client-role-is-refused
	 */
	public function testARoleThatIsNotAClientRoleIsRefused(): void {
		$this->provisioner->expects($this->never())->method('provision');
		$team = $this->createMock(ClientTeamAccounts::class);
		$team->expects($this->never())->method('setRole');

		[$code, $text] = $this->runCommand(['portal' => 'mijn-commonground', 'uid' => 'fatima.elidrissi', '--client-role' => 'owner'], $team);

		$this->assertSame(1, $code);
		$this->assertStringContainsString('--client-role is administrator or member.', $text);
	}//end testARoleThatIsNotAClientRoleIsRefused()

	/**
	 * Without --client-role the stored role is not touched.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/provision-client-administrator/specs/portal-nextcloud-account-login/spec.md#scenario-without-the-option-the-role-is-untouched
	 */
	public function testWithoutTheOptionTheRoleIsUntouched(): void {
		$this->provisioner->method('provision')
			->willReturn(['subjectRef' => 'fatima.elidrissi', 'status' => 'active', 'isNew' => false]);
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->expects($this->never())->method('findBySubjectRef');
		$team = $this->createMock(ClientTeamAccounts::class);
		$team->expects($this->never())->method('setRole');

		[$code] = $this->runCommand(['portal' => 'mijn-commonground', 'uid' => 'fatima.elidrissi'], $team, $accounts);

		$this->assertSame(0, $code);
	}//end testWithoutTheOptionTheRoleIsUntouched()
}//end class
