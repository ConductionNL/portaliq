<?php

/**
 * A portal's footer text in each other language of the site (the footer may
 * speak each language of the site).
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
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-may-speak-each-language-of-the-site
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Writes each language of `footer.translations` over the site's own footer:
 * the description, colophon and contact column as written, the button key
 * by key (a translated label keeps the site's address). Links lists stay the
 * site's own unless the language writes its own.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-may-speak-each-language-of-the-site
 */
class PortalFooterOverlay {

	/**
	 * The footer per language, before it is projected. Keys are language
	 * tags (`en`, `en-GB`); anything else is left out.
	 *
	 * @param array<array-key, mixed> $footer The portal's authored footer.
	 *
	 * @return array<string, array<array-key, mixed>> Language to the merged footer.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-may-speak-each-language-of-the-site
	 */
	public function languages(array $footer): array {
		$out = [];
		foreach ($this->block(value: ($footer['translations'] ?? null)) as $locale => $overlay) {
			if (is_string($locale) === true
				&& preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1
				&& is_array($overlay) === true
			) {
				$out[$locale] = $this->merged(footer: $footer, overlay: $overlay);
			}
		}

		return $out;
	}//end languages()

	/**
	 * The site's footer with one language written over it.
	 *
	 * @param array<array-key, mixed> $footer  The site's own footer.
	 * @param array<array-key, mixed> $overlay The language's footer.
	 *
	 * @return array<array-key, mixed>
	 */
	private function merged(array $footer, array $overlay): array {
		unset($footer['translations'], $overlay['translations']);
		foreach ($overlay as $key => $value) {
			if ($key === 'cta' && is_array($value) === true) {
				$value = array_merge($this->block(value: ($footer['cta'] ?? null)), $value);
			}

			$footer[$key] = $value;
		}

		return $footer;
	}//end merged()

	/**
	 * An authored block, or an empty one when it is not a block.
	 *
	 * @param mixed $value The authored value.
	 *
	 * @return array<array-key, mixed>
	 */
	private function block(mixed $value): array {
		if (is_array($value) === true) {
			return $value;
		}

		return [];
	}//end block()
}//end class
