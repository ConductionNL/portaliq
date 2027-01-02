<?php

/**
 * Portaliq Portal Block Layout Facts
 *
 * The order a detail block draws its facts in (`fieldOrder`) and the facts
 * it reads as one (`joinFacts`), as board rijkshuisstijl/PtCase draws 'Uw
 * verzoek': Periode as one line ('1 januari 2025 tot 1 november 2026'),
 * Contact after Behandeld door. A name is a field, or `<field>:<label>` for
 * one fact of a field of facts (`format: facts`) by the label it is stored
 * under. Each key is held to a fixed shape; anything else is left out.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-order-a-detail-blocks-facts-and-read-some-as-one
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a detail block's fieldOrder and joinFacts to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-order-a-detail-blocks-facts-and-read-some-as-one
 */
class PortalBlockLayoutFacts {

	/**
	 * A field name, optionally with one fact's stored label after a colon.
	 */
	public const NAME = '/^[A-Za-z_][A-Za-z0-9_]{0,79}(:[^\x00-\x1f\x7f]{1,80})?$/u';

	/**
	 * A field name alone.
	 */
	private const FIELD = '/^[A-Za-z_][A-Za-z0-9_]{0,79}$/';

	/**
	 * At most this many names in an order.
	 */
	private const MAX_ORDER = 20;

	/**
	 * At most this many joins in a block.
	 */
	private const MAX_JOINS = 5;

	/**
	 * A join reads two to this many facts as one.
	 */
	private const MAX_JOINED = 4;

	/**
	 * A label or a template is at most this long.
	 */
	private const TEXT_LENGTH = 120;

	/**
	 * The detail block's fieldOrder and joinFacts, each only when kept.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, mixed> The fieldOrder, joinFacts, kindRoutes, apartFields, omitActions and the copy flags.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows
	 * @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md
	 */
	public function forEntry(array $entry): array {
		$out = [
			'fieldOrder'  => $this->order(order: ($entry['fieldOrder'] ?? null)),
			'joinFacts'   => $this->joins(joins: ($entry['joinFacts'] ?? null)),
			'kindRoutes'  => $this->kindRoutes(routes: ($entry['kindRoutes'] ?? null)),
			'apartFields' => $this->apart(fields: ($entry['apartFields'] ?? null)),
			'omitActions' => $this->apart(fields: ($entry['omitActions'] ?? null)),
			'fieldWords'  => (new PortalBlockLayoutFieldWords())->forWords(words: ($entry['fieldWords'] ?? null)),
		];

		// The copy flags (`again`, `quietWhenNoFacts`) of a second copy of the block.
		return array_merge(
			array_filter($out, static fn (array $kept): bool => $kept !== []),
			(new PortalBlockLayoutCopyFlags())->forEntry(entry: $entry)
		);
	}//end forEntry()

	/**
	 * The kept joins, at most MAX_JOINS.
	 *
	 * @param mixed $joins The joinFacts as stored.
	 *
	 * @return array<int, array<string, mixed>> The kept joins.
	 */
	private function joins(mixed $joins): array {
		if (is_array($joins) === false) {
			return [];
		}

		$kept = array_filter(
			array_map(fn (mixed $join): array => $this->join(join: $join), array_values($joins)),
			static fn (array $one): bool => $one !== []
		);

		return array_slice(array_values($kept), 0, self::MAX_JOINS);
	}//end joins()

	/**
	 * The fields drawn apart, without a colon in their name.
	 *
	 * @param mixed $fields The apartFields as stored.
	 *
	 * @return array<int, string> The kept names.
	 */
	private function apart(mixed $fields): array {
		$names = $this->order(order: $fields);
		return array_values(array_filter($names, static fn (string $name): bool => str_contains($name, ':') === false));
	}//end apart()

	/**
	 * Where a link-rows field's rows lead, per kind: a kind word and an
	 * in-site route (one leading slash, not two, no backslash: browsers read
	 * '/\host' as '//host'), at most ten.
	 *
	 * @param mixed $routes The map as stored.
	 *
	 * @return array<string, string> The kept routes.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows
	 */
	private function kindRoutes(mixed $routes): array {
		if (is_array($routes) === false || array_is_list($routes) === true) {
			return [];
		}

		$kept = [];
		foreach ($routes as $kind => $route) {
			if ($this->isKindName(kind: $kind) === false) {
				continue;
			}

			$route = $this->text(value: $route);
			if ($this->isLocalPath(route: $route) === true) {
				$kept[$kind] = $route;
			}
		}

		return array_slice($kept, 0, 10, true);
	}//end kindRoutes()

