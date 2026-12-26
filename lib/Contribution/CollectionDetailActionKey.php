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

		$action = ($declared['action'] ?? null);
		$button = ($declared['buttonTemplate'] ?? null);
		if (is_string($action) === false || preg_match('/^[A-Za-z0-9_.-]{1,100}$/', $action) !== 1
			|| (new CollectionDetailNotesKey())->isText(text: $button, projected: ($collection['fields'] ?? null)) === false
		) {
			return $collection;
		}

		$card  = ['action' => $action];
		$label = $this->plainText(value: ($declared['label'] ?? ''));
		if ($label !== null) {
			$card['label'] = $label;
		}

		// The line may name projected fields, as the button does ("Je tekent
		// namens {clientName}", board conduction/PtContractSign, REQ-CSA-004).
		$text = ($declared['textTemplate'] ?? null);
		if (is_string($text) === true && mb_strlen($text) <= self::MAX_LABEL_LENGTH
			&& (new CollectionDetailNotesKey())->isText(text: $text, projected: ($collection['fields'] ?? null)) === true
		) {
			$card['textTemplate'] = trim($text);
		}

		$card['buttonTemplate'] = trim($button);
		$secondary = $this->secondary(declared: ($declared['secondary'] ?? null));
		if ($secondary !== null) {
			$card['secondary'] = $secondary;
		}

		$collection[self::KEY] = $card;
		return $collection;
	}//end normalise()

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
