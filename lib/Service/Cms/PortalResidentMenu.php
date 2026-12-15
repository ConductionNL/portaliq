<?php

/**
 * The public projection of a portal's resident menu: the card label, the
 * portal's own groups (zuiddrecht-resident-pages-match-the-boards) and the
 * items it leaves out (resident-menu-leave-out).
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
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Projects `residentMenu` on named keys: plain text, item names only, at
 * most 12 groups of 20 items, and at most 60 left-out items.
 *
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu
 */
class PortalResidentMenu {

	/**
	 * The most items a portal may leave out of the menu. A site that lays out
	 * its own menu leaves out every app page its design has no place for, so
	 * none is appended under its app's name (mijn-conduction: 42).
	 */
	public const MAX_LEFT_OUT = 60;

	/**
	 * The resident menu's card label, groups and left-out items, each only
	 * when the portal names them.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed> `{cardLabel?, cardLabels?, groups?, leaveOut?, labels?, badges?, inHeader?, actingForInHeader?}`.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-greeting-line-and-the-menu-card-follow-the-page-language-req-gl-003
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-menu-may-open-with-whom-the-resident-acts-for
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu
	 */
	public function project(array $portal): array {
		$menu = $portal['residentMenu'] ?? [];
		if (is_array($menu) === false) {
			return [];
		}

		// An empty part is left out.
		$projected = array_filter(
			[
				'cardLabel' => $this->text(value: ($menu['cardLabel'] ?? '')),
				// The label in the site's other languages (greeting-line-in-the-page-language).
				'cardLabels' => $this->titles(titles: ($menu['cardLabels'] ?? null)),
				'groups'    => $this->groups(groups: ($menu['groups'] ?? [])),
				'leaveOut'  => $this->leaveOut(declared: ($menu['leaveOut'] ?? [])),
				// A contributed page under the portal's own name, per language.
				'labels'    => $this->labels(declared: ($menu['labels'] ?? null)),
				// A count beside a contributed page whose app declares none.
				'badges'    => $this->badges(declared: ($menu['badges'] ?? null)),
			],
			static fn ($part): bool => $part !== '' && $part !== []
		);

		// The menu in the header bar instead of beside the content, only when asked for.
		if (($menu['inHeader'] ?? false) === true) {
			$projected['inHeader'] = true;
		}

		// The acting-for chooser beside the name in the header, only when asked for.
		if (($menu['actingForInHeader'] ?? false) === true) {
			$projected['actingForInHeader'] = true;
		}

		return $projected;
	}//end project()

	/**
	 * The portal's own groups: each a title and its items by name, at most
	 * 12 groups of 20. A group without a title or without an item is left out.
	 *
	 * @param mixed $groups The authored groups.
	 *
	 * @return array<int, array{title: string, items: array<int, string|array<string, mixed>>, titles?: array<string, string>}>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
	 */
	private function groups(mixed $groups): array {
		$out = [];
		foreach (array_slice((array)$groups, 0, 12) as $group) {
			if (is_array($group) === false) {
				continue;
			}

			$items = $this->items(items: ($group['items'] ?? []));
			$title = $this->text(value: ($group['title'] ?? ''));
			if ($items === [] || $title === '') {
				continue;
			}

			$one    = ['title' => $title, 'items' => $items];
			$titles = $this->titles(titles: ($group['titles'] ?? null));
			if ($titles !== []) {
				$one['titles'] = $titles;
			}

			$out[] = $one;
		}

		return $out;
	}//end groups()

