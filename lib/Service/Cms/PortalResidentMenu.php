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
	 * @return array<string, mixed> `{cardLabel?, cardLabels?, groups?, leaveOut?, labels?, descriptions?, badges?, summaries?,
	 *                              onlyDeclared?, inHeader?, actingForInHeader?}`.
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
				// Item descriptions and counts, and the counted line under a dropdown (PtChrome).
				...$this->itemExtras(menu: $menu),
			],
			static fn ($part): bool => $part !== '' && $part !== []
		);

		return $projected + $this->flags(menu: $menu);
	}//end project()

	/**
	 * The switches a menu carries, each present only when it was asked for.
	 *
	 * The flag onlyDeclared leaves out a contributed page the layout does not
	 * place (env-portal-match-1220); inHeader puts the menu in the header bar;
	 * actingForInHeader puts the acting-for chooser beside the name.
	 *
	 * @param array<string, mixed> $menu The declared resident menu.
	 *
	 * @return array<string, true>
	 */
	private function flags(array $menu): array {
		$flags = [];
		foreach (['onlyDeclared', 'inHeader', 'actingForInHeader'] as $flag) {
			if (($menu[$flag] ?? false) === true) {
				$flags[$flag] = true;
			}
		}

		return $flags;
	}//end flags()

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
			if (self::isLocale(locale: $locale) === true && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end titles()

	/**
	 * Whether a key is a language code such as `nl` or `en-GB`.
	 *
	 * @param mixed $locale The key.
	 *
	 * @return bool
	 */
	private static function isLocale(mixed $locale): bool {
		return is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1;
	}//end isLocale()

	/**
	 * The item names of one group, at most 20, its plain links (`linkItem`)
	 * and its renamed items (`renamedItem`); anything else is left out. A theme's item is named by its navigation key,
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
				continue;
			}

			$renamed = $this->renamedItem(item: $item);
			if ($renamed !== null) {
				$out[] = $renamed;
			}
		}

		return $out;
	}//end items()

	/**
	 * A named item under a menu name of its own (`{item, name?, names?}`):
	 * the section or contributed page it places, its menu name and that name
	 * in the site's other languages. An item that is not a well-formed name
	 * is no renamed item.
	 *
	 * @param mixed $item The authored item.
	 *
	 * @return array{item: string, name?: string, names?: array<string, string>}|null
	 *
	 * @spec openspec/changes/mijn-conduction-my-tickets-in-the-menu/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-name-a-placed-item-in-the-menu-only
	 */
	private function renamedItem(mixed $item): ?array {
		if (is_array($item) === false || isset($item['link']) === true) {
			return null;
		}

		if (is_string($item['item'] ?? null) === false) {
			return null;
		}

		$name = trim($item['item']);
		if ($this->isName(item: $name) === false) {
			return null;
		}

		$out   = ['item' => $name];
		$label = $this->text(value: ($item['name'] ?? ''));
		if ($label !== '') {
			$out['name'] = $label;
		}

		$names = $this->titles(titles: ($item['names'] ?? null));
		if ($names !== []) {
			$out['names'] = $names;
		}

		return $out;
	}//end renamedItem()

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
			if ($this->isPageName(name: $name) === false) {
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
	 * Whether a map key names a contributed page: an item name with a colon (`app:page`).
	 *
	 * @param mixed $name The key.
	 *
	 * @return bool
	 */
	private function isPageName(mixed $name): bool {
		return is_string($name) === true && str_contains($name, ':') === true && $this->isName(item: $name) === true;
	}//end isPageName()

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

	/**
	 * What a portal adds to the menu's items: a one-line description under a
	 * dropdown item, a count beside a contributed page whose app declares
	 * none, and the counted line under a dropdown (board conduction/PtChrome).
	 *
	 * @param array<array-key, mixed> $menu The portal's `residentMenu`.
	 *
	 * @return array{descriptions: array<string, mixed>, badges: array<string, mixed>, summaries: array<string, mixed>}
	 */
	private function itemExtras(array $menu): array {
		return [
			'descriptions' => (new ResidentMenuDescriptions())->project(declared: ($menu['descriptions'] ?? null)),
			'badges'       => (new ResidentMenuBadges())->project(declared: ($menu['badges'] ?? null)),
			'summaries'    => (new ResidentMenuSummaries())->project(declared: ($menu['summaries'] ?? null)),
		];
	}//end itemExtras()
}//end class
