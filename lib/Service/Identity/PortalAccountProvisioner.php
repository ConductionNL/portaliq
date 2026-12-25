<?php

/**
 * Portaliq Portal Account Provisioner
 *
 * Creates the `pending` account row a staff user or an app provisions before
 * the person has ever logged in, and mints the subject references both that
 * flow and the first-login flow give a new account.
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
 * @spec openspec/specs/portal-identity-space/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use DateTimeImmutable;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\AccountProvisionRun;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCP\Security\ISecureRandom;

/**
 * Provisions pending portal accounts and mints their subject references.
 *
 * @spec openspec/specs/portal-identity-space/spec.md
 */
class PortalAccountProvisioner {

	/**
	 * Constructor.
	 *
	 * @param PortalAccountLookup $lookup Finds an account already provisioned.
	 * @param PortalObjectWriter  $writer Writes the account row.
	 * @param ISecureRandom       $random Mints subject references.
	 */
	public function __construct(
		private readonly PortalAccountLookup $lookup,
		private readonly PortalObjectWriter $writer,
		private readonly ISecureRandom $random,
	) {
	}//end __construct()

	/**
	 * Provision an account for a run.
	 *
	 * Null for a run with no tenant or neither an identity nor an address; the
	 * account already provisioned for it when there is one; else a new pending one.
	 *
	 * @param AccountProvisionRun $run The provisioning.
	 *
	 * @return array{subjectRef: string, isNew: bool, status: string}|null
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	public function provision(AccountProvisionRun $run): ?array {
		if ($run->isProvisionable() === false) {
			return null;
		}

		$existing = $this->alreadyProvisioned(run: $run);
		if ($existing !== null) {
			return [
				'subjectRef' => (string)($existing['subjectRef'] ?? ''),
				'isNew' => false,
				'status' => (string)($existing['status'] ?? PortalAccountServiceInterface::STATUS_ACTIVE),
			];
		}

		return $this->newPending(run: $run, subjectRef: $this->mintSubjectRef());
	}//end provision()

	/**
	 * Write a new account row.
	 *
	 * @param string               $organisation The tenant slug.
	 * @param array<string, mixed> $data         The row.
	 *
	 * @return array<string, mixed>|null The created row, or null when OpenRegister is unavailable.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	public function createAccountRow(string $organisation, array $data): ?array {
		return $this->writer->createObject(
			register: PortalAccountService::REGISTER,
			schema: PortalAccountService::SCHEMA,
			scopeField: '',
			subjectRef: '',
			organisation: $organisation,
			data: $data
		);
	}//end createAccountRow()

	/**
	 * A fresh opaque subject reference.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	public function mintSubjectRef(): string {
		return $this->random->generate(32, (ISecureRandom::CHAR_LOWER . ISecureRandom::CHAR_DIGITS));
	}//end mintSubjectRef()

	/**
	 * The account a run is already provisioned as, if any.
	 *
	 * @param AccountProvisionRun $run The provisioning.
	 *
	 * @return array<string, mixed>|null
	 */
	private function alreadyProvisioned(AccountProvisionRun $run): ?array {
		if ($run->hasIdentity() === true) {
			return $this->lookup->byIdentity(identityType: $run->identityType, identityRef: $run->identityRef, organisation: $run->organisation);
		}

		return $this->lookup->pendingByVerifiedEmail(email: $run->email, organisation: $run->organisation);
	}//end alreadyProvisioned()

	/**
	 * Write a new pending account.
	 *
	 * @param AccountProvisionRun $run        The provisioning.
	 * @param string              $subjectRef The reference minted for it.
	 *
	 * @return array{subjectRef: string, isNew: bool, status: string}|null
	 */
	private function newPending(AccountProvisionRun $run, string $subjectRef): ?array {
		if ($subjectRef === '') {
			return null;
		}

		$created = $this->createAccountRow(organisation: $run->organisation, data: $this->pendingRow(run: $run, subjectRef: $subjectRef));
		if ($created === null) {
			return null;
		}

		return ['subjectRef' => $subjectRef, 'isNew' => true, 'status' => PortalAccountService::STATUS_PENDING];
	}//end newPending()

	/**
	 * The row a pending account is written as.
	 *
	 * @param AccountProvisionRun $run        The provisioning.
	 * @param string              $subjectRef The reference minted for it.
	 *
	 * @return array<string, mixed>
	 */
	private function pendingRow(AccountProvisionRun $run, string $subjectRef): array {
		return $run->identityFields() + [
			'audience' => $run->audience,
			'subjectRef' => $subjectRef,
			'organisation' => $run->organisation,
			'displayName' => $run->displayName,
			'email' => $run->email,
			'verifiedEmail' => $run->verifiedEmail,
			'status' => PortalAccountService::STATUS_PENDING,
			'provisionedBy' => $run->provisionedBy,
			'provisionedAt' => (new DateTimeImmutable())->format(DATE_ATOM),
		];
	}//end pendingRow()
}//end class
