<?php

/**
 * The own rows a portal's page head is filled from.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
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
 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * A page head's `rows`: the collections of the visitor's own data whose first
 * row fills the head's `filledTitle` and `filledLede`.
 *
 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
 */
class PortalHeadRows {

	/**
	 * A field name a template may carry as a placeholder.
	 */
	private const FIELD = '/^[A-Za-z_][A-Za-z0-9_]{0,63}$/';

	/**
	 * The collections whose first own row fills the head's `filledTitle` and
	 * `filledLede` (board commonground/PtInvoices: "€ 1.340 per maand" from
	 * the client's contract, the billing e-mail in the lede from the client's
	 * organisation): each an `app` and a `collection` id, at most three;
	 * anything else is left out.
	 *
	 * @param mixed $rows The head's `rows`.
	 *
	 * @return array<int, array<string, mixed>> The collections, each with its `every` rule, `counts` and `sizes` rules when it has whole ones.
	 *
	 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
	 */
	public function project(mixed $rows): array {
		if (is_array($rows) === false) {
			return [];
		}

		$out = [];
		foreach ($rows as $one) {
			if (is_array($one) === false) {
				continue;
			}

			$app        = $this->trimmed(value: ($one['app'] ?? ''));
			$collection = $this->trimmed(value: ($one['collection'] ?? ''));
			if (preg_match('/^[a-z][a-z0-9_-]{0,63}$/', $app) === 1
				&& preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $collection) === 1
			) {
				$out[] = array_merge(['app' => $app, 'collection' => $collection], $this->ruleParts(one: $one));
			}

			if (count($out) === 3) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * The head's templates filled from own rows (`filledEyebrow`,
	 * `filledTitle`, `filledLede`): one template as trimmed text, or a list of up to three
	 * tried in order (board commonground/PtInvoices "€ 1.340 per maand, alles
	 * betaald", else "€ 1.340 per maand"); empty ones are left out.
	 *
	 * @param array<mixed> $head The head, or one language of it.
	 *
	 * @return array<string, string|list<string>> The templates by key.
	 *
	 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-say-what-holds-for-every-own-row
	 */
	public function templates(array $head): array {
		$out = [];
		foreach (['filledEyebrow', 'filledTitle', 'filledLede'] as $key) {
			$given = ($head[$key] ?? null);
			if (is_array($given) === true) {
				$list = array_slice($this->texts(given: $given), 0, 4);
				if ($list !== []) {
					$out[$key] = $list;
				}

				continue;
			}

			if ($this->trimmed(value: $given) !== '') {
				$out[$key] = $this->trimmed(value: $given);
			}
		}

		return $out;
	}//end templates()

	/**
	 * A row's `every` rule: the word (`word`, `words` per language) the site
	 * sets under the field `as` when every own row of the collection holds one
	 * of `values` (at most ten) in `field`; nothing unless all are set.
	 *
	 * @param mixed $every The row's `every`.
	 *
	 * @return array<string, array<string, mixed>> `['every' => rule]`, or empty.
	 *
	 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-say-what-holds-for-every-own-row
	 */
	private function every(mixed $every): array {
		if (is_array($every) === false) {
			return [];
		}

		$field  = $this->trimmed(value: ($every['field'] ?? ''));
		$as     = $this->trimmed(value: ($every['as'] ?? ''));
		$word   = $this->trimmed(value: ($every['word'] ?? ''));
		$values = array_slice($this->texts(given: (array) ($every['values'] ?? [])), 0, 10);
		$names  = preg_match(self::FIELD, $field) === 1 && preg_match(self::FIELD, $as) === 1;
		if ($names === false || $values === [] || $word === '') {
			return [];
		}

		$words = $this->words(given: ($every['words'] ?? null));
		return ['every' => ['field' => $field, 'values' => $values, 'as' => $as, 'word' => $word, 'words' => $words]];
	}//end every()

	/**
	 * A row's whole rules: its `every`, `counts` and `sizes`, each only when it
	 * has one.
	 *
	 * @param array<mixed> $one The row as given.
	 *
	 * @return array<string, mixed> The rules by name.
	 *
	 * @spec openspec/changes/page-head-list-sizes/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-name-how-many-items-a-list-of-the-visitors-own-row-holds
	 */
	private function ruleParts(array $one): array {
		return array_merge(
			$this->every(every: ($one['every'] ?? null)),
			array_filter(
				[
					'counts' => $this->rules(given: ($one['counts'] ?? null), rule: fn (array $rule): ?array => $this->countRule(rule: $rule)),
					'sizes'  => $this->rules(given: ($one['sizes'] ?? null), rule: fn (array $rule): ?array => $this->sizeRule(rule: $rule)),
				]
			)
		);
	}//end ruleParts()

	/**
	 * A list of rules: each entry held to its shape by `rule`, at most three,
	 * a rule that is not whole left out.
	 *
	 * @param mixed    $given The row's list of rules.
	 * @param callable $rule  One entry to its whole rule, or null.
	 *
	 * @return list<array<string, mixed>> The whole rules, empty when none.
	 *
	 * @spec openspec/changes/page-head-row-counts/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-count-the-visitors-own-rows-per-state
	 */
	private function rules(mixed $given, callable $rule): array {
		$entries = array_filter((array) $given, 'is_array');
		$kept    = array_filter(array_map($rule, $entries), fn (?array $one): bool => $one !== null);
		return array_slice(array_values($kept), 0, 3);
	}//end rules()

	/**
	 * One `counts` rule: the number of own rows whose `field` holds one of
	 * `values` (at most ten), which the site sets under the field `as` (board
	 * commonground/PtTickets "4 open, 1 wacht op jou").
	 *
	 * @param array<mixed> $rule The rule as given.
	 *
	 * @return array<string, mixed>|null The whole rule, or null.
	 *
	 * @spec openspec/changes/page-head-row-counts/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-count-the-visitors-own-rows-per-state
	 */
	private function countRule(array $rule): ?array {
		$field  = $this->trimmed(value: ($rule['field'] ?? ''));
		$as     = $this->trimmed(value: ($rule['as'] ?? ''));
		$values = array_slice($this->texts(given: (array) ($rule['values'] ?? [])), 0, 10);
		if (preg_match(self::FIELD, $field) !== 1 || preg_match(self::FIELD, $as) !== 1 || $values === []) {
			return null;
		}

		return ['field' => $field, 'values' => $values, 'as' => $as];
	}//end countRule()

	/**
	 * One `sizes` rule: the number of items in the list `field` of the first
	 * own row, which the site sets under the field `as`, as a word when
	 * `spelled` is true (board conduction/PtEnvironment "met zeven apps"), and
	 * under `asOne` instead when the list holds one item and the rule names it.
	 *
	 * @param array<mixed> $rule The rule as given.
	 *
	 * @return array<string, mixed>|null The whole rule, or null.
	 *
	 * @spec openspec/changes/page-head-list-sizes/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-name-how-many-items-a-list-of-the-visitors-own-row-holds
	 * @spec openspec/changes/page-head-list-size-one/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-name-a-list-of-one-item-in-the-singular
	 */
	private function sizeRule(array $rule): ?array {
		$field = $this->trimmed(value: ($rule['field'] ?? ''));
		$as    = $this->trimmed(value: ($rule['as'] ?? ''));
		if (preg_match(self::FIELD, $field) !== 1 || preg_match(self::FIELD, $as) !== 1) {
			return null;
		}

		$out   = ['field' => $field, 'as' => $as, 'spelled' => (($rule['spelled'] ?? false) === true)];
		$asOne = $this->trimmed(value: ($rule['asOne'] ?? ''));
		if (preg_match(self::FIELD, $asOne) === 1) {
			$out['asOne'] = $asOne;
		}

		return $out;
	}//end sizeRule()

	/**
	 * The texts of a list, trimmed, without empty ones or non-strings.
	 *
	 * @param array<mixed> $given The list.
	 *
	 * @return list<string> The texts.
	 */
	private function texts(array $given): array {
		return array_values(array_filter(array_map(fn ($one): string => $this->trimmed(value: $one), $given)));
	}//end texts()

	/**
	 * Words per language: keys are language tags, values trimmed text.
	 *
	 * @param mixed $given The words.
	 *
	 * @return array<string, string> The words that are set.
	 */
	private function words(mixed $given): array {
		$out = [];
		foreach ((array) $given as $lang => $text) {
			if (is_string($lang) === true && $this->trimmed(value: $text) !== '') {
				$out[$lang] = $this->trimmed(value: $text);
			}
		}

		return $out;
	}//end words()

	/**
	 * A value as trimmed text, or empty when it is no string.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function trimmed(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end trimmed()
}//end class
