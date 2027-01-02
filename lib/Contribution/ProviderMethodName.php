<?php

/**
 * Portaliq Provider Method Name
 *
 * Which method names a manifest may declare for a contributing app's provider
 * (timeline, messages, documents, steps, message box). The name comes from a
 * manifest, so it is held to a plain identifier and never to a method the
 * provider contract already gives a meaning.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * The rule a declared provider method name must meet.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
final class ProviderMethodName {
	/**
	 * The contract's own methods, which a declared name may never take.
	 */
	private const RESERVED = ['getContribution', 'getAudience', 'getAudiences', 'getPublicIndex'];

	/**
	 * Whether a declared name is one portaliq may call.
	 *
	 * @param mixed $name The declared provider method name.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md
	 */
	public static function accepts(mixed $name): bool {
		if (is_string($name) === false || preg_match('/^[a-z][A-Za-z0-9]*$/', $name) !== 1) {
			return false;
		}

		return in_array($name, self::RESERVED, true) === false;
	}//end accepts()
}//end class
