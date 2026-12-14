<?php

/**
 * Portaliq AccountProvision command.
 *
 * `occ portaliq:account:provision` writes the active portal account of a
 * Nextcloud user on a portal that offers the Nextcloud way in, so a client an
 * operator vouches for can sign in the first time without a registration group.
 *
 * @category Command
 * @package  OCA\Portaliq\Command
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/operator-provisions-a-portal-account/specs/portal-nextcloud-account-login/spec.md#requirement-an-operator-may-provision-the-account-of-a-nextcloud-user-req-ncl-009
 */

declare(strict_types=1);

namespace OCA\Portaliq\Command;

use OCA\Portaliq\Kernel\Contracts\NextcloudAccountProvisionerInterface;
use OCP\IUserManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Provision a portal account for a Nextcloud user, from the command line.
 *
 * The account is written through the same provisioner an app uses (active,
 * `subjectRef` the user id, the portal's organisation), recorded as
 * provisioned by `occ`. The address is the one given with `--email`, else the
 * user's Nextcloud address. It is stored verified only with
 * `--verified-email`: the operator then vouches that the address belongs to
 * this person, which is what links the account to the client's contact. The
 * user's own Nextcloud address is never taken as proof by itself.
 *
 * @spec openspec/changes/operator-provisions-a-portal-account/specs/portal-nextcloud-account-login/spec.md#requirement-an-operator-may-provision-the-account-of-a-nextcloud-user-req-ncl-009
 */
class AccountProvision extends Command {
	/**
	 * Who the account is recorded as provisioned by.
	 */
	public const PROVISIONED_BY = 'occ';

	/**
	 * Constructor.
	 *
	 * @param NextcloudAccountProvisionerInterface $provisioner Writes the account.
	 * @param IUserManager                         $users       Finds the Nextcloud user.
	 */
	public function __construct(
		private readonly NextcloudAccountProvisionerInterface $provisioner,
		private readonly IUserManager $users,
	) {
		parent::__construct();
	}//end __construct()

	/**
	 * Declare the command's name and options.
	 *
	 * @return void
	 */
	protected function configure(): void {
		$this->setName(name: 'portaliq:account:provision');
		$this->setDescription(description: 'Give a Nextcloud user an active portal account on a portal that offers the Nextcloud way in');
		$this->addOption(name: 'portal', mode: InputOption::VALUE_REQUIRED, description: 'The portal slug, for example mijn-conduction');
		$this->addOption(name: 'uid', mode: InputOption::VALUE_REQUIRED, description: 'The Nextcloud user id; it becomes the account\'s subjectRef');
		$this->addOption(name: 'audience', mode: InputOption::VALUE_REQUIRED, description: 'The account\'s audience', default: 'client');
		$this->addOption(name: 'email', mode: InputOption::VALUE_REQUIRED, description: 'The address to store; the user\'s Nextcloud address when left out');
		$this->addOption(
			name: 'verified-email',
			mode: InputOption::VALUE_NONE,
			description: 'Store the address as verified: you checked that it belongs to this person'
		);
	}//end configure()

	/**
	 * Provision the account and report the outcome.
	 *
	 * @param InputInterface  $input  The options.
	 * @param OutputInterface $output Where the outcome is written.
	 *
	 * @return int 0 when the account exists afterwards, 1 on a refusal.
	 */
	protected function execute(InputInterface $input, OutputInterface $output): int {
		$uid    = trim((string)$input->getOption('uid'));
		$portal = trim((string)$input->getOption('portal'));
		$user   = $this->users->get($uid);
		if ($uid === '' || $portal === '' || $user === null) {
			$output->writeln('<error>Refused: name an existing Nextcloud user with --uid and a portal with --portal</error>');
			return 1;
		}

		$email = trim((string)$input->getOption('email'));
		if ($email === '') {
			$email = trim((string)($user->getEMailAddress() ?? ''));
		}

		$result = $this->provisioner->provision(
			appId: self::PROVISIONED_BY,
			uid: $uid,
			portal: $portal,
			audience: trim((string)$input->getOption('audience')),
			organisation: '',
			email: $email,
			displayName: $user->getDisplayName(),
			verifiedEmail: $input->getOption('verified-email') === true
		);

		if (is_string($result) === true) {
			$output->writeln(sprintf('<error>Refused: %s</error>', $result));
			return 1;
		}

		$what = 'already existed';
		if ($result['isNew'] === true) {
			$what = 'created';
		}

		$output->writeln(sprintf('Portal account %s on %s: %s (%s)', $result['subjectRef'], $portal, $what, $result['status']));
		return 0;
	}//end execute()
}//end class