	/**
	 * Whether a key of the route map is a usable kind name.
	 *
	 * @param mixed $kind The key as stored.
	 *
	 * @return bool
	 */
	private function isKindName(mixed $kind): bool {
		return is_string($kind) === true && preg_match('/^[a-z][A-Za-z0-9_-]{0,39}$/', $kind) === 1;
	}//end isKindName()

	/**
	 * Whether a route is a path on this site: it starts with one slash and has no backslash.
	 *
	 * @param string $route The route.
	 *
	 * @return bool
	 */
	private function isLocalPath(string $route): bool {
		if (str_starts_with($route, '/') === false || str_starts_with($route, '//') === true) {
			return false;
		}

		return str_contains($route, '\\') === false;
	}//end isLocalPath()

	/**
	 * The names of a fieldOrder: each a field or `<field>:<label>`, once, at
	 * most twenty.
	 *
	 * @param mixed $order The list as stored.
	 *
	 * @return array<int, string> The names.
	 */
	private function order(mixed $order): array {
		if (is_array($order) === false) {
			return [];
		}

		$names = [];
		foreach ($order as $name) {
			if (is_string($name) === true && preg_match(self::NAME, $name) === 1 && in_array($name, $names, true) === false) {
				$names[] = $name;
			}
		}

		return array_slice($names, 0, self::MAX_ORDER);
	}//end order()

	/**
	 * One join: a field of facts, two to four of its facts by stored label,
	 * the joined fact's label and a template holding `{1}` (per language in
	 * `labels` and `templates`).
	 *
	 * @param mixed $join The join as stored.
	 *
	 * @return array<string, mixed> The join, or empty.
	 */
	private function join(mixed $join): array {
		$out = $this->joinCore(join: $join);
		if ($out === []) {
			return [];
		}

		foreach (['labels' => '', 'templates' => '{1}'] as $key => $must) {
			$texts = $this->perLanguage(texts: ($join[$key] ?? null), must: $must);
			if ($texts !== []) {
				$out[$key] = $texts;
			}
		}

		return $out;
	}//end join()

	/**
	 * The field, facts, label and template of a join, or empty when one is missing or out of range.
	 *
	 * @param mixed $join The join as stored.
	 *
	 * @return array<string, mixed> The core of the join, or empty.
	 */
	private function joinCore(mixed $join): array {
		if (is_array($join) === false || is_array($join['facts'] ?? null) === false) {
			return [];
		}

		$core = [
			'field'    => $this->text(value: ($join['field'] ?? '')),
			'facts'    => array_values(array_unique(array_filter(array_map(fn (mixed $fact): string => $this->text(value: $fact), $join['facts'])))),
			'label'    => $this->text(value: ($join['label'] ?? '')),
			'template' => $this->text(value: ($join['template'] ?? '')),
		];
		if ($this->isJoinable(core: $core) === false) {
			return [];
		}

		return $core;
	}//end joinCore()

	/**
	 * Whether a join core names a field, a label, a `{1}` template and two to four facts.
	 *
	 * @param array<string, mixed> $core The field, facts, label and template.
	 *
	 * @return bool
	 */
	private function isJoinable(array $core): bool {
		return preg_match(self::FIELD, $core['field']) === 1
			&& $core['label'] !== ''
			&& str_contains($core['template'], '{1}') === true
			&& count($core['facts']) >= 2
			&& count($core['facts']) <= self::MAX_JOINED;
	}//end isJoinable()

	/**
	 * Texts per language ('en', 'en-GB'), each kept only when it holds `$must`.
	 *
	 * @param mixed  $texts The texts as stored.
	 * @param string $must  What each text must hold ('' for anything).
	 *
	 * @return array<string, string> The texts.
	 */
	private function perLanguage(mixed $texts, string $must): array {
		if (is_array($texts) === false) {
			return [];
		}

		$out = [];
		foreach ($texts as $locale => $text) {
			$text = $this->text(value: $text);
			if ($this->isLocaleText(locale: $locale, text: $text, must: $must) === true) {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end perLanguage()

	/**
	 * Whether a key is a locale code and its text is not empty and holds the required part.
	 *
	 * @param mixed  $locale The key as stored.
	 * @param string $text   The trimmed text.
	 * @param string $must   A substring the text must hold, '' for none.
	 *
	 * @return bool
	 */
	private function isLocaleText(mixed $locale, string $text, string $must): bool {
		if (is_string($locale) === false || preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) !== 1 || $text === '') {
			return false;
		}

		return $must === '' || str_contains($text, $must) === true;
	}//end isLocaleText()

	/**
	 * A scalar as trimmed text, '' when it is too long or no scalar.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		$text = trim($value);
		if (mb_strlen($text) > self::TEXT_LENGTH) {
			return '';
		}

		return $text;
	}//end text()
}//end class
