<?php

/**
 * Portaliq SensitiveActionKeys
 *
 * An endpoint action may declare `sensitive: true`: its answer holds a value
 * shown once, such as a password handed over to a client (keepiq
 * portal-handover). Portaliq then relays the answer without storing,
 * caching or logging it, and the site shows it in a reveal block that hides
 * after `hideAfterSeconds` (10 to 600, default 60).
 *
 * Only `true` marks an action sensitive. A sensitive action needs an
 * instance-local endpoint and is never anonymous: without both the flag and
 * its timer are dropped and the anonymous flag goes, so a sensitive answer
 * can never reach someone who is not signed in.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCA\Portaliq\Kernel\LocalEndpoint;

/**
 * Keeps a well-formed sensitive flag and its timer on an action.
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */
final class SensitiveActionKeys {

	/**
	 * Seconds a revealed value stays on screen when the action names none.
	 */
	public const DEFAULT_SECONDS = 60;

	/**
	 * The shortest and longest a value may stay on screen.
	 */
	private const MIN_SECONDS = 10;

	private const MAX_SECONDS = 600;

	/**
	 * The action with its sensitive keys kept, or dropped when malformed.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array<string, mixed>
	 */
	public function apply(array $action): array {
		$declared = ($action['sensitive'] ?? null);
		$seconds  = ($action['hideAfterSeconds'] ?? null);
		unset($action['sensitive'], $action['hideAfterSeconds']);

		if ($declared !== true || (new LocalEndpoint())->isLocal(endpoint: ($action['endpoint'] ?? null)) === false) {
			return $action;
		}

		unset($action['anonymous']);
		$action['sensitive']        = true;
		$action['hideAfterSeconds'] = self::DEFAULT_SECONDS;
		if (is_int($seconds) === true && $seconds >= self::MIN_SECONDS && $seconds <= self::MAX_SECONDS) {
			$action['hideAfterSeconds'] = $seconds;
		}

		return $action;
	}//end apply()

	/**
	 * Whether a normalised action is sensitive.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return bool
	 */
	public static function isSensitive(array $action): bool {
		return ($action['sensitive'] ?? null) === true;
	}//end isSensitive()
}//end class