	/**
	 * A group's title in the site's other languages: keys are language tags
	 * (`en`, `en-GB`), values plain text; anything else is left out.
	 *
	 * @param mixed $titles The group's `titles`.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-group-title-may-name-itself-in-each-language-of-the-site
	 */
	private function titles(mixed $titles): array {
		if (is_array($titles) === false) {
			return [];
		}

		$out = [];
		foreach ($titles as $locale => $title) {
			$text = $this->text(value: $title);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end titles()

	/**
	 * The item names of one group, at most 20, and its plain links
	 * (`linkItem`); anything else is left out. A theme's item is named by its navigation key,
	 * `__theme__:<slug>` (board MyMenu draws "Thema’s" as its own group).
	 *
	 * @param mixed $items The authored items.
	 *
	 * @return array<int, string|array<string, mixed>>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
	 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
	 */
	private function items(mixed $items): array {
		$out = [];
		foreach (array_slice((array)$items, 0, 20) as $item) {
			if ($this->isName(item: $item) === true) {
				$out[] = $item;
				continue;
			}

			$link = $this->linkItem(item: $item);
			if ($link !== null) {
				$out[] = $link;
			}
		}

		return $out;
	}//end items()

	/**
	 * A plain link in a group (`{name, names?, link}`): a name, its names in
	 * the site's other languages and an in-site route. A route that does not
	 * start with one slash, or a link without a name, is no link item.
	 *
	 * @param mixed $item The authored item.
	 *
	 * @return array{name: string, link: string, names?: array<string, string>}|null
	 *
	 * @spec openspec/changes/archive/2026-12-06-resident-menu-link-items/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-place-a-plain-link
	 */
	private function linkItem(mixed $item): ?array {
		if (is_array($item) === false) {
			return null;
		}

		$name = $this->text(value: ($item['name'] ?? ''));
		$link = $this->text(value: ($item['link'] ?? ''));
		if ($name === '' || preg_match('#^/(?!/)[A-Za-z0-9/_.~%-]*$#', $link) !== 1) {
			return null;
		}

		$out   = ['name' => $name, 'link' => $link];
		$names = $this->titles(titles: ($item['names'] ?? null));
		if ($names !== []) {
			$out['names'] = $names;
		}

		return $out;
	}//end linkItem()

	/**
	 * The items a portal leaves out of the menu: well-formed names, at most
	 * 60, each once, never `overview` (resident-menu-leave-out). A portal on
	 * an instance with many apps names more than 20 (Mijn Zuidwaard: 28; Mijn
	 * Conduction 42, every app page its design has no place for).
	 *
	 * @param mixed $declared The declared list.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu
	 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
	 */
	private function leaveOut(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$names = [];
		foreach (array_slice($declared, 0, self::MAX_LEFT_OUT) as $item) {
			if ($item !== 'overview' && $this->isName(item: $item) === true) {
				$names[] = $item;
			}
		}

		return array_values(array_unique($names));
	}//end leaveOut()

	/**
	 * The portal's own names of contributed pages: per `app:page` name, a
	 * name per language code; at most 40 pages, a page without a usable
	 * name is left out.
	 *
	 * @param mixed $declared The declared map.
	 *
	 * @return array<string, array<string, string>>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-name-a-contributed-page-its-own-way
	 */
	private function labels(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice($declared, 0, 40, true) as $name => $titles) {
			if (is_string($name) === false || str_contains($name, ':') === false || $this->isName(item: $name) === false) {
				continue;
			}

			$names = $this->titles(titles: $titles);
			if ($names !== []) {
				$out[$name] = $names;
			}
		}

		return $out;
	}//end labels()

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
	private function badges(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice($declared, 0, 20, true) as $name => $badge) {
			if (is_string($name) === false || str_contains($name, ':') === false || $this->isName(item: $name) === false || is_array($badge) === false) {
				continue;
			}

			$collection = $this->text(value: ($badge['collection'] ?? ''));
			if (preg_match('/^[A-Za-z0-9_-]{1,120}$/', $collection) !== 1) {
				continue;
			}

			$one   = ['collection' => $collection];
			$where = $this->where(declared: ($badge['where'] ?? null));
			if ($where !== []) {
				$one['where'] = $where;
			}

			$label = $this->text(value: ($badge['label'] ?? ''));
			if ($label !== '') {
				$one['label'] = mb_substr($label, 0, 120);
			}

			$out[$name] = $one;
		}

		return $out;
	}//end badges()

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
	private function where(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice($declared, 0, 5, true) as $field => $values) {
			if (is_string($field) === false || preg_match('/^[A-Za-z0-9_]{1,80}$/', $field) !== 1 || is_array($values) === false) {
				continue;
			}

			$kept = [];
			foreach (array_slice($values, 0, 20) as $value) {
				$text = $this->text(value: $value);
				if ($text !== '') {
					$kept[] = $text;
				}
			}

			if ($kept !== []) {
				$out[$field] = $kept;
			}
		}

		return $out;
	}//end where()

	/**
	 * Whether a value is an item name: a section, `app:page`, or a theme's
	 * navigation key `__theme__:<slug>`, at most 80 characters.
	 *
	 * @param mixed $item The value.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
	 */
	private function isName(mixed $item): bool {
		return is_string($item) === true && preg_match('/^(?:__theme__:)?[a-z0-9][a-z0-9:_-]{0,79}$/i', $item) === 1 && strlen($item) <= 80;
	}//end isName()

	/**
	 * A scalar as trimmed text; anything else as empty.
	 *
	 * @param mixed $value The authored value.
	 *
	 * @return string The text.
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end text()
}//end class
