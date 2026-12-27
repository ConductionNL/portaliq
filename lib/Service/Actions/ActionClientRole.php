<?php

/**
 * Action Client Role
 *
 * Whether the signed-in person holds the client role an action asks for.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Actions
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
 *
 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-an-action-may-require-a-client-role-req-csa-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Actions;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\ClientTeamRules;

/**
 * An action may declare `clientRole` (today only `administrator`): then only
 * a person whose own portal account holds that role in its client
 * organisation may invoke it. The role is read from the account, never from
 * the request or the session token. A declared role that is not a known role
 * holds for nobody, so a typo closes the action instead of opening it.
 *
 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-an-action-may-require-a-client-role-req-csa-001
 */
class ActionClientRole {

	/**
	 * Constructor.
	 *
	 * @param PortalAccountServiceInterface $accounts Reads the acting person's account.
	 */
	public function __construct(
		private readonly PortalAccountServiceInterface $accounts,
	) {
	}//end __construct()

	/**
	 * Whether the subject may invoke the action as far as its client role goes.
	 *
	 * @param array<string, mixed> $action  The normalised action.
	 * @param array<string, mixed> $subject The resolved portal subject.
	 *
	 * @return bool True when the action asks no role, or the subject's account holds it.
	 *
	 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-an-action-may-require-a-client-role-req-csa-001
	 */
	public function holds(array $action, array $subject): bool {
		if (array_key_exists('clientRole', $action) === false) {
			return true;
		}

		$required = $action['clientRole'];
		if ($required !== ClientTeamRules::ADMINISTRATOR) {
			return false;
		}

		$account = $this->organisationAccount(subject: $subject);
		return $account !== null && (new ClientTeamRules())->roleOf(account: $account) === $required;
	}//end holds()

	/**
	 * The subject's own portal account when it belongs to a client organisation.
	 *
	 * @param array<string, mixed> $subject The resolved portal subject.
	 *
	 * @return array<string, mixed>|null The account, or null without one.
	 *
	 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-an-action-may-require-a-client-role-req-csa-001
	 */
	private function organisationAccount(array $subject): ?array {
		$subjectRef = (string)($subject['subjectRef'] ?? '');
		if ($subjectRef === '') {
			return null;
		}

		$account = $this->accounts->findBySubjectRef(subjectRef: $subjectRef);
		if ($account === null || (string)($account['clientOrganisation'] ?? '') === '') {
			return null;
		}

		return $account;
	}//end organisationAccount()
}//end class
