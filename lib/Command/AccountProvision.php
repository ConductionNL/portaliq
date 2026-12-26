<?php

/**
 * Portaliq Account Provision Command (client-portal-provisioned-accounts)
 *
 * `occ portaliq:account:provision <portal> <uid>` gives a Nextcloud user an
 * active portal account on a portal that offers the `nextcloud` sign-in mode,
 * before their first sign-in. A client portal admits nobody on their own say:
 * a Nextcloud user can change their own e-mail address, so that address proves
 * nothing, and a portal without a registration group lets nobody in. The
 * operator who runs this command is the proof: with `--verified-email` they
 * vouch for the address given in `--email`, so the client link can match it to
 * the client's contact person.
 *
 * @category Command
 * @package  OCA\Portaliq\Command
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
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Command;

use OCA\Portaliq\Kernel\Contracts\NextcloudAccountProvisionerInterface;
use OCP\IUserManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Provision the active portal account of a Nextcloud user.
 *
 * Exit codes: 0 the account exists (new or already there), 1 refused.
 *
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */
class AccountProvision extends Command {

	/**
	 * Recorded on the account as the provisioner.
	 */
	public const PROVISIONED_BY = 'occ';

	/**
	 * What the command says for each refusal of the provisioner.
	 *
	 * @var array<string, string>
	 */
	private const REFUSALS = [
		'refused'          => 'The portal, user and audience are all required.',
		'unknown_user'     => 'There is no Nextcloud user with this id.',
		'unknown_portal'   => 'There is no published portal with this slug.',
		'no_organisation'  => 'This portal belongs to no organisation, so it has no accounts.',
		'portal_mismatch'  => 'This portal belongs to another organisation.',
		'mode_not_offered' => 'This portal does not offer sign-in with a Nextcloud account.',
		'conflict'         => 'Another account already holds this user id or this address. Nothing was changed.',
		'not_active'       => 'This user has an account that is not active. A clerk closed it; nothing was changed.',
		'unavailable'      => 'OpenRegister is not available, so nothing was written.',
	];

	/**
	 * Constructor.
	 *
	 * @param NextcloudAccountProvisionerInterface $provisioner Writes the account.
	 * @param IUserManager                         $users       Reads the user's display name.
	 */
	public function __construct(
		private readonly NextcloudAccountProvisionerInterface $provisioner,
		private readonly IUserManager $users,
	) {
		parent::__construct();
	}//end __construct()

	/**
	 * Name and describe the command.
	 *
	 * @return void
	 */
	protected function configure(): void {
		$this->setName(name: 'portaliq:account:provision');
		$this->setDescription(description: 'Give a Nextcloud user an active account on a portal that offers sign-in with a Nextcloud account');
		$this->addArgument(name: 'portal', mode: InputArgument::REQUIRED, description: 'The portal slug, for example mijn-conduction');
		$this->addArgument(name: 'uid', mode: InputArgument::REQUIRED, description: 'The Nextcloud user id; it becomes the account\'s subject');
		$this->addOption(name: 'audience', mode: InputOption::VALUE_REQUIRED, description: 'The audience of the account', default: 'client');
		$this->addOption(name: 'email', mode: InputOption::VALUE_REQUIRED, description: 'The contact address of the account', default: '');
		$this->addOption(
			name: 'verified-email',
			mode: InputOption::VALUE_NONE,
			description: 'You checked that this address belongs to this person; needs --email'
		);
	}//end configure()

	/**
	 * Provision the account and say what happened.
	 *
	 * @param InputInterface  $input  The command input.
	 * @param OutputInterface $output The command output.
	 *
	 * @return int 0 or 1; see the class.
	 *
	 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
	 */
	protected function execute(InputInterface $input, OutputInterface $output): int {
		$portal   = trim((string)$input->getArgument('portal'));
		$uid      = trim((string)$input->getArgument('uid'));
		$email    = trim((string)$input->getOption('email'));
		$verified = (bool)$input->getOption('verified-email');

		// The address is vouched for only when the operator names it: the
		// user's own Nextcloud address is never taken as verified.
		if ($verified === true && $email === '') {
			$output->writeln('<error>--verified-email needs --email: name the address you checked.</error>');
			return 1;
		}

		$account = [
			'uid'      => $uid,
			'portal'   => $portal,
			'audience' => trim((string)$input->getOption('audience')),
			'email'    => $email,
			'verified' => $verified,
		];
		$answer  = $this->provision(account: $account);

		if (is_string($answer) === true) {
			$output->writeln($this->refusal(answer: $answer));
			return 1;
		}

		$output->writeln($this->summary(isNew: $answer['isNew'], account: $account));

		return 0;
	}//end execute()

	/**
	 * Ask the provisioner for the account.
	 *
	 * @param array{uid: string, portal: string, audience: string, email: string, verified: bool} $account The Nextcloud user id, the portal id,
	 *        the audience, the address (or '') and whether the address was vouched for.
	 *
	 * @return array{isNew: bool}|string The answer, or the refusal code.
	 */
	private function provision(array $account): array|string {
		return $this->provisioner->provision(
			appId: self::PROVISIONED_BY,
			uid: $account['uid'],
			portal: $account['portal'],
			audience: $account['audience'],
			organisation: '',
			email: $account['email'],
			displayName: (string)($this->users->get($account['uid'])?->getDisplayName() ?? ''),
			verifiedEmail: $account['verified']
		);
	}//end provision()

	/**
	 * The error line for a refused provisioning.
	 *
	 * @param string $answer The refusal code.
	 *
	 * @return string The line to print.
	 */
	private function refusal(string $answer): string {
		return '<error>'.(self::REFUSALS[$answer] ?? 'The account could not be provisioned ('.$answer.').').'</error>';
	}//end refusal()

	/**
	 * Say what the provisioning did.
	 *
	 * @param bool                                                                                  $isNew   Whether the account was created now.
	 * @param array{uid: string, portal: string, audience: string, email: string, verified: bool} $account The account that was asked for.
	 *
	 * @return string The line to print.
	 */
	private function summary(bool $isNew, array $account): string {
		['uid' => $uid, 'portal' => $portal, 'verified' => $verified] = $account;
		if ($isNew === false) {
			return '"'.$uid.'" already has an active account on "'.$portal.'". Nothing was changed.';
		}

		$created = 'Created the active account of "'.$uid.'" on "'.$portal.'"';
		if ($verified === true) {
			return $created.' with a verified address.';
		}

		return $created.'.';
	}//end summary()
}//end class
