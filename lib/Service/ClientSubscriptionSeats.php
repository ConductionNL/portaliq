<?php

/**
 * The portal seats a client organisation's subscription covers.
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

/**
 * Reads `contractedSeats` from the active subscriptions of the signed-in
 * client, through the same scoped, one-hop-joined collection shillinq
 * declares for the client's own subscriptions.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
 */
class ClientSubscriptionSeats {

	/**
	 * The app that owns the subscriptions.
	 */
	private const APP = 'shillinq';

	/**
	 * The claim that names the client the account belongs to.
	 */
	private const CLIENT_SCOPE_CLAIM = 'pipelinq.clientId';

	/**
	 * The one-hop join from the account's client to the customer the subscription belongs to.
	 */
	private const CUSTOMER_JOIN = [
		'register' => 'shillinq',
		'schema' => 'CustomerMaster',
		'scopeField' => 'externalReference',
		'targetField' => 'id',
		'match' => 'scopeField',
	];

	/**
	 * What of the shillinq subscriptions collection the read declares: the claim-scoped, one-hop-joined rows.
	 */
	private const COLLECTION = [
		'register' => self::APP,
		'schema' => 'RecurringInvoiceProfile',
		'scopeField' => 'customerMasterId',
		'scopeClaim' => self::CLIENT_SCOPE_CLAIM,
		'contributingApp' => self::APP,
		'via' => self::CUSTOMER_JOIN,
		'audience' => 'client',
		'fields' => ['status', 'contractedSeats'],
	];

	/**
	 * Constructor.
	 *
	 * @param ScopedCollectionReaderInterface $reader Reads the subscription rows scoped to the account.
	 */
	public function __construct(
		private readonly ScopedCollectionReaderInterface $reader,
	) {
	}//end __construct()

	/**
	 * The seats the active subscriptions of the account's client cover.
	 *
	 * @param string $subjectRef The signed-in account's subject reference.
	 * @param string $tenant     The portal tenant.
	 *
	 * @return int|null The summed seats, or null when no active subscription names a number.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
	 */
	public function contractedSeats(string $subjectRef, string $tenant): ?int {
		if ($subjectRef === '') {
			return null;
		}

		return $this->sumOfActive(rows: $this->subscriptionRows(subjectRef: $subjectRef, tenant: $tenant));
	}//end contractedSeats()

	/**
	 * The client's subscription rows; none when the read fails, so the setting applies.
	 *
	 * @param string $subjectRef The signed-in account's subject reference.
	 * @param string $tenant     The portal tenant.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function subscriptionRows(string $subjectRef, string $tenant): array {
		try {
			return $this->reader->readCollection(
				...self::COLLECTION,
				subjectRef: $subjectRef,
				organisation: $tenant
			);
		} catch (\Throwable) {
			return [];
		}
	}//end subscriptionRows()

	/**
	 * The seats of the active rows that name a number.
	 *
	 * @param array<int, array<string, mixed>> $rows The subscription rows.
	 *
	 * @return int|null Null when no active row names seats.
	 */
	private function sumOfActive(array $rows): ?int {
		$total = null;
		foreach ($rows as $row) {
			$seats = ($row['contractedSeats'] ?? null);
			if (($row['status'] ?? '') !== 'active' || is_int($seats) === false || $seats < 0) {
				continue;
			}

			$total = (($total ?? 0) + $seats);
		}

		return $total;
	}//end sumOfActive()
}//end class
