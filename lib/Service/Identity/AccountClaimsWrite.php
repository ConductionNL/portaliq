<?php

/**
 * Portaliq Account Claims Write
 *
 * What one write of an app's claims puts on a portal account: the claims of
 * that app, and the account's own `clientOrganisation` when the claims name
 * one, because the client team is read by that field (client-organisation-users).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Identity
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

/**
 * Builds the data of one claims write; null when the account already holds it.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
 */
class AccountClaimsWrite
{
	/**
	 * The data to write for the claims of one app, or null when nothing changes.
	 *
	 * @param array<string, mixed>       $account The account.
	 * @param string                     $appId   The claim namespace.
	 * @param array<string, string|null> $values  The claims, by name; null removes one.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
	 */
	public function data(array $account, string $appId, array $values): ?array {
		$claims    = (array)($account['claims'] ?? []);
		$appClaims = (array)($claims[$appId] ?? []);
		$next      = $this->nextClaims(claims: $appClaims, values: $values);
		$data      = $this->organisationChange(account: $account, values: $values);
		if ($next === $appClaims && $data === []) {
			return null;
		}

		$claims[$appId] = $next;
		if ($next === []) {
			unset($claims[$appId]);
		}

		$data['claims'] = $claims;
		return $data;
	}//end data()

	/**
	 * The app's claims with the values applied; an empty value removes a claim.
	 *
	 * @param array<string, mixed>       $claims The app's claims now.
	 * @param array<string, string|null> $values The claims to set.
	 *
	 * @return array<string, mixed>
	 */
	private function nextClaims(array $claims, array $values): array {
		foreach ($values as $name => $value) {
			if ($value === null || $value === '') {
				unset($claims[$name]);
				continue;
			}

			$claims[$name] = $value;
		}

		return $claims;
	}//end nextClaims()

	/**
	 * The account's own `clientOrganisation` when the values name one that
	 * differs from it, else nothing.
	 *
	 * @param array<string, mixed>       $account The account.
	 * @param array<string, string|null> $values  The claim values.
	 *
	 * @return array<string, string>
	 */
	private function organisationChange(array $account, array $values): array {
		if (array_key_exists('clientOrganisation', $values) === false) {
			return [];
		}

		$organisation = (string)($values['clientOrganisation'] ?? '');
		if ($organisation === (string)($account['clientOrganisation'] ?? '')) {
			return [];
		}

		return ['clientOrganisation' => $organisation];
	}//end organisationChange()
}//end class
