<?php

/**
 * Portaliq Example Resident Remove Command
 *
 * `occ portaliq:example-resident:remove <site>`: take an example resident off
 * this instance again. Deletes what the install recorded as its own, and
 * nothing else.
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
 * @spec openspec/changes/archive/2026-11-29-example-resident-zuiddrecht/specs/example-resident/spec.md#requirement-an-administrator-must-be-able-to-remove-an-example-resident
 */

declare(strict_types=1);

namespace OCA\Portaliq\Command;

use OCA\Portaliq\Kernel\Contracts\ExampleResidentRemoverInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Remove an example resident.
 *
 * Kept for one release after the install command retired
 * (resident-on-example-set), so an instance can take an old install off
 * before OpenRegister's example set installs the resident again; otherwise
 * the resident would have every case twice.
 *
 * Exit codes: 0 everything recorded is gone, 1 nothing could be done (no
 * record, OpenRegister missing), 2 something could not be deleted.
 *
 * @spec openspec/changes/archive/2026-11-29-example-resident-zuiddrecht/specs/example-resident/spec.md#requirement-an-administrator-must-be-able-to-remove-an-example-resident
 */
class ExampleResidentRemove extends Command {
	/**
	 * What the output says per part, by outcome.
	 */
	private const LINES = [
		'account' => [
			'deleted'       => 'Portal account: deleted',
			'kept-not-ours' => 'Portal account: none recorded, nothing deleted',
			'failed'        => '<error>Portal account: could not be deleted</error>',
		],
		'signIn'  => [
			'withdrawn'     => 'Sign-in mode: taken off the portal',
			'kept-not-ours' => 'Sign-in mode: the portal offered it before the install, so it stays',
			'failed'        => '<error>Sign-in mode: could not be taken off the portal</error>',
		],
		'user'    => [
			'deleted'       => 'Nextcloud account: deleted',
			'kept-not-ours' => 'Nextcloud account: not made by the install, so it stays',
			'failed'        => '<error>Nextcloud account: could not be deleted</error>',
		],
	];

	/**
	 * Constructor.
	 *
	 * @param ExampleResidentRemoverInterface $remover Deletes from the install's own record.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly ExampleResidentRemoverInterface $remover,
	) {
		parent::__construct();
	}//end __construct()

	/**
	 * Name and describe the command.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-example-resident-zuiddrecht/specs/example-resident/spec.md#requirement-an-administrator-must-be-able-to-remove-an-example-resident
	 */
	protected function configure(): void {
		$this->setName(name: 'portaliq:example-resident:remove');
		$this->setDescription(
			description: 'Remove an example resident that the retired portaliq:example-resident:install made; only what it created is deleted.'
				. ' The resident now comes with occ openregister:example-set:install. This command goes in the next release'
		);
		$this->addArgument(name: 'site', mode: InputArgument::REQUIRED, description: 'The example site, for example zuiddrecht');
		$this->addOption(
			name: 'portal',
			mode: InputOption::VALUE_REQUIRED,
			description: 'The portal the install added its sign-in mode to, when it is not named like the site'
		);
	}//end configure()

	/**
	 * Remove the resident and report what was deleted.
	 *
	 * @param InputInterface  $input  The command input.
	 * @param OutputInterface $output The command output.
	 *
	 * @return int 0, 1 or 2; see the class.
	 *
	 * @spec openspec/changes/archive/2026-11-29-example-resident-zuiddrecht/specs/example-resident/spec.md#requirement-an-administrator-must-be-able-to-remove-an-example-resident
	 */
	protected function execute(InputInterface $input, OutputInterface $output): int {
		$id     = trim((string)$input->getArgument('site'));
		$report = $this->remover->remove(id: $id, slug: $this->portalOf(input: $input, id: $id));
		if ($report['recorded'] === false) {
			return $this->notRecorded(output: $output, id: $id);
		}

		if ($report['available'] === false) {
			$output->writeln('<error>OpenRegister is not available, so nothing was deleted.</error>');
			return 1;
		}

		$this->writeRemoved(output: $output, report: $report);
		$output->writeln('Install the example resident again with occ openregister:example-set:install ' . $id . '.');

		return $this->leftOver(output: $output, failed: $report['failed']);
	}//end execute()

	/**
	 * The portal the install added its sign-in mode to: the option, else the
	 * site's own name.
	 *
	 * @param InputInterface $input The command input.
	 * @param string         $id    The site.
	 *
	 * @return string
	 */
	private function portalOf(InputInterface $input, string $id): string {
		$portal = trim((string)$input->getOption('portal'));
		if ($portal === '') {
			return $id;
		}

		return $portal;
	}//end portalOf()

	/**
	 * Nothing is recorded for the site: say so, and where the resident now
	 * comes from.
	 *
	 * @param OutputInterface $output The command output.
	 * @param string          $id     The site.
	 *
	 * @return int 1.
	 */
	private function notRecorded(OutputInterface $output, string $id): int {
		$output->writeln('<error>Nothing is recorded for "' . $id . '": it was not installed with this command, or it is already removed.</error>');
		$output->writeln('The example resident now comes with occ openregister:example-set:install ' . $id . '.');
		return 1;
	}//end notRecorded()

	/**
	 * One line per record type, one per part of the account, and one per
	 * record that could not be deleted.
	 *
	 * @param OutputInterface      $output The command output.
	 * @param array<string, mixed> $report The removal report.
	 *
	 * @return void
	 */
	private function writeRemoved(OutputInterface $output, array $report): void {
		foreach ($report['types'] as $type => $counts) {
			$output->writeln(sprintf('%s: %d deleted, %d already gone', $type, $counts['deleted'], $counts['gone']));
		}

		foreach (['account', 'signIn', 'user'] as $part) {
			$output->writeln(self::LINES[$part][$report[$part]]);
		}

		foreach ($report['failed'] as $failed) {
			if (isset(self::LINES[$failed]) === false) {
				$output->writeln('<error>Could not be deleted: ' . $failed . '</error>');
			}
		}
	}//end writeRemoved()

	/**
	 * The exit code: 2 with the archive note when something is left, else 0.
	 *
	 * @param OutputInterface    $output The command output.
	 * @param array<int, string> $failed What could not be deleted.
	 *
	 * @return int
	 */
	private function leftOver(OutputInterface $output, array $failed): int {
		if ($failed === []) {
			return 0;
		}

		$output->writeln(
			'<comment>OpenRegister keeps an archive record, such as a case, until its retention rule removes it.'
			. ' What is left stays in its app and stays recorded here: a new install for the same account id uses it again.</comment>'
		);
		return 2;
	}//end leftOver()
}//end class
