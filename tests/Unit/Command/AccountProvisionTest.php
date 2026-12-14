<?php

/**
 * Tests for `occ portaliq:account:provision`.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Command
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/operator-provisions-a-portal-account/specs/portal-nextcloud-account-login/spec.md#requirement-an-operator-may-provision-the-account-of-a-nextcloud-user-req-ncl-009
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Command;

use OCA\Portaliq\Command\AccountProvision;
use OCA\Portaliq\Kernel\Contracts\NextcloudAccountProvisionerInterface;
use OCP\IUser;
use OCP\IUserManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * The command passes the operator's ask to the provisioner and reports its answer.
 *
 * @spec openspec/changes/operator-provisions-a-portal-account/specs/portal-nextcloud-account-login/spec.md#requirement-an-operator-may-provision-the-account-of-a-nextcloud-user-req-ncl-009
 */
class AccountProvisionTest extends TestCase {
	/**
	 * What the provisioner was asked, per call.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $asks = [];

	/**
	 * Run the command.
	 *
	 * @param array<string, mixed> $options The options.
	 * @param array|string         $answer  What the provisioner answers.
	 * @param bool                 $known   Whether the Nextcloud user exists.
	 *
	 * @return array{0: int, 1: string} The exit code and the output.
	 */
	private function runCommand(array $options, array|string $answer = ['subjectRef' => 'fatima', 'status' => 'active', 'isNew' => true], bool $known = true): array {
		$provisioner = new class ($this->asks, $answer) implements NextcloudAccountProvisionerInterface {
			/**
			 * Constructor.
			 *
			 * @param array        $asks   Where the asks are recorded.
			 * @param array|string $answer The answer.
			 */
			public function __construct(private array &$asks, private readonly array|string $answer) {
			}//end __construct()

			/**
			 * Record the ask and answer.
			 *
			 * @return array|string
			 */
			public function provision(
				string $appId,
				string $uid,
				string $portal,
				string $audience,
				string $organisation,
				string $email = '',
				string $displayName = '',
				bool $verifiedEmail = false,
			): array|string {
				$this->asks[] = compact('appId', 'uid', 'portal', 'audience', 'organisation', 'email', 'displayName', 'verifiedEmail');
				return $this->answer;
			}//end provision()
		};

		$user = $this->createMock(IUser::class);
		$user->method('getEMailAddress')->willReturn('f.elidrissi@zuiddrecht.example');
		$user->method('getDisplayName')->willReturn('Fatima El Idrissi');
		$users = $this->createMock(IUserManager::class);
		$users->method('get')->willReturn($known === true ? $user : null);

		$output = new BufferedOutput();
		$code   = (new AccountProvision($provisioner, $users))->run(new ArrayInput($options), $output);

		return [$code, $output->fetch()];
	}//end runCommand()

	/**
	 * With --verified-email the user's address is passed as verified, as a client of the portal.
	 *
	 * @return void
	 */
	public function testAVouchedClientIsProvisioned(): void {
		[$code, $text] = $this->runCommand(['--portal' => 'mijn-conduction', '--uid' => 'fatima', '--verified-email' => true]);

		$this->assertSame(0, $code);
		$this->assertStringContainsString('created', $text);
		$this->assertSame(
			[
				'appId' => 'occ',
				'uid' => 'fatima',
				'portal' => 'mijn-conduction',
				'audience' => 'client',
				'organisation' => '',
				'email' => 'f.elidrissi@zuiddrecht.example',
				'displayName' => 'Fatima El Idrissi',
				'verifiedEmail' => true,
			],
			$this->asks[0]
		);
	}//end testAVouchedClientIsProvisioned()

	/**
	 * Without the option the address stays unverified; --email and --audience are passed on.
	 *
	 * @return void
	 */
	public function testWithoutTheOptionTheAddressIsUnverified(): void {
		[$code] = $this->runCommand(['--portal' => 'mijn-conduction', '--uid' => 'fatima', '--email' => 'fatima@client.example', '--audience' => 'supplier']);

		$this->assertSame(0, $code);
		$this->assertFalse($this->asks[0]['verifiedEmail']);
		$this->assertSame('fatima@client.example', $this->asks[0]['email']);
		$this->assertSame('supplier', $this->asks[0]['audience']);
	}//end testWithoutTheOptionTheAddressIsUnverified()

	/**
	 * A refusal of the provisioner exits non-zero and names it.
	 *
	 * @return void
	 */
	public function testARefusalIsNamed(): void {
		[$code, $text] = $this->runCommand(['--portal' => 'mijn-conduction', '--uid' => 'fatima', '--verified-email' => true], 'conflict');

		$this->assertSame(1, $code);
		$this->assertStringContainsString('conflict', $text);
	}//end testARefusalIsNamed()

	/**
	 * An existing account is reported, not an error.
	 *
	 * @return void
	 */
	public function testAnExistingAccountSucceeds(): void {
		[$code, $text] = $this->runCommand(['--portal' => 'mijn-conduction', '--uid' => 'fatima'], ['subjectRef' => 'fatima', 'status' => 'active', 'isNew' => false]);

		$this->assertSame(0, $code);
		$this->assertStringContainsString('already existed', $text);
	}//end testAnExistingAccountSucceeds()

	/**
	 * An unknown user or a missing portal asks the provisioner nothing.
	 *
	 * @return void
	 */
	public function testAnUnknownUserOrMissingPortalIsRefused(): void {
		[$code] = $this->runCommand(['--portal' => 'mijn-conduction', '--uid' => 'nobody'], known: false);
		$this->assertSame(1, $code);

		[$code] = $this->runCommand(['--uid' => 'fatima']);
		$this->assertSame(1, $code);

		$this->assertSame([], $this->asks);
	}//end testAnUnknownUserOrMissingPortalIsRefused()
}//end class
