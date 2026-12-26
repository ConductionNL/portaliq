<?php

/**
 * Portaliq Portal Greeting Line Facts
 *
 * The facts a portal's greeting line takes from the client's own rows (board
 * commonground/PtStart: "· noorderwaard.commonground.nu · pakket Gemeente ·
 * laatste controle 09.12 uur"), held to a fixed shape: per placeholder name,
 * at most four, a source as a key figure's, the field of the first row to say
 * and an optional format.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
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
 * @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's `greetingLineFacts` to a fixed shape.
 *
 * @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
 */
class PortalGreetingLineFacts {

	/**
	 * At most this many row facts in one line.
	 */
	public const MAX_FACTS = 4;

	/**
	 * A placeholder name, as the line's braces take it.
	 */
	private const NAME_PATTERN = '/^[A-Za-z][A-Za-z0-9_]{0,63}$/';

	/**
	 * A row field: identifiers joined by dots.
	 */
	private const FIELD_PATTERN = '/^[A-Za-z0-9_-]{1,64}(\.[A-Za-z0-9_-]{1,64}){0,3}$/';

	/**
	 * Holds the facts to a fixed shape.
	 *
	 * @param PortalOverviewFigures $figures The figures' source rules.
	 */
	public function __construct(
		private readonly PortalOverviewFigures $figures=new PortalOverviewFigures(),
	) {
	}//end __construct()

	/**
	 * A portal's `greetingLineFacts`, each fact with a source and a field.
	 *
	 * @param mixed $facts The declared facts.
	 *
	 * @return array<string, array<string, mixed>> The facts per placeholder name.
	 *
	 * @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
	 */
	public function project(mixed $facts): array {
		if (is_array($facts) === false || array_is_list($facts) === true) {
			return [];
		}

		$out = [];
		foreach (array_slice($facts, 0, self::MAX_FACTS, true) as $name => $fact) {
			$one = $this->fact(name: (string)$name, fact: $fact);
			if ($one !== null) {
				$out[(string)$name] = $one;
			}
		}

		return $out;
	}//end project()

	/**
	 * One fact, or null without a good name, a source or a field.
	 *
	 * @param string $name The placeholder name.
	 * @param mixed  $fact The declared fact.
	 *
	 * @return array<string, mixed>|null The fact.
	 */
	private function fact(string $name, mixed $fact): ?array {
		if (self::isFact(name: $name, fact: $fact) === false) {
			return null;
		}

		$source = $this->figures->source(source: ($fact['source'] ?? null));
		$field  = self::field(fact: $fact);
		if ($source === null || $field === null) {
			return null;
		}

		return ['source' => $source, 'field' => $field, ...self::format(fact: $fact)];
	}//end fact()

	/**
	 * A fact's format: `time`, or none.
	 *
	 * @param array<mixed> $fact The declared fact.
	 *
	 * @return array<string, string> `['format' => 'time']`, or [].
	 */
	private static function format(array $fact): array {
		if (($fact['format'] ?? '') === 'time') {
			return ['format' => 'time'];
		}

		return [];
	}//end format()

	/**
	 * Whether a declaration has a placeholder name and is an object.
	 *
	 * @param string $name The placeholder name.
	 * @param mixed  $fact The declared fact.
	 *
	 * @return bool True when it may be a fact.
	 *
	 * @psalm-assert-if-true array<mixed> $fact
	 * @phpstan-assert-if-true array<mixed> $fact
	 */
	private static function isFact(string $name, mixed $fact): bool {
		return preg_match(self::NAME_PATTERN, $name) === 1 && is_array($fact) === true;
	}//end isFact()

	/**
	 * A fact's row field, or null when it is no field name.
	 *
	 * @param array<mixed> $fact The declared fact.
	 *
	 * @return string|null The field.
	 */
	private static function field(array $fact): ?string {
		$field = ($fact['field'] ?? '');
		if (is_string($field) === false || preg_match(self::FIELD_PATTERN, $field) !== 1) {
			return null;
		}

		return $field;
	}//end field()
}//end class
