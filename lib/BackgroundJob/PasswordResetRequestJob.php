<?php

/**
 * Portaliq Password Reset Request Job
 *
 * One queued job for every accepted reset request from a portal's own
 * sign-in page, known address or not, so the request answers in the same
 * time either way. Nextcloud removes a queued job before it runs it, so the
 * address in the argument is gone once the job has run.
 *
 * @category BackgroundJob
 * @package  OCA\Portaliq\BackgroundJob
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
 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
 */

declare(strict_types=1);

namespace OCA\Portaliq\BackgroundJob;

use OCA\Portaliq\Service\Identity\ObjectAccountService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\QueuedJob;

/**
 * Hands one reset request to the account service.
 *
 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
 */
class PasswordResetRequestJob extends QueuedJob {
	/**
	 * Constructor.
	 *
	 * @param ITimeFactory         $time     The clock.
	 * @param ObjectAccountService $accounts Mails the set-password link, or does nothing.
	 */
	public function __construct(
		ITimeFactory $time,
		private readonly ObjectAccountService $accounts,
	) {
		parent::__construct(time: $time);
	}//end __construct()

	/**
	 * Run one request.
	 *
	 * @param mixed $argument `{portal, address}`.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
	 */
	protected function run($argument): void {
		$argument = (array)$argument;
		$this->accounts->reset(
			portal: (string)($argument['portal'] ?? ''),
			email: (string)($argument['address'] ?? '')
		);
	}//end run()
}//end class
