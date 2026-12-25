<?php

/**
 * Portaliq Intake Applicant
 *
 * The applicant side of an intake form: the records the account already holds and the name
 * to greet the applicant by. Split out of the intake controller (phpmd class size).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Intake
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
 * @spec openspec/specs/portal-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFamilyMembersInterface;

/**
 * Fills the applicant-bound parts of an intake render.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class IntakeApplicant {

	/**
	 * Constructor.
	 *
	 * @param AccountRecordChoices|null          $accountRecords The records the account holds.
	 * @param PortalAccountServiceInterface|null $accounts       The portal accounts.
	 * @param PortalFamilyMembersInterface|null  $family         The household members of a subject.
	 */
	public function __construct(
		private readonly ?AccountRecordChoices $accountRecords = null,
		private readonly ?PortalAccountServiceInterface $accounts = null,
		private readonly ?PortalFamilyMembersInterface $family = null,
	) {
	}//end __construct()

	/**
	 * The render with the account's own records filled in as choices.
	 *
	 * @param array<string, mixed>      $render  The rendered form.
	 * @param array<string, mixed>|null $subject The resolved session, or null.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function withAccountRecords(array $render, ?array $subject): array {
		if ($this->accountRecords === null) {
			return $render;
		}

		return $this->accountRecords->filled(render: $render, subject: $subject);
	}//end withAccountRecords()

	/**
	 * The name to greet the applicant by, or '' when the account has none a
	 * person would recognise (an identity reference or digits is not a name).
	 *
	 * @param array<string, mixed>|null $subject The resolved session, or null.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function name(?array $subject): string {
		$subjectRef = (string)($subject['subjectRef'] ?? '');
		if ($subjectRef === '' || $this->accounts === null) {
			return '';
		}

		$account = $this->accounts->findBySubjectRef(subjectRef: $subjectRef);
		$name    = trim((string)($account['displayName'] ?? ''));
		if ($name === '' || $name === $subjectRef || $name === trim((string)($account['identityRef'] ?? '')) || ctype_digit($name) === true) {
			return '';
		}

		return $name;
	}//end name()

	/**
	 * The household members of a subject, limited to the same address when
	 * asked; null when the portal reads no family.
	 *
	 * @param string $subjectRef      The subject.
	 * @param bool   $sameAddressOnly Keep only members living at the subject's address.
	 *
	 * @return array<int, array{ref: string, name: string, relation: string, birthYear: string}>|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function familyMembers(string $subjectRef, bool $sameAddressOnly): ?array {
		if ($this->family === null) {
			return null;
		}

		if ($sameAddressOnly === true) {
			return $this->family->forSubject(subjectRef: $subjectRef);
		}

		return $this->family->allForSubject(subjectRef: $subjectRef);
	}//end familyMembers()

	/**
	 * The family answer of a subject: its members and, for the same-address
	 * list, the home address the board names; null when the portal reads no
	 * family.
	 *
	 * @param string $subjectRef      The subject.
	 * @param bool   $sameAddressOnly Keep only members living at the subject's address.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function familyAnswer(string $subjectRef, bool $sameAddressOnly): ?array {
		$members = $this->familyMembers(subjectRef: $subjectRef, sameAddressOnly: $sameAddressOnly);
		if ($members === null || $this->family === null) {
			return null;
		}

		// The resident's own street and number for the board's line "Ze staan
		// op <adres> ingeschreven" (FormFamilyMembers); only when the list
		// is the people at that address.
		$answer = ['members' => $members];
		if ($sameAddressOnly === true) {
			$answer['address'] = $this->family->homeOf(subjectRef: $subjectRef);
		}

		return $answer;
	}//end familyAnswer()
}//end class
