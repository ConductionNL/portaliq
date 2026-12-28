<?php

/**
 * Portaliq Session Claims
 *
 * The subject and the case reference a validated session token's claims
 * name, shaped the way PortalSessionService answers them.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Service\Branch\BranchNumber;
use OCA\Portaliq\Service\Signin\YiviAttributes;

/**
 * Shapes a validated token's claims, for PortalSessionService only.
 *
 * @internal
 *
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T1
 */
final class SessionClaims {

	/**
	 * The shape of a portal slug a session may be bound to (portal-scoping-and-auth Task 4).
	 *
	 * @var string
	 */
	public const PORTAL_SLUG = '/^[a-z0-9][a-z0-9-]{0,62}$/D';
	/**
	 * The server-derived subject of a live session's claims.
	 *
	 * @param array<string, mixed> $claims The live session's claims.
	 * @param string               $trust  The claims' trust, as PortalSessionService::normaliseTrust() reads it.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T1
	 */
	public function subject(array $claims, string $trust): array {
		return [
			'subjectRef' => (string)($claims['sub'] ?? ''),
			'audience' => (string)($claims['audience'] ?? ''),
			'organisation' => (string)($claims['organisation'] ?? ''),
			'trust' => $trust,
			'roles' => (array)($claims['roles'] ?? []),
			'jti' => (string)($claims['jti'] ?? ''),
			// The ORIGIN login's timestamp (portal-session-hardening-v2) — 0
			// for a token minted before this claim existed, which refreshSession()
			// treats as "cannot establish an origin" and refuses (fail-closed).
			'authTime' => (int)($claims['authTime'] ?? 0),
		] + $this->branch(claims: $claims) + [
			// Change signin-session-idle-warning-and-sso: the OIDC provider
			// ('' for none) and when this bearer expires.
			// and the way in of a broker login ('' for none), for the Beveiliging card.
			...self::wayOf(claims: $claims),
			'expiresAt' => (int)($claims['exp'] ?? 0),
			// Change site-mandates-the-represented-manage D8: the company an
			// eHerkenning session signs in for ('' for none).
			'kvk' => $this->kvk(claims: $claims),
			// Change resident-identity-in-forms T05: what a Yivi login
			// disclosed, re-read through the same filter it was signed with.
			'attributes' => (new YiviAttributes())->disclosed(claim: ($claims['attributes'] ?? null)),
			// Change portal-scoping-and-auth Task 4: the portal the session
			// was minted on ('' for a session bound to no portal).
			'portal' => $this->portal(claims: $claims),
		];
	}//end subject()

	/**
	 * The OIDC provider and the broker way in the claims carry, '' for none.
	 *
	 * @param array<string, mixed> $claims The live session's claims.
	 *
	 * @return array{provider: string, wayIn: string}
	 */
	private static function wayOf(array $claims): array {
		return ['provider' => (string)($claims['provider'] ?? ''), 'wayIn' => (string)($claims['wayIn'] ?? '')];
	}//end wayOf()

	/**
	 * The signed portal slug, or '' when absent or malformed.
	 *
	 * @param array<string, mixed> $claims The live session's claims.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
	 */
	private function portal(array $claims): string {
		$portal = ($claims['portal'] ?? '');
		if (is_string($portal) === false || preg_match(self::PORTAL_SLUG, $portal) !== 1) {
			return '';
		}

		return $portal;
	}//end portal()

	/**
	 * The signed KVK number, or '' when absent or not eight digits.
	 *
	 * @param array<string, mixed> $claims The live session's claims.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-mandates-the-represented-manage/tasks.md#t0
	 */
	private function kvk(array $claims): string {
		$kvk = ($claims['kvk'] ?? '');
		if (is_string($kvk) === false || preg_match('/^\d{8}$/D', $kvk) !== 1) {
			return '';
		}

		return $kvk;
	}//end kvk()

	/**
	 * The reference fields of a reference session's claims.
	 *
	 * @param array<string, mixed> $claims The reference session's claims.
	 *
	 * @return array{subjectRef: string, organisation: string, caseReference: string, register: string, schema: string, jti: string}
	 *
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T1
	 */
	public function reference(array $claims): array {
		return [
			'subjectRef' => (string)($claims['sub'] ?? ''),
			'organisation' => (string)($claims['organisation'] ?? ''),
			'caseReference' => (string)($claims['caseReference'] ?? ''),
			'register' => (string)($claims['register'] ?? ''),
			'schema' => (string)($claims['schema'] ?? ''),
			'jti' => (string)($claims['jti'] ?? ''),
		];
	}//end reference()

	/**
	 * Change signin-eherkenning-branch: the branch in effect ('' for none)
	 * and whether the login restricted the session to it.
	 *
	 * @param array<string, mixed> $claims The live session's claims.
	 *
	 * @return array{branch: string, branchRestricted: bool}
	 */
	private function branch(array $claims): array {
		return [
			'branch' => (new BranchNumber())->normalise(value: ($claims['branch'] ?? null)),
			'branchRestricted' => (($claims['branchRestricted'] ?? false) === true && ($claims['branch'] ?? '') !== ''),
		];
	}//end branch()
}//end class
