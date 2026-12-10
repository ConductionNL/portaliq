<?php

/**
 * Portaliq Portal Registered Details Service
 *
 * What the base registrations hold about the signed-in person or company
 * (identity-registered-details). The identifier comes from the caller's own
 * portalAccount, never from the request. The lookup runs through
 * OpenRegister's BrpPersonProvider or KvkProvider in process; portaliq holds
 * no URL, token or certificate of its own. Nothing is stored.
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
 * @spec openspec/changes/identity-registered-details/specs/registered-details/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\PortalRegisteredDetailsServiceInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Reads the caller's own BRP or KvK record.

 *
 * @spec openspec/changes/identity-registered-details/specs/registered-details/spec.md
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) The total is the sum of small private steps; each method stays under the method thresholds.
 */
class PortalRegisteredDetailsService implements PortalRegisteredDetailsServiceInterface {

	/**
	 * OpenRegister's person lookup (integration-brp-haalcentraal).
	 */
	private const PERSON_PROVIDER = 'OCA\\OpenRegister\\Service\\Integration\\Providers\\BrpPersonProvider';

	/**
	 * OpenRegister's company lookup (integration-kvk-opencorporates).
	 */
	private const COMPANY_PROVIDER = 'OCA\\OpenRegister\\Service\\Integration\\Providers\\KvkProvider';

	/**
	 * The identity types whose reference may be a BSN.
	 */
	private const PERSON_TYPES = ['digid', 'eidas'];

