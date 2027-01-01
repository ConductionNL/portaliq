<?php

/**
 * Portaliq Session Account Facts
 *
 * What the session answer says about the signed-in account: its display name,
 * last sign-in, salutations and organisation, split from {@see \OCA\Portaliq\Controller\SessionController}.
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

/**
 * Reads the presentable facts off a portal account row.
 *
 * @spec openspec/specs/portal-identity-space/spec.md
 */
class SessionAccountFacts {

	/**
	 * The name the site greets a signed-in person by, or '' when none is known.
	 *
	 * The account's display name, which provisioning or the broker set. A
	 * value equal to the subject reference or the identity number, or made of
	 * digits only (a BSN, a KvK number), is not a name and is never served:
	 * the header must not show an internal reference.
	 *
	 * @param array<string, mixed>|null $account    The person's portal account, or null.
	 * @param string                    $subjectRef The session's subject reference.
	 *
	 * @return string The name, or ''.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-name-the-signed-in-person-never-their-reference
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-never-name-a-person-by-a-number
	 */
	public function displayName(?array $account, string $subjectRef): string {
		$name = trim((string)($account['displayName'] ?? ''));
		$identity = trim((string)($account['identityRef'] ?? ''));
		if ($name === '' || $name === $subjectRef || $name === $identity || ctype_digit($name) === true) {
			return '';
		}

		return $name;
	}//end displayName()

	/**
	 * When the person signed in before this sign-in, or '' when unknown.
	 *
	 * @param array<string, mixed>|null $account The person's portal account, or null.
	 *
	 * @return string The ISO 8601 time, or ''.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-login-keeps-the-time-of-the-sign-in-before-it
	 */
	public function previousLogin(?array $account): string {
		$value = trim((string)($account['previousLoginAt'] ?? ''));
		if ($value === '' || strtotime($value) === false) {
			return '';
		}

		return $value;
	}//end previousLogin()

	/**
	 * A salutation as served: trimmed, at most 100 characters, '' for a value
	 * that is no text or only digits (a number is never a way to address someone).
	 *
	 * @param mixed $value The account's salutation.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-session-serves-the-persons-salutation
	 */
	public function salutation(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		$text = mb_substr(trim($value), 0, 100);

		if (ctype_digit($text) === true) {
			return '';
		}

		return $text;
	}//end salutation()

	/**
	 * The salutation per language (`en` => 'Ms Van Dam'), empty ones left out.
	 *
	 * @param array<string, mixed>|null $account The person's portal account, or null.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-session-serves-the-persons-salutation
	 */
	public function salutations(?array $account): array {
		$values = ($account['salutations'] ?? null);
		if (is_array($values) === false) {
			return [];
		}

		$served = [];
		foreach ($values as $language => $value) {
			$text = $this->salutation(value: $value);
			if (is_string($language) === true && preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})?$/', $language) === 1 && $text !== '') {
				$served[$language] = $text;
			}
		}

		return $served;
	}//end salutations()

	/**
	 * The company the signed-in person acts for, or '' when none is known.
	 *
	 * An app that invites a person for a company writes the company's display
	 * name as an `organisationName` claim on the account, in its own claim
	 * namespace (`claims.<appId>.organisationName`), next to the claim its
	 * collections scope by. The first non-empty one is served, trimmed and at
	 * most 200 characters. The portal's own organisation slug is a tenant,
	 * not this company, and is never used here.
	 *
	 * @param array<string, mixed>|null $account The person's portal account, or null.
	 *
	 * @return string The company's name, or ''.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-session-names-the-company-the-person-acts-for
	 */
	public function organisationName(?array $account): string {
		$name = (string)($this->organisationClaims(account: $account)['organisationName'] ?? '');

		return mb_substr(trim($name), 0, 200);
	}//end organisationName()

	/**
	 * The claims of the app that names the company the person acts for: the
	 * first claim namespace with a non-empty `organisationName`, or [].
	 *
	 * @param array<string, mixed>|null $account The person's portal account, or null.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-session-names-the-company-the-person-acts-for
	 */
	private function organisationClaims(?array $account): array {
		$claims = ($account['claims'] ?? null);
		if (is_array($claims) === false) {
			return [];
		}

		foreach ($claims as $appClaims) {
			if (is_array($appClaims) === true
				&& is_string($appClaims['organisationName'] ?? null) === true
				&& trim($appClaims['organisationName']) !== ''
			) {
				return $appClaims;
			}
		}

		return [];
	}//end organisationClaims()

	/**
	 * What the company's claims say, by claim name: every text or number
	 * claim of the namespace that names the company, trimmed and at most 200
	 * characters, an empty one left out. A portal words a line from them
	 * (`greetingLine`, "ingelogd voor {organisationName}, KVK-nummer
	 * {kvkNumber}"). They are the signed-in person's own account claims;
	 * nothing of another account is served.
	 *
	 * @param array<string, mixed>|null $account The person's portal account, or null.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-session-serves-the-companys-claims-req-pis-gl-001
	 */
	public function organisationFacts(?array $account): array {
		$facts = [];
		foreach ($this->organisationClaims(account: $account) as $name => $value) {
			if (is_string($name) === false || preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $name) !== 1) {
				continue;
			}

			if (is_string($value) === false && is_int($value) === false) {
				continue;
			}

			$text = trim((string)$value);
			if ($text !== '') {
				$facts[$name] = mb_substr($text, 0, 200);
			}
		}

		return $facts;
	}//end organisationFacts()

	/**
	 * The branch the session acts for and whether it is restricted to it (signin-eherkenning-branch).
	 *
	 * @param array<string, mixed> $subject The resolved session subject.
	 *
	 * @return array{branch: string, branchRestricted: bool} The two session fields.
	 *
	 * @spec openspec/changes/archive/2026-09-30-signin-eherkenning-branch/tasks.md#T02
	 */
	public function branch(array $subject): array {
		return [
			'branch'           => (string)($subject['branch'] ?? ''),
			'branchRestricted' => (($subject['branchRestricted'] ?? false) === true),
		];
	}//end branch()
}//end class
