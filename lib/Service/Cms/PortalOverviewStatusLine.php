<?php

/**
 * Portaliq Portal Overview Status Line
 *
 * The status line a greeting block says under the greeting from the client's
 * own rows (board conduction/PtHome: "Je omgeving draait. Eén ticket wacht
 * op je antwoord en één factuur vervalt deze maand."), held to a fixed shape:
 * at most three sentences of at most four clauses, each clause a `source`
 * (as a key figure's), an optional `inMonth` date field and `when` rules
 * in the shape of a figure's `stateRules`: a `state` (per language in
 * `states`) said while the clause's number is `from` or more and `below`
 * the other bound.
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
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a greeting block's status line to a fixed shape.
 *
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
 */
class PortalOverviewStatusLine {

	/**
	 * At most this many sentences in one status line.
	 */
	public const MAX_SENTENCES = 3;

	/**
	 * At most this many clauses in one sentence.
	 */
	public const MAX_CLAUSES = 4;

	/**
	 * A clause's `inMonth` date field: identifiers joined by dots.
	 */
	private const FIELD_PATTERN = '/^[A-Za-z0-9_-]{1,64}(\.[A-Za-z0-9_-]{1,64}){0,3}$/';

	/**
	 * Holds the status line to a fixed shape.
	 *
	 * @param PortalOverviewFigures  $figures The figures' source rules.
	 * @param PortalFigureStateRules $rules   The rules a clause words its number with.
	 */
	public function __construct(
		private readonly PortalOverviewFigures $figures=new PortalOverviewFigures(),
		private readonly PortalFigureStateRules $rules=new PortalFigureStateRules(),
	) {
	}//end __construct()

	/**
	 * A greeting block's `statusLine` and `headingState`, each when it says anything.
	 *
	 * @param array<mixed> $block The declared greeting block.
	 *
	 * @return array<string, mixed> `['statusLine' => [...], 'headingState' => [...]]`, either or neither.
	 *
	 * @spec openspec/changes/greeting-heading-state/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-may-say-a-state-after-the-name
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
	 */
	public function project(array $block): array {
		$out   = $this->statusLine(sentences: ($block['statusLine'] ?? null));
		$state = $this->clause(clause: ($block['headingState'] ?? null));
		if ($state !== null) {
			// The state said after the greeting (board commonground/PtStart).
			$out['headingState'] = $state;
		}

		return $out;
	}//end project()

	/**
	 * The status line's sentences that can stand.
	 *
	 * @param mixed $sentences The declared `statusLine`.
	 *
	 * @return array<string, mixed> `['statusLine' => [...]]`, or [].
	 */
	private function statusLine(mixed $sentences): array {
		if (is_array($sentences) === false || array_is_list($sentences) === false) {
			return [];
		}

		$out = $this->sentences(sentences: $sentences);
		if ($out === []) {
			return [];
		}

		return ['statusLine' => $out];
	}//end statusLine()

	/**
	 * The sentences that can stand, at most MAX_SENTENCES.
	 *
	 * @param list<mixed> $sentences The declared sentences.
	 *
	 * @return list<list<array<string, mixed>>> The sentences.
	 */
	private function sentences(array $sentences): array {
		$out = [];
		foreach (array_slice($sentences, 0, self::MAX_SENTENCES) as $clauses) {
			$sentence = $this->sentence(clauses: $clauses);
			if ($sentence !== []) {
				$out[] = $sentence;
			}
		}

		return $out;
	}//end sentences()

	/**
	 * One sentence: its clauses that can stand.
	 *
	 * @param mixed $clauses The declared clauses.
	 *
	 * @return list<array<string, mixed>> The clauses.
	 */
	private function sentence(mixed $clauses): array {
		if (is_array($clauses) === false || array_is_list($clauses) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice($clauses, 0, self::MAX_CLAUSES) as $clause) {
			$one = $this->clause(clause: $clause);
			if ($one !== null) {
				$out[] = $one;
			}
		}

		return $out;
	}//end sentence()

	/**
	 * One clause, or null without a source or a rule with a text.
	 *
	 * @param mixed $clause The declared clause.
	 *
	 * @return array<string, mixed>|null The clause.
	 */
	private function clause(mixed $clause): ?array {
		if (is_array($clause) === false) {
			return null;
		}

		$source = $this->figures->source(source: ($clause['source'] ?? null));
		$when   = $this->rules->project(rules: ($clause['when'] ?? null));
		if ($source === null || $when === []) {
			return null;
		}

		return array_merge(['source' => $source], $this->options(clause: $clause), ['when' => $when]);
	}//end clause()

	/**
	 * A clause's well-formed options: its `inMonth` date field and `silentWhenEmpty`, each only when set.
	 *
	 * @param array<string, mixed> $clause The declared clause.
	 *
	 * @return array<string, mixed> The options it keeps.
	 */
	private function options(array $clause): array {
		$options = [];
		$inMonth = ($clause['inMonth'] ?? '');
		if (is_string($inMonth) === true && preg_match(self::FIELD_PATTERN, $inMonth) === 1) {
			$options['inMonth'] = $inMonth;
		}

		// A clause that counts problems says nothing while its collection holds no rows at all.
		if (($clause['silentWhenEmpty'] ?? false) === true) {
			$options['silentWhenEmpty'] = true;
		}

		return $options;
	}//end options()
}//end class