	/**
	 * Constructor.
	 *
	 * @param PortalAccountLookup  $accounts  Finds the caller's account.
	 * @param ContainerInterface   $container Resolves OpenRegister's providers when installed.
	 * @param LoggerInterface      $logger    Names the cause of an unavailable source.
	 */
	public function __construct(
		private readonly PortalAccountLookup $accounts,
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The registered details of the account behind one subject.
	 *
	 * @param string $subjectRef The caller's subject, from the bearer.
	 *
	 * @return array<string, mixed> `{available: true, kind, person|company|record}` or
	 *                              `{available: false, reason}` with reason one of
	 *                              no_account, no_registration_identifier,
	 *                              source_unavailable, not_found.
	 *
	 * @spec openspec/changes/identity-registered-details/specs/registered-details/spec.md#requirement-a-resident-sees-their-own-brp-record-req-ird-001
	 */
	public function forSubject(string $subjectRef): array {
		$account = null;
		if ($subjectRef !== '') {
			$account = $this->accounts->bySubjectRef(subjectRef: $subjectRef);
		}

		if ($account === null || ($account['status'] ?? '') === 'removed') {
			return self::refusal(reason: 'no_account');
		}

		$reference = trim((string)($account['identityRef'] ?? ''));
		$kind      = $this->kindOf(identityType: (string)($account['identityType'] ?? ''), reference: $reference);
		if ($kind === 'person') {
			return $this->ownPerson(bsn: $reference, account: $account);
		}

		if ($kind === 'company') {
			return $this->company(kvkNumber: $reference);
		}

		return $this->linkedRecord(account: $account);
	}//end forSubject()

	/**
	 * The resident's own person record, with their family and the contact
	 * details of their account (board frankendesk/PtMyData).
	 *
	 * @param string               $bsn     The BSN of the caller's own account.
	 * @param array<string, mixed> $account The caller's own portal account.
	 *
	 * @return array<string, mixed> As person().
	 *
	 * @spec openspec/specs/registered-details/spec.md#requirement-a-residents-own-record-may-be-drawn-as-the-record-page-req-ird-007
	 */
	private function ownPerson(string $bsn, array $account): array {
		$answer = $this->person(bsn: $bsn);
		if (($answer['available'] ?? false) !== true) {
			return $answer;
		}

		$extras = new OwnRecordExtras(container: $this->container);
		$answer['person']['family']  = $extras->family(bsn: $bsn);
		$answer['person']['contact'] = $extras->contact(account: $account);

		return $answer;
	}//end ownPerson()

	/**
	 * The object the account is linked to, for an account without a
	 * registration identifier (a company account a clerk created for its
	 * register object). The portal draws it with `detailsRecord`.
	 *
	 * @param array<string, mixed> $account The caller's own portal account.
	 *
	 * @return array<string, mixed> `{available: true, kind: record, record}` or the
	 *                              no_registration_identifier / not_found refusal.
	 *
	 * @spec openspec/changes/details-from-linked-record/specs/registered-details/spec.md
	 */
	private function linkedRecord(array $account): array {
		$records = new LinkedRecord(container: $this->container);
		$link    = $records->linkOf(account: $account);
		if ($link === null) {
			return self::refusal(reason: 'no_registration_identifier');
		}

		$record = $records->read(link: $link);
		if ($record === null) {
			$this->logger->info('Portaliq: the record an account is linked to cannot be read', ['schema' => $link['schema']]);
			return self::refusal(reason: 'not_found');
		}

		return ['available' => true, 'kind' => 'record', 'record' => $record];
	}//end linkedRecord()

	/**
	 * The person record the BRP holds for one BSN, for an employee filling a
	 * form in for a resident (resident-identity-in-forms REQ-RIF-005).
	 *
	 * @param string $bsn The BSN the employee entered.
	 *
	 * @return array<string, mixed> As forSubject(): `{available: true, kind: person, person}`
	 *                              or `{available: false, reason}`.
	 *
	 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T06
	 */
	public function forBsn(string $bsn): array {
		if (self::isBsn(value: $bsn) === false) {
			return self::refusal(reason: 'no_registration_identifier');
		}

		return $this->person(bsn: $bsn);
	}//end forBsn()

	/**
	 * The company record the KvK holds for one KvK number, for an employee
	 * filling a form in for a company (resident-identity-in-forms REQ-RIF-005).
	 *
	 * @param string $kvkNumber The 8-digit KvK number the employee entered.
	 *
	 * @return array<string, mixed> As forSubject(): `{available: true, kind: company, company}`
	 *                              or `{available: false, reason}`.
	 *
	 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T06
	 */
	public function forKvkNumber(string $kvkNumber): array {
		if (preg_match('/^\d{8}$/', $kvkNumber) !== 1) {
			return self::refusal(reason: 'no_registration_identifier');
		}

		return $this->company(kvkNumber: $kvkNumber);
	}//end forKvkNumber()

	/**
	 * The branches the KvK holds for one company, for the branch choice of
	 * signin-eherkenning-branch.
	 *
	 * @param string $kvkNumber The 8-digit KvK number.
	 *
	 * @return array<int, array<string, mixed>>|null Each branch's number, name,
	 *                                                address and main flag; null
	 *                                                when the number is not a KvK
	 *                                                number or the source cannot
	 *                                                answer.
	 *
	 * @spec openspec/changes/identity-registered-details/specs/registered-details/spec.md#requirement-a-business-user-sees-their-companys-kvk-record-req-ird-002
	 */
	public function companyBranches(string $kvkNumber): ?array {
		if (preg_match('/^\d{8}$/D', $kvkNumber) !== 1) {
			return null;
		}

		$answer = $this->company(kvkNumber: $kvkNumber);
		if (($answer['available'] ?? false) !== true) {
			return null;
		}

		return $answer['company']['branches'];
	}//end companyBranches()

	/**
	 * The branch numbers the KvK holds for one company.
	 *
	 * @param string $kvkNumber The 8-digit KvK number.
	 *
	 * @return array<int, string>|null The branch numbers, or null as companyBranches().
	 *
	 * @spec openspec/changes/identity-registered-details/specs/registered-details/spec.md#requirement-a-business-user-sees-their-companys-kvk-record-req-ird-002
	 */
	public function companyBranchNumbers(string $kvkNumber): ?array {
		$branches = $this->companyBranches(kvkNumber: $kvkNumber);
		if ($branches === null) {
			return null;
		}

		return array_column($branches, 'number');
	}//end companyBranchNumbers()

	/**
	 * Which record an account can be looked up in.
	 *
	 * @param string $identityType The account's identity type.
	 * @param string $reference    The account's identity reference.
	 *
	 * @return string person, company or none.
	 */
	private function kindOf(string $identityType, string $reference): string {
		if (in_array($identityType, self::PERSON_TYPES, true) === true && self::isBsn(value: $reference) === true) {
			return 'person';
		}

		if ($identityType === 'eherkenning' && preg_match('/^\d{8}$/D', $reference) === 1) {
			return 'company';
		}

		return 'none';
	}//end kindOf()

	/**
	 * The person record for one BSN.
	 *
	 * @param string $bsn The BSN.
	 *
	 * @return array<string, mixed>
	 */
	private function person(string $bsn): array {
		$answer = $this->lookup(class: self::PERSON_PROVIDER, method: 'lookupByBsn', identifier: $bsn);
		if ($answer === null) {
			return self::refusal(reason: 'source_unavailable');
		}

		$first = ($answer['results'][0] ?? null);
		if (is_array($first) === false) {
			return self::refusal(reason: 'not_found');
		}

		$shape  = new RegisteredDetailsShape();
		$person = $shape->person(raw: $first);
		$person['residentsAtAddress'] = $this->residentsAt(raw: $first);
		// Only the last four digits, for "Uw gegevens" (Ruben, 5 Dec 2026).
		$person['bsnMasked'] = $shape->maskedBsn(bsn: $bsn);

		return ['available' => true, 'kind' => 'person', 'person' => $person];
	}//end person()

	/**
	 * How many people the BRP registers at the person's address object, or
	 * null when OpenRegister cannot say: no address object on the record, a
	 * provider without the count, the count not enabled on the source, or the
	 * source down. Only the number is kept; the address object id never
	 * leaves this method and is never logged.
	 *
	 * @param array<string, mixed> $raw The HaalCentraal person.
	 *
	 * @return int|null
	 *
	 * @spec openspec/changes/identity-registered-details/tasks.md#t07
	 */
	private function residentsAt(array $raw): ?int {
		$identifier = $this->addressObjectOf(raw: $raw);
		if ($identifier === null) {
			return null;
		}

		[$answer, $cause] = $this->residentCount(identifier: $identifier);
		$total = $this->totalOf(answer: $answer);
		if ($total === null) {
			$this->logger->info(
				'Portaliq: the count of residents at an address is not available',
				['provider' => 'BrpPersonProvider', 'cause' => $cause]
			);
		}

		return $total;
	}//end residentsAt()

	/**
	 * The person's address object id when it is one: sixteen digits.
	 *
	 * @param array<string, mixed> $raw The HaalCentraal person.
	 *
	 * @return string|null
	 */
	private function addressObjectOf(array $raw): string|null {
		$place      = (array)($raw['verblijfplaats'] ?? []);
		$identifier = ($place['adresseerbaarObjectIdentificatie'] ?? (((array)($place['verblijfadres'] ?? []))['adresseerbaarObjectIdentificatie'] ?? ''));
		if (is_string($identifier) === false || preg_match('/^\d{16}$/', $identifier) !== 1) {
			return null;
		}

		return $identifier;
	}//end addressObjectOf()

	/**
	 * Ask the person provider how many people live at the address object.
	 *
	 * @param string $identifier The address object id.
	 *
	 * @return array{0: array<mixed>, 1: string} The provider's answer and the cause it gives.
	 */
	private function residentCount(string $identifier): array {
		$cause  = 'provider_missing';
		$answer = [];
		try {
			$provider = $this->container->get(self::PERSON_PROVIDER);
			if (is_object($provider) === true && method_exists($provider, 'countResidentsAtAddressObject') === true) {
				$answer = (array)$provider->countResidentsAtAddressObject($identifier);
				$cause  = (string)($answer['cause'] ?? 'unavailable');
			}
		} catch (Throwable $failure) {
			$answer = [];
			$cause  = 'provider_missing';
		}

		return [$answer, $cause];
	}//end residentCount()

	/**
	 * The count in the provider's answer, or null when it gives none.
	 *
	 * @param array<mixed> $answer The provider's answer.
	 *
	 * @return int|null
	 */
	private function totalOf(array $answer): int|null {
		if (($answer['unavailable'] ?? false) !== true && is_int($answer['total'] ?? null) === true && $answer['total'] >= 0) {
			return $answer['total'];
		}

		return null;
	}//end totalOf()

	/**
	 * The company record for one KvK number.
	 *
	 * @param string $kvkNumber The KvK number.
	 *
	 * @return array<string, mixed>
	 */
	private function company(string $kvkNumber): array {
		$answer = $this->lookup(class: self::COMPANY_PROVIDER, method: 'lookupByKvkNumber', identifier: $kvkNumber);
		if ($answer === null) {
			return self::refusal(reason: 'source_unavailable');
		}

		$rows = [];
		foreach ((array)($answer['results'] ?? []) as $row) {
			if (is_array($row) === true && (string)($row['kvkNummer'] ?? $kvkNumber) === $kvkNumber) {
				$rows[] = $row;
			}
		}

		if ($rows === []) {
			return self::refusal(reason: 'not_found');
		}

		return ['available' => true, 'kind' => 'company', 'company' => (new RegisteredDetailsShape())->company(rows: $rows, kvkNumber: $kvkNumber)];
	}//end company()

	/**
	 * Call one OpenRegister provider, or null when it is missing or reports
	 * the source unavailable. The log names the provider and the cause, never
	 * the identifier.
	 *
	 * @param string $class      The provider class.
	 * @param string $method     The lookup method.
	 * @param string $identifier The BSN or KvK number.
	 *
	 * @return array<string, mixed>|null
	 */
	private function lookup(string $class, string $method, string $identifier): ?array {
		[$answer, $cause] = $this->called(class: $class, method: $method, identifier: $identifier);
		if ($answer !== null && ($answer['unavailable'] ?? false) !== true) {
			return $answer;
		}

		$this->logger->warning(
			'Portaliq: registered details cannot be read',
			['provider' => substr($class, (int)strrpos($class, '\\') + 1), 'cause' => $cause]
		);
		return null;
	}//end lookup()

	/**
	 * Call the provider's lookup method.
	 *
	 * @param string $class      The provider class.
	 * @param string $method     The lookup method.
	 * @param string $identifier The BSN or KvK number.
	 *
	 * @return array{0: array<mixed>|null, 1: string} The provider's answer, or null when it is missing, and the cause.
	 */
	private function called(string $class, string $method, string $identifier): array {
		$cause  = 'provider_missing';
		$answer = null;
		try {
			$provider = $this->container->get($class);
			if (is_object($provider) === true && method_exists($provider, $method) === true) {
				$answer = (array)$provider->{$method}($identifier);
				$cause  = (string)($answer['cause'] ?? 'unavailable');
			}
		} catch (Throwable $failure) {
			$answer = null;
			$cause  = 'provider_missing';
		}

		return [$answer, $cause];
	}//end called()

	/**
	 * Whether a value is a BSN: nine digits passing the eleven test, the same
	 * rule as OpenRegister's BsnFormat (ADR-008 rule 4), all zeros refused.
	 *
	 * @param string $value The value.
	 *
	 * @return bool
	 */
	private static function isBsn(string $value): bool {
		if (preg_match('/^\d{9}$/', $value) !== 1 || $value === '000000000') {
			return false;
		}

		$sum = 0;
		for ($i = 0; $i < 8; $i++) {
			$sum += (int)$value[$i] * (9 - $i);
		}

		$sum -= (int)$value[8];
		return ($sum % 11) === 0;
	}//end isBsn()

	/**
	 * A "nothing to show" answer.
	 *
	 * @param string $reason Why.
	 *
	 * @return array{available: false, reason: string}
	 */
	private static function refusal(string $reason): array {
		return ['available' => false, 'reason' => $reason];
	}//end refusal()
}//end class
