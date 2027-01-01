<?php

/**
 * RenamedMenuItem
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/mijn-conduction-my-tickets-in-the-menu/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-name-a-placed-item-in-the-menu-only
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use Closure;

/**
 * A resident-menu group item that places a named item under a menu name of
 * its own (`{item, name?, names?}`), read with the menu's own rules for a
 * name, a text and the names per language.
 *
 * @spec openspec/changes/mijn-conduction-my-tickets-in-the-menu/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-name-a-placed-item-in-the-menu-only
 */
final class RenamedMenuItem {

	/**
	 * Constructor.
	 *
	 * @param Closure(mixed): bool                  $isName Whether a value is an item name.
	 * @param Closure(mixed): string                $text   A value as trimmed text, '' for anything else.
	 * @param Closure(mixed): array<string, string> $titles The names per language tag.
	 */
	public function __construct(
		private readonly Closure $isName,
		private readonly Closure $text,
		private readonly Closure $titles,
	) {
	}//end __construct()

	/**
	 * The item it places, with its menu name and that name in the site's other
	 * languages when given; null for a plain link, or when `item` is no name.
	 *
	 * @param mixed $item The authored group item.
	 *
	 * @return array{item: string, name?: string, names?: array<string, string>}|null
	 *
	 * @spec openspec/changes/mijn-conduction-my-tickets-in-the-menu/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-name-a-placed-item-in-the-menu-only
	 */
	public function from(mixed $item): ?array {
		$name = $this->nameOf(item: $item);
		if ($name === '') {
			return null;
		}

		return ['item' => $name] + array_filter(
			[
				'name'  => ($this->text)($item['name'] ?? ''),
				'names' => ($this->titles)($item['names'] ?? null),
			],
			static fn (mixed $value): bool => $value !== '' && $value !== []
		);
	}//end from()

	/**
	 * The name an authored item places, or '' when it is a plain link or its
	 * `item` is no name.
	 *
	 * @param mixed $item The authored group item.
	 *
	 * @return string The name.
	 */
	private function nameOf(mixed $item): string {
		if (is_array($item) === false || isset($item['link']) === true || is_string($item['item'] ?? null) === false) {
			return '';
		}

		$name = trim($item['item']);
		if (($this->isName)($name) === false) {
			return '';
		}

		return $name;
	}//end nameOf()
}//end class
