<?php

/**
 * A language's sign-in text written over the portal's own (the sign-in page
 * may speak each language of the site).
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
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-may-speak-each-language-of-the-site
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Writes one language's `modeLabels` and `signInPage` over the site's own,
 * part by part, before both are projected.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-may-speak-each-language-of-the-site
 */
class PortalSignInOverlay {

	/**
	 * The authentication block in one language: its cards key by key, its
	 * page text part by part.
	 *
	 * @param array<array-key, mixed> $auth    The portal's authentication block.
	 * @param array<array-key, mixed> $overlay The language's `{modeLabels?, signInPage?}`.
	 *
	 * @return array{modeLabels: array<array-key, mixed>, signInPage: array<array-key, mixed>}
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-may-speak-each-language-of-the-site
	 */
	public function merged(array $auth, array $overlay): array {
		return [
			'modeLabels' => $this->overModes(base: $this->block(value: ($auth['modeLabels'] ?? null)), over: ($overlay['modeLabels'] ?? null)),
			'signInPage' => $this->overPage(base: $this->block(value: ($auth['signInPage'] ?? null)), over: ($overlay['signInPage'] ?? null)),
		];
	}//end merged()

	/**
	 * The cards with a language's cards written over them, key by key.
	 *
	 * @param array<array-key, mixed> $base The site's own cards.
	 * @param mixed                   $over The language's cards.
	 *
	 * @return array<array-key, mixed>
	 */
	private function overModes(array $base, mixed $over): array {
		foreach ($this->block(value: $over) as $mode => $card) {
			if (is_array($card) === true) {
				$base[$mode] = array_merge($this->block(value: ($base[$mode] ?? null)), $card);
			}
		}

		return $base;
	}//end overModes()

	/**
	 * The page text with a language's text written over it: notice and staff
	 * line key by key (a translated label keeps the site's link), the side
	 * panel as a whole.
	 *
	 * @param array<array-key, mixed> $base The site's own page text.
	 * @param mixed                   $over The language's page text.
	 *
	 * @return array<array-key, mixed>
	 */
	private function overPage(array $base, mixed $over): array {
		foreach ($this->block(value: $over) as $key => $value) {
			if (in_array($key, ['notice', 'staffLink'], true) === true && is_array($value) === true) {
				$value = array_merge($this->block(value: ($base[$key] ?? null)), $value);
			}

			$base[$key] = $value;
		}

		return $base;
	}//end overPage()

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
