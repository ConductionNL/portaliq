<?php

/**
 * Portaliq Portal Locales
 *
 * The language a portal serves a visitor, held against the languages the
 * portal declares (`locales`, site-matches-the-zuiddrecht-boards). A portal
 * that declares only `nl` serves `nl` to a browser that asks for English; a
 * portal that declares nothing serves what the visitor asked for. With
 * `defaultLocaleWins` a portal serves its first locale whatever the browser
 * asks, and only a language chosen with the site's switch changes it.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/changes/site-matches-the-zuiddrecht-boards/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Picks the language to serve from a portal's declared locales.
 *
 * @spec openspec/changes/site-matches-the-zuiddrecht-boards/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
 */
class PortalLocales {
	/**
	 * The language for a browser's own language (`Accept-Language`).
	 *
	 * @param array<string, mixed>|null $portal The serving portal, or null.
	 * @param string                    $locale The browser's language, never empty.
	 *
	 * @return string The language to serve.
	 *
	 * @spec openspec/changes/site-matches-the-zuiddrecht-boards/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
	 */
	public function forBrowser(?array $portal, string $locale): string {
		$declared = $this->declared(portal: $portal);
		if ($declared !== [] && ($portal['defaultLocaleWins'] ?? false) === true) {
			return $declared[0];
		}

		return $this->forChoice(portal: $portal, locale: $locale);
	}//end forBrowser()

	/**
	 * The language for one the visitor chose, or the browser asked for on a
	 * portal without `defaultLocaleWins`.
	 *
	 * @param array<string, mixed>|null $portal The serving portal, or null.
	 * @param string                    $locale The language asked for, never empty.
	 *
	 * @return string The language when the portal declares it, else its first locale.
	 *
	 * @spec openspec/changes/site-matches-the-zuiddrecht-boards/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
	 */
	public function forChoice(?array $portal, string $locale): string {
		$declared = $this->declared(portal: $portal);
		if ($declared === []) {
			return $locale;
		}

		$base = strtolower(substr($locale, 0, 2));
		foreach ($declared as $candidate) {
			if ($candidate === strtolower($locale) || substr($candidate, 0, 2) === $base) {
				return $locale;
			}
		}

		return $declared[0];
	}//end forChoice()

	/**
	 * @param array<string, mixed>|null $portal The portal.
	 *
	 * @return list<string> Its declared locales, lower case, blanks left out.
	 *
	 * @spec openspec/changes/site-matches-the-zuiddrecht-boards/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
	 */
	private function declared(?array $portal): array {
		$declared = [];
		foreach ((array)($portal['locales'] ?? []) as $candidate) {
			if (is_string($candidate) === true && trim($candidate) !== '') {
				$declared[] = strtolower(trim($candidate));
			}
		}

		return $declared;
	}//end declared()
}//end class
