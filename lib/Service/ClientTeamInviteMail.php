<?php

/**
 * The invitation mail and the seat limit behind a client team invitation.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalIdentityMailerInterface;
use OCA\Portaliq\Kernel\Contracts\WaitingAccountInvitationInterface;
use OCP\IAppConfig;

/**
 * Issues the waiting account's invitation and mails it, and reads the seats
 * a client organisation may fill.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
 */
class ClientTeamInviteMail {

	/**
	 * Constructor.
	 *
	 * @param WaitingAccountInvitationInterface $invitations Issues the invitation of a waiting account.
	 * @param PortalIdentityMailerInterface     $mailer      Sends the invitation mail.
	 * @param IAppConfig                        $config      Holds the seat limit settings.
	 * @param ClientSubscriptionSeats           $seats       Reads the seats of the client's subscription.
	 */
	public function __construct(
		private readonly WaitingAccountInvitationInterface $invitations,
		private readonly PortalIdentityMailerInterface $mailer,
		private readonly IAppConfig $config,
		private readonly ClientSubscriptionSeats $seats,
	) {
	}//end __construct()

	/**
	 * Issue the invitation of a waiting account and mail it.
	 *
	 * @param string $subjectRef The waiting account's subject reference.
	 *
	 * @return bool Whether the mail was sent.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
	 */
	public function send(string $subjectRef): bool {
		$issued = $this->invitations->issue(subjectRef: $subjectRef, appId: 'portaliq');
		if ($issued === null) {
			return false;
		}

		return $this->mailer->send(
			template: PortalIdentityMailerInterface::TEMPLATE_ACCOUNT_INVITATION,
			email: $issued['email'],
			secret: $issued['token'],
			organisation: $issued['organisation']
		);
	}//end send()

	/**
	 * The seats the client's subscription allows: `contractedSeats` of its active
	 * subscriptions, else the app setting `clientSeatLimit` (per client organisation
	 * as `clientSeatLimit.<organisation>` first) while a subscription names none.
	 * 0 means none: nobody can be invited, also when nothing names a limit.
	 *
	 * @param string $clientOrganisation The client organisation.
	 * @param array<string, string> $account The signed-in account's `subjectRef` and portal `organisation`; empty reads only the setting.
	 *
	 * @return int
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
	 */
	public function seatLimit(string $clientOrganisation, array $account = []): int {
		return ($this->knownSeatLimit(clientOrganisation: $clientOrganisation, account: $account) ?? 0);
	}//end seatLimit()

	/**
	 * The seat limit a subscription or a setting names, or null when none names one.
	 * The team page shows the seats in use without a limit then, instead of "of 0".
	 *
	 * @param string $clientOrganisation The client organisation.
	 * @param array<string, string> $account The signed-in account's `subjectRef` and portal `organisation`; empty reads only the setting.
	 *
	 * @return int|null
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
	 */
	public function knownSeatLimit(string $clientOrganisation, array $account = []): ?int {
		$contracted = $this->seats->contractedSeats(subjectRef: (string)($account['subjectRef'] ?? ''), tenant: (string)($account['organisation'] ?? ''));
		if ($contracted !== null) {
			return $contracted;
		}

		$own = $this->config->getValueInt(AppIdentity::APP_ID, 'clientSeatLimit.' . $clientOrganisation, -1);
		if ($own >= 0) {
			return $own;
		}

		$shared = $this->config->getValueInt(AppIdentity::APP_ID, 'clientSeatLimit', -1);
		if ($shared >= 0) {
			return $shared;
		}

		return null;
	}//end knownSeatLimit()
}//end class
