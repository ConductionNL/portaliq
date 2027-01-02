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
		$action = $this->actionId(value: ($declared['action'] ?? null));
		$button = ($declared['buttonTemplate'] ?? null);
		if ($action === null || (new CollectionDetailNotesKey())->isText(text: $button, projected: $projected) === false) {
			return null;
		}

		// The line may name projected fields, as the button does ("Je tekent
		// namens {clientName}", board conduction/PtContractSign, REQ-CSA-004).
		$card = ['action' => $action, 'label' => $this->plainText(value: ($declared['label'] ?? ''))];
		$card['textTemplate']   = $this->lineOf(text: ($declared['textTemplate'] ?? null), projected: $projected);
		$card['buttonTemplate'] = trim($button);
		$card['secondary']      = $this->secondary(declared: ($declared['secondary'] ?? null));
		$card['labels']         = $this->wordsPerLanguage(declared: ($declared['labels'] ?? null), projected: $projected);
		// Only a literal true shows the form open on the card (REQ-CPL-002).
		$card['open'] = (($declared['open'] ?? null) === true) ? true : null;
		return $this->withoutEmpty(values: $card);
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
			if ($this->isLanguage(language: $language) === true && is_array($words) === true) {
				$out[$language] = $this->wordsOf(words: $words, projected: $projected);
			}
		}

		return $this->withoutEmpty(values: $out);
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
		return $this->withoutEmpty(
			values: [
				'label'          => $this->plainText(value: ($words['label'] ?? '')),
				'textTemplate'   => $this->lineOf(text: ($words['textTemplate'] ?? null), projected: $projected),
				'buttonTemplate' => $this->lineOf(text: ($words['buttonTemplate'] ?? null), projected: $projected),
				'secondary'      => $this->secondaryWords(declared: ($words['secondary'] ?? null)),
			]
		);
	}//end wordsOf()

	/**
	 * One language's words for the second action: its line and its button.
	 *
	 * @param mixed $declared The declared `secondary` words.
	 *
	 * @return array<string, string>|null The kept words, or null when not a map.
	 *
	 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-a-records-action-card-has-words-per-language-req-csa-005
	 */
	private function secondaryWords(mixed $declared): ?array {
		if (is_array($declared) === false) {
			return null;
		}

		return $this->withoutEmpty(
			values: [
				'label'  => $this->plainText(value: ($declared['label'] ?? '')),
				'button' => $this->plainText(value: ($declared['button'] ?? '')),
			]
		);
	}//end secondaryWords()

	/**
	 * Whether the key is a language code such as `en` or `nl-BE`.
	 *
	 * @param mixed $language The declared key.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-a-records-action-card-has-words-per-language-req-csa-005
	 */
	private function isLanguage(mixed $language): bool {
		return is_string($language) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $language) === 1;
	}//end isLanguage()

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

		$action = $this->actionId(value: ($declared['action'] ?? null));
		$button = $this->plainText(value: ($declared['button'] ?? ''));
		if ($action === null || $button === null) {
			return null;
		}

		return $this->withoutEmpty(
			values: ['action' => $action, 'button' => $button, 'label' => $this->plainText(value: ($declared['label'] ?? ''))]
		);
	}//end secondary()

	/**
	 * A row action id, or null when the value is not one.
	 *
	 * @param mixed $value The declared action id.
	 *
	 * @return string|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
	 */
	private function actionId(mixed $value): ?string {
		if (is_string($value) === false || preg_match('/^[A-Za-z0-9_.-]{1,100}$/', $value) !== 1) {
			return null;
		}

		return $value;
	}//end actionId()

	/**
	 * The values without the ones that are null or an empty array, in their order.
	 *
	 * @param array<array-key, mixed> $values The values.
	 *
	 * @return array<array-key, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
	 */
	private function withoutEmpty(array $values): array {
		return array_filter($values, static fn (mixed $value): bool => $value !== null && $value !== []);
	}//end withoutEmpty()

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
