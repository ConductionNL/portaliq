<?php

/**
 * Portaliq Resident Menu Badges
 *
 * The counts a portal declares beside contributed pages of the resident
 * menu: per item name a collection, an optional filter and a read-out label.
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
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-menu-entry-may-show-the-count-of-a-collection
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Keeps the resident menu's declared badges in shape. Built by PortalResidentMenu.
 *
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-menu-entry-may-show-the-count-of-a-collection
 */
final class ResidentMenuBadges {
	/**
	 * The counts a portal declares for contributed pages, by item name
	 * (`app:page`, at most 20): a collection id, optionally a `where` of
	 * field names to lists of plain values, and a read-out label. An entry
	 * without a collection is left out.
	 *
	 * @param mixed $declared The portal's `badges`.
	 *
	 * @return array<string, array{collection: string, where?: array<string, array<int, string>>, label?: string}>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-menu-entry-may-show-the-count-of-a-collection
	 */
	public function project(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice($declared, 0, 20, true) as $name => $badge) {
			$one = $this->badge(name: $name, badge: $badge);
			if ($one === null) {
				continue;
			}

			$out[$name] = $one;
		}

		return $out;
	}//end project()

	/**
	 * One badge: its collection, filter and label, or null when its name or collection is not valid.
	 *
	 * @param mixed $name  The menu entry it sits on.
	 * @param mixed $badge The declared badge.
	 *
	 * @return array<string, mixed>|null
	 */
	private function badge(mixed $name, mixed $badge): ?array {
		if ($this->isAppEntry(name: $name) === false || is_array($badge) === false) {
			return null;
		}

		$collection = $this->text(value: ($badge['collection'] ?? ''));
		if (preg_match('/^[A-Za-z0-9_-]{1,120}$/', $collection) !== 1) {
			return null;
		}

		return ['collection' => $collection, ...$this->badgeExtras(badge: $badge)];
	}//end badge()

	/**
	 * Whether a menu entry name is a valid `<app>:<entry>` name.
	 *
	 * @param mixed $name The menu entry.
	 *
	 * @return bool
	 */
	private function isAppEntry(mixed $name): bool {
		return is_string($name) === true && str_contains($name, ':') === true && $this->isName(item: $name) === true;
	}//end isAppEntry()

	/**
	 * A badge's filter and label, each only when it holds something.
	 *
	 * @param array<mixed> $badge The declared badge.
	 *
	 * @return array<string, mixed>
	 */
	private function badgeExtras(array $badge): array {
		$label = $this->text(value: ($badge['label'] ?? ''));

		return array_filter(
			[
				'where' => $this->where(declared: ($badge['where'] ?? null)),
				'label' => mb_substr($label, 0, 120),
			],
			fn (mixed $part): bool => $part !== [] && $part !== ''
		);
	}//end badgeExtras()

	/**
	 * A count's filter: field names to lists of plain values, at most 5
	 * fields of 20 values; anything else is left out.
	 *
	 * @param mixed $declared The count's `where`.
	 *
	 * @return array<string, array<int, string>>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-menu-entry-may-show-the-count-of-a-collection
	 */
	public function where(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice($declared, 0, 5, true) as $field => $values) {
			$kept = $this->keptValues(field: $field, values: $values);
			if ($kept !== []) {
				$out[$field] = $kept;
			}
		}

		return $out;
	}//end where()

	/**
	 * The plain values of one filter field: at most 20, none when the field or its list is not usable.
	 *
	 * @param mixed $field  The field name.
	 * @param mixed $values The field's values.
	 *
	 * @return array<int, string> The kept values.
	 */
	private function keptValues(mixed $field, mixed $values): array {
		if (is_string($field) === false || preg_match('/^[A-Za-z0-9_]{1,80}$/', $field) !== 1 || is_array($values) === false) {
			return [];
		}

		$kept = [];
		foreach (array_slice($values, 0, 20) as $value) {
			$text = $this->text(value: $value);
			if ($text !== '') {
				$kept[] = $text;
			}
		}

		return $kept;
	}//end keptValues()

	/**
	 * Whether a value names a menu item (`app:page`, or a theme item).
	 *
	 * @param mixed $item The value.
	 *
	 * @return bool
	 */
	private function isName(mixed $item): bool {
		return is_string($item) === true && preg_match('/^(?:__theme__:)?[a-z0-9][a-z0-9:_-]{0,79}$/i', $item) === 1 && strlen($item) <= 80;
	}//end isName()

	/**
	 * A scalar as trimmed text, else ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string
	 */
	private function text(mixed $value): string {
		$text = '';
		if (is_scalar($value) === true) {
			$text = trim((string)$value);
		}

		return $text;
	}//end text()
}//end class
