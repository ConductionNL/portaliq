<?php

/**
 * Portal Greeting Line Parts
 *
 * The parts of a portal's greeting line beyond its words: the placeholders
 * set in bold (greetingLineStrong) and the facts read from the client's rows
 * (greetingLineFacts).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Projects the bold names and row facts of a portal's greeting line.
 *
 * @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
 */
final class PortalGreetingLineParts {

	/**
	 * The parts of the greeting line beyond its words: the placeholders set
	 * in bold and the facts read from the client's rows.
	 *
	 * @param array<string, mixed> $portal The portal.
	 *
	 * @return array{greetingLineStrong: array<int, string>, greetingLineFacts: array<string, array<string, mixed>>}
	 *
	 * @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
	 */
	public function project(array $portal): array {
		return [
			'greetingLineStrong' => $this->placeholderNames(names: ($portal['greetingLineStrong'] ?? null)),
			'greetingLineFacts'  => (new PortalGreetingLineFacts())->project(facts: ($portal['greetingLineFacts'] ?? null)),
		];
	}//end project()

	/**
	 * The placeholder names a portal sets in bold in the greeting line: names
	 * as the line's braces take them, each once, at most ten.
	 *
	 * @param mixed $names The portal's `greetingLineStrong`.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-set-values-in-the-greeting-line-in-bold
	 */
	private function placeholderNames(mixed $names): array {
		if (is_array($names) === false) {
			return [];
		}

		$out = [];
		foreach ($names as $name) {
			if (is_string($name) === true && preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name) === 1 && in_array($name, $out, true) === false) {
				$out[] = $name;
			}
		}

		return array_slice($out, 0, 10);
	}//end placeholderNames()
}//end class
