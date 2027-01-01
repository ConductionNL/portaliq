<?php

/**
 * Portaliq Verified Session Claims
 *
 * The claims of the portal sessions admitted in this request, kept for the
 * readers that scope a collection or an action by a session claim
 * (`session.kvk`, `session.nextcloudUser`). Only
 * the bearer resolver records a subject, after it validated and admitted the
 * session; a subject reference it never admitted answers nothing.
 *
 * @category Service
 * @package  OCA\Portaliq\Kernel\Support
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
 * @spec openspec/changes/archive/2026-11-29-scope-by-the-session-company/tasks.md#1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Kernel\Support;

/**
 * Request-scoped: PHP keeps static state for one request only, so every
 * instance in a request sees the sessions BearerSessionResolver admitted in
 * that request and nothing from another.
 *
 * @spec openspec/changes/archive/2026-11-29-scope-by-the-session-company/tasks.md#1
 */
final class VerifiedSessionClaims {

	/**
	 * The address prefix that names a session claim instead of an app's account claim.
	 *
	 * @var string
	 */
	public const PREFIX = 'session.';

	/**
	 * The provider of a session signed in with the resident's own Nextcloud account.
	 *
	 * @var string
	 */
	private const NEXTCLOUD_PROVIDER = 'nextcloud';

	/**
	 * The admitted sessions' claims (KVK number, provider), per subject reference.
	 *
	 * @var array<string, array{subjectRef: string, kvk: string, provider: string}>
	 */
	private static array $sessions = [];

	/**
	 * Record an admitted session's subject.
	 *
	 * @param array<string, mixed> $subject The subject the resolver admitted.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-scope-by-the-session-company/tasks.md#1
	 */
	public function remember(array $subject): void {
		$subjectRef = (string)($subject['subjectRef'] ?? '');
		if ($subjectRef === '') {
			return;
		}

		self::$sessions[$subjectRef] = [
			'subjectRef' => $subjectRef,
			'kvk' => $this->kvkOf(subject: $subject),
			'provider' => (string)($subject['provider'] ?? ''),
		];
	}//end remember()

	/**
	 * Forget every admitted session (a worker that serves more than one request, and tests).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-scope-by-the-session-company/tasks.md#1
	 */
	public function forget(): void {
		self::$sessions = [];
	}//end forget()

	/**
	 * Whether a scope claim address names a session claim.
	 *
	 * @param string $scopeClaim The declared scope claim.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-29-scope-by-the-session-company/tasks.md#2
	 */
	public function names(string $scopeClaim): bool {
		return str_starts_with($scopeClaim, self::PREFIX) === true;
	}//end names()

	/**
	 * A session claim's value for a subject this request admitted, or null.
	 *
	 * @param string $scopeClaim The declared scope claim (`session.<name>`).
	 * @param string $subjectRef The subject reference the read is for.
	 *
	 * @return string|null Null when the subject was not admitted in this
	 *                     request, the session carries no such value, or the
	 *                     name is not a defined session claim.
	 *
	 * @spec openspec/changes/archive/2026-11-29-scope-by-the-session-company/tasks.md#2
	 */
	public function valueFor(string $scopeClaim, string $subjectRef): ?string {
		if ($subjectRef === '' || isset(self::$sessions[$subjectRef]) === false) {
			return null;
		}

		return $this->valueOf(scopeClaim: $scopeClaim, subject: self::$sessions[$subjectRef]);
	}//end valueFor()

	/**
	 * A session claim's value from a resolved subject, or null.
	 *
	 * `session.kvk` is the session's eight-digit KVK number. `session.nextcloudUser`
	 * is the Nextcloud user id of a session signed in with the resident's own
	 * Nextcloud account, so an app can check that the signed-in resident is a
	 * given Nextcloud user; any other session has none.
	 *
	 * @param string               $scopeClaim The declared scope claim (`session.<name>`).
	 * @param array<string, mixed> $subject    The subject resolved from the verified bearer.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-scope-by-the-session-company/tasks.md#2
	 */
	public function valueOf(string $scopeClaim, array $subject): ?string {
		$value = match ($scopeClaim) {
			self::PREFIX . 'kvk' => $this->kvkOf(subject: $subject),
			self::PREFIX . 'nextcloudUser' => $this->nextcloudUserOf(subject: $subject),
			default => '',
		};

		if ($value === '') {
			return null;
		}

		return $value;
	}//end valueOf()

	/**
	 * The Nextcloud user id of a session signed in with the resident's own Nextcloud account, else ''.
	 *
	 * @param array<string, mixed> $subject The subject.
	 *
	 * @return string
	 */
	private function nextcloudUserOf(array $subject): string {
		$subjectRef = ($subject['subjectRef'] ?? '');
		if (($subject['provider'] ?? '') !== self::NEXTCLOUD_PROVIDER || is_string($subjectRef) === false) {
			return '';
		}

		return $subjectRef;
	}//end nextcloudUserOf()

	/**
	 * The subject's KVK number when it is eight digits, else ''.
	 *
	 * @param array<string, mixed> $subject The subject.
	 *
	 * @return string
	 */
	private function kvkOf(array $subject): string {
		$kvk = ($subject['kvk'] ?? '');
		if (is_string($kvk) === false || preg_match('/^\d{8}$/D', $kvk) !== 1) {
			return '';
		}

		return $kvk;
	}//end kvkOf()
}//end class
