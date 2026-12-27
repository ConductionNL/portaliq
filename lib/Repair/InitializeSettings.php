<?php

/**
 * Portaliq Initialize Settings Repair Step
 *
 * Repair step that initializes Portaliq register and schemas on install/upgrade.
 *
 * @category Repair
 * @package  OCA\Portaliq\Repair
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Repair;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\SettingsServiceInterface;
use OCP\IAppConfig;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;
use OCP\Security\ISecureRandom;
use Psr\Log\LoggerInterface;

/**
 * Repair step that initializes Portaliq configuration via SettingsService.
 *
 * Also generates the portal auth edge's dedicated `jwt_signing_secret` on
 * first install (portal-auth-edge-session-hardening) — idempotent, only when
 * unset, so a fresh install is safe-by-default without an operator having to
 * know to configure anything.
 */
class InitializeSettings implements IRepairStep {
	/**
	 * Minimum acceptable secret length (matches PortalJwtService's own guard).
	 */
	private const MIN_SECRET_LENGTH = 32;

	/**
	 * Constructor for InitializeSettings.
	 *
	 * @param SettingsServiceInterface $settingsService The settings service
	 * @param LoggerInterface $logger The logger interface
	 * @param IAppConfig $config App config, for the signing secret (sensitive)
	 * @param ISecureRandom $random Cryptographically secure generator
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#1.2
	 */
	public function __construct(
		private SettingsServiceInterface $settingsService,
		private LoggerInterface $logger,
		private IAppConfig $config,
		private ISecureRandom $random,
	) {
	}//end __construct()

	/**
	 * Get the name of this repair step.
	 *
	 * @return string
	 */
	public function getName(): string {
		return 'Initialize Portaliq register and schemas via ConfigurationService';
	}//end getName()

	/**
	 * Run the repair step to initialize Portaliq configuration.
	 *
	 * @param IOutput $output The output interface for progress reporting
	 *
	 * @return void
	 *
	 * @spec openspec/specs/configuration-initialization/spec.md#REQ-INIT-002
	 */
	public function run(IOutput $output): void {
		$output->info('Initializing Portaliq configuration...');

		$this->ensureSigningSecret(output: $output);

		if ($this->settingsService->isOpenRegisterAvailable() === false) {
			$this->skipWithoutOpenRegister(output: $output);
			return;
		}

		$this->importConfiguration(output: $output);
	}//end run()

	/**
	 * Say, on both channels, that the step skips without OpenRegister.
	 *
	 * @param IOutput $output The output interface for progress reporting.
	 *
	 * @return void
	 */
	private function skipWithoutOpenRegister(IOutput $output): void {
		$output->warning(
			'OpenRegister is not installed or enabled. Skipping auto-configuration.'
		);
		$this->logger->warning(
			'Portaliq: OpenRegister not available, skipping register initialization'
		);
	}//end skipWithoutOpenRegister()

	/**
	 * Import the configuration and report how it went. A throw is caught and
	 * logged, so the surrounding repair pass keeps running.
	 *
	 * The import is forced: without it OpenRegister skips a register whose
	 * version did not move, so a changed register can stay unapplied while the
	 * step reports success. The step only runs on install and upgrade, so the
	 * extra import costs little.
	 *
	 * @param IOutput $output The output interface for progress reporting.
	 *
	 * @return void
	 */
	private function importConfiguration(IOutput $output): void {
		try {
			$this->reportImport(output: $output, result: $this->settingsService->loadConfiguration(force: true));
		} catch (\Throwable $e) {
			$output->warning('Could not auto-configure Portaliq: ' . $e->getMessage());
			$this->logger->error(
				'Portaliq initialization failed',
				['exception' => $e]
			);
		}
	}//end importConfiguration()

	/**
	 * Tell the operator whether the import landed.
	 *
	 * @param IOutput              $output The output interface for progress reporting.
	 * @param array<string, mixed> $result The import's result.
	 *
	 * @return void
	 */
	private function reportImport(IOutput $output, array $result): void {
		if ($result['success'] === true) {
			$this->reportImported(output: $output, result: $result);
			return;
		}

		$message = ($result['message'] ?? 'unknown error');
		$output->warning(
			'Portaliq configuration import issue: ' . $message
		);
	}//end reportImport()

	/**
	 * Tell the operator the import landed, and record its result in the
	 * server log at info level.
	 *
	 * @param IOutput              $output The output interface for progress reporting.
	 * @param array<string, mixed> $result The successful import's result.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/configuration-initialization/spec.md#REQ-INIT-002
	 */
	private function reportImported(IOutput $output, array $result): void {
		$version = ($result['version'] ?? 'unknown');
		$output->info(
			'Portaliq configuration imported successfully (version: ' . $version . ')'
		);
		$this->logger->info(
			'Portaliq: configuration imported',
			['version' => $version, 'message' => ($result['message'] ?? '')]
		);
	}//end reportImported()

	/**
	 * Generate a dedicated `jwt_signing_secret` for the portal auth edge, only
	 * when unset or too short — idempotent on re-run (upgrades never
	 * overwrite an already-configured secret, which would invalidate every
	 * live session).
	 *
	 * @param IOutput $output The output interface for progress reporting.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#1.2
	 */
	private function ensureSigningSecret(IOutput $output): void {
		// A sensitive app value through IAppConfig (security review S4): it
		// stays out of `occ config:list` and system reports, and Nextcloud
		// stores it encrypted.
		$existing = $this->config->getValueString(AppIdentity::APP_ID, 'jwt_signing_secret', '');
		if ($existing !== '' && strlen($existing) >= 16) {
			// Already configured — never overwrite (would invalidate every
			// live portal session signed with it). A secret stored before the
			// flag keeps its value and is marked sensitive.
			if ($this->config->isSensitive(AppIdentity::APP_ID, 'jwt_signing_secret') === false) {
				$this->config->updateSensitive(AppIdentity::APP_ID, 'jwt_signing_secret', true);
			}

			return;
		}

		$secret = $this->random->generate(
			self::MIN_SECRET_LENGTH,
			(ISecureRandom::CHAR_UPPER . ISecureRandom::CHAR_LOWER . ISecureRandom::CHAR_DIGITS)
		);
		$this->config->setValueString(AppIdentity::APP_ID, 'jwt_signing_secret', $secret, false, true);
		$output->info('Portaliq: generated a dedicated portal auth-edge signing secret.');
		$this->logger->info('Portaliq: generated a dedicated jwt_signing_secret on install/upgrade');
	}//end ensureSigningSecret()
}//end class
