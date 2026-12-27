<?php

/**
 * Portaliq Collection Detail Action Key
 *
 * A collection MAY offer one of its row actions as a card of its own under
 * one record's card: a heading, a line under it and one button whose words
 * the record fills ("Betalen · veilig via iDEAL ... · Betaal € 185,00 met
 * iDEAL", board zuidwaard/PtInvoices). The button runs the row action the
 * way a table row's button does, so the card shows only on a record that
 * action is offered on. Presentation only, and fail-closed: anything
 * malformed is dropped.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a collection's well-formed `detailAction`, or nothing.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
 */
class CollectionDetailActionKey {
	/**
	 * The manifest key on a collection.
	 */
	public const KEY = 'detailAction';

	/**
	 * The longest heading and the longest line kept.
	 */
	private const MAX_LABEL_LENGTH = 200;

	/**
	 * The most languages of words kept on a card.
	 */
	private const MAX_LANGUAGES = 8;

	/**
	 * Keep a well-formed card: an action id, a button text whose places name
	 * fields the collection projects (as a note's text), an optional heading
	 * and an optional line without places. The key goes when the action or
	 * the button text does not hold.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
	 */
	public function normalise(array $collection): array {
		if (array_key_exists(self::KEY, $collection) === false) {
			return $collection;
		}

		$declared = $collection[self::KEY];
		unset($collection[self::KEY]);
		if (is_array($declared) === false) {
			return $collection;
		}

		$card = $this->card(declared: $declared, projected: ($collection['fields'] ?? null));
		if ($card !== null) {
			$collection[self::KEY] = $card;
		}

		return $collection;
	}//end normalise()

	/**
	 * One declared card held to the rules: null without a valid action id or a valid button text.
	 *
	 * @param array<mixed, mixed> $declared  The declared card.
	 * @param mixed               $projected The collection's projected `fields`, or null.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
	 */
	private function card(array $declared, mixed $projected): ?array {
		$action = ($declared['action'] ?? null);
		$button = ($declared['buttonTemplate'] ?? null);
		if (is_string($action) === false || preg_match('/^[A-Za-z0-9_.-]{1,100}$/', $action) !== 1
			|| (new CollectionDetailNotesKey())->isText(text: $button, projected: $projected) === false
		) {
			return null;
		}

		$card  = ['action' => $action];
		$label = $this->plainText(value: ($declared['label'] ?? ''));
		if ($label !== null) {
			$card['label'] = $label;
		}

		// The line may name projected fields, as the button does ("Je tekent
		// namens {clientName}", board conduction/PtContractSign, REQ-CSA-004).
		$text = $this->lineOf(text: ($declared['textTemplate'] ?? null), projected: $projected);
		if ($text !== null) {
			$card['textTemplate'] = $text;
		}

		$card['buttonTemplate'] = trim($button);
		$secondary = $this->secondary(declared: ($declared['secondary'] ?? null));
		if ($secondary !== null) {
			$card['secondary'] = $secondary;
		}

		$labels = $this->wordsPerLanguage(declared: ($declared['labels'] ?? null), projected: $projected);
		if ($labels !== []) {
			$card['labels'] = $labels;
		}

		return $card;
	}//end card()

	/**
	 * The card's line when it is short enough and its places name projected fields.
	 *
	 * @param mixed $text      The declared line.
	 * @param mixed $projected The collection's projected `fields`, or null.
	 *
	 * @return string|null The trimmed line, or null.
	 */
	private function lineOf(mixed $text, mixed $projected): ?string {
		if (is_string($text) === true && mb_strlen($text) <= self::MAX_LABEL_LENGTH
			&& (new CollectionDetailNotesKey())->isText(text: $text, projected: $projected) === true
		) {
			return trim($text);
		}

		return null;
	}//end lineOf()

	/**
	 * The card's words in other languages (`labels`, language code to words),
	 * each part held to the rules of the same part in the main language;
	 * a language with no valid part is left out.
	 *
	 * @param mixed $declared  The declared `labels`.
	 * @param mixed $projected The collection's projected `fields`, or null.
	 *
	 * @return array<string, array<string, mixed>>
	 *
	 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-a-records-action-card-has-words-per-language-req-csa-005
	 */
	private function wordsPerLanguage(mixed $declared, mixed $projected): array {
		if (is_array($declared) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice($declared, 0, self::MAX_LANGUAGES, true) as $language => $words) {
			if (is_string($language) === false || preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $language) !== 1 || is_array($words) === false) {
				continue;
			}

			$kept = $this->wordsOf(words: $words, projected: $projected);
			if ($kept !== []) {
				$out[$language] = $kept;
			}
		}

		return $out;
	}//end wordsPerLanguage()

	/**
	 * One language's words: heading, line, button and the second action's line and button.
	 *
	 * @param array<mixed, mixed> $words     The declared words.
	 * @param mixed               $projected The collection's projected `fields`, or null.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-a-records-action-card-has-words-per-language-req-csa-005
	 */
	private function wordsOf(array $words, mixed $projected): array {
		$kept  = [];
		$notes = new CollectionDetailNotesKey();
		$label = $this->plainText(value: ($words['label'] ?? ''));
		if ($label !== null) {
			$kept['label'] = $label;
		}

		foreach (['textTemplate', 'buttonTemplate'] as $key) {
			$text = ($words[$key] ?? null);
			if ($notes->isText(text: $text, projected: $projected) === true && mb_strlen($text) <= self::MAX_LABEL_LENGTH) {
				$kept[$key] = trim($text);
			}
		}

		$secondary = ($words['secondary'] ?? null);
		if (is_array($secondary) === true) {
			$second = [];
			foreach (['label', 'button'] as $key) {
				$text = $this->plainText(value: ($secondary[$key] ?? ''));
				if ($text !== null) {
					$second[$key] = $text;
				}
			}

			if ($second !== []) {
				$kept['secondary'] = $second;
			}
		}

		return $kept;
	}//end wordsOf()

	/**
	 * A second row action offered under the card's button as a line and a
	 * quiet button ("Liever niet tekenen? Weiger met deze reden", board
	 * conduction/PtContractSign): an action id and a button text, both
	 * without places, and an optional line. Null when malformed.
	 *
	 * @param mixed $declared The declared `secondary`.
	 *
	 * @return array<string, string>|null
	 *
	 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-a-records-action-card-may-offer-a-second-action-req-csa-003
	 */
	private function secondary(mixed $declared): ?array {
		if (is_array($declared) === false) {
			return null;
		}

		$action = ($declared['action'] ?? null);
		$button = $this->plainText(value: ($declared['button'] ?? ''));
		if (is_string($action) === false || preg_match('/^[A-Za-z0-9_.-]{1,100}$/', $action) !== 1 || $button === null) {
			return null;
		}

		$out   = ['action' => $action, 'button' => $button];
		$label = $this->plainText(value: ($declared['label'] ?? ''));
		if ($label !== null) {
			$out['label'] = $label;
		}

		return $out;
	}//end secondary()

	/**
	 * A short plain text, trimmed, or null when the value is not one: empty,
	 * too long, or carrying a placeholder.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return string|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
	 */
	private function plainText(mixed $value): ?string {
		if (is_string($value) === false || trim($value) === '' || mb_strlen($value) > self::MAX_LABEL_LENGTH
			|| str_contains($value, '{') === true
		) {
			return null;
		}

		return trim($value);
	}//end plainText()
}//end class
