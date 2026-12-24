<?php

/**
 * Portaliq Resident Menu Descriptions
 *
 * The one-line descriptions a portal declares under items of the resident
 * menu's dropdowns: per item name or plain link's route, a text per language.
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
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Keeps the resident menu's declared item descriptions in shape. Built by PortalResidentMenu.
 *
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
 */
final class ResidentMenuDescriptions {

	/**
	 * The most items a portal may describe.
	 */
	public const MAX_DESCRIBED = 40;

	/**
	 * The portal's descriptions: per item name (`app:page`, a section) or per
	 * plain link's route (`/aanvragen`), a text per language code; at most 40
	 * items, an item without a usable text is left out (board conduction/PtChrome).
	 *
	 * @param mixed $declared The portal's `descriptions`.
	 *
	 * @return array<string, array<string, string>>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
	 */
	public function project(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice($declared, 0, self::MAX_DESCRIBED, true) as $name => $texts) {
			$described = $this->described(name: $name, texts: $texts);
			if ($described !== []) {
				$out[$name] = $described;
			}
		}

		return $out;
	}//end project()

	/**
	 * One item's texts, or none when its key names no item.
	 *
	 * @param int|string $name  The key.
	 * @param mixed      $texts The item's texts.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
	 */
	private function described(int|string $name, mixed $texts): array {
		if (is_string($name) === false || $this->isItem(name: $name) === false) {
			return [];
		}

		return $this->texts(texts: $texts);
	}//end described()

	/**
	 * Whether a key names an item: a section, `app:page`, a theme's navigation
	 * key, or an in-site route with one leading slash.
	 *
	 * @param string $name The key.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
	 */
	private function isItem(string $name): bool {
		if (preg_match('/^(?:__theme__:)?[a-z0-9][a-z0-9:_-]{0,79}$/i', $name) === 1) {
			return true;
		}

		return preg_match('#^/(?!/)[A-Za-z0-9/_.~%-]{0,199}$#', $name) === 1;
	}//end isItem()

	/**
	 * The texts per language code (`nl`, `en-GB`), trimmed; anything else is left out.
	 *
	 * @param mixed $texts The item's texts.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
	 */
	private function texts(mixed $texts): array {
		if (is_array($texts) === false) {
			return [];
		}

		$out = [];
		foreach ($texts as $locale => $text) {
			$trimmed = $this->text(value: $text);
			if ($this->isLocale(locale: $locale) === true && $trimmed !== '') {
				$out[$locale] = $trimmed;
			}
		}

		return $out;
	}//end texts()

	/**
	 * Whether a key is a language code such as `nl` or `en-GB`.
	 *
	 * @param int|string $locale The key.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
	 */
	private function isLocale(int|string $locale): bool {
		return is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1;
	}//end isLocale()

	/**
	 * A scalar as trimmed text; anything else as empty.
	 *
	 * @param mixed $value The authored value.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end text()
}//end class
