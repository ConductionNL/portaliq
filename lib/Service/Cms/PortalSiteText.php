<?php

/**
 * Portaliq Portal Site Text
 *
 * The plain-text, per-language and site-link fields the portal's own
 * overview blocks share (organisation card, facts check, side blocks).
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
 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Used by PortalOrganisationCard and PortalOverviewAside: trimmed, length-capped
 * text, text per language tag, and a link to a page of the site.
 *
 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
 */
final class PortalSiteText {

	/**
	 * The longest link label.
	 */
	private const LABEL_LENGTH = 80;

	/**
	 * A link to a page of the site: `{label, labels?, route}`, or [].
	 *
	 * @param mixed $link The link.
	 *
	 * @return array<string, mixed> The link.
	 *
	 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
	 */
	public function link(mixed $link): array {
		if (is_array($link) === false) {
			return [];
		}

		$label = $this->text(value: ($link['label'] ?? ''), length: self::LABEL_LENGTH);
		$route = $this->route(value: ($link['route'] ?? ''));
		if ($label === '' || $route === '') {
			return [];
		}

		$labels = $this->perLanguage(values: ($link['labels'] ?? null), length: self::LABEL_LENGTH);

		return array_filter(['label' => $label, 'route' => $route, 'labels' => $labels], static fn (mixed $part): bool => $part !== []);
	}//end link()

	/**
	 * Text per language: keys are language tags, values plain text.
	 *
	 * @param mixed $values The map.
	 * @param int   $length The longest value.
	 *
	 * @return array<string, string> The texts.
	 *
	 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
	 */
	public function perLanguage(mixed $values, int $length): array {
		if (is_array($values) === false) {
			return [];
		}

		$out = [];
		foreach ($values as $locale => $value) {
			$text = $this->text(value: $value, length: $length);
			if ($this->isLanguageTag(locale: $locale) === true && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end perLanguage()

	/**
	 * A scalar as trimmed text of at most $length characters, else ''.
	 *
	 * @param mixed $value  The value.
	 * @param int   $length The longest text.
	 *
	 * @return string The text.
	 *
	 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
	 */
	public function text(mixed $value, int $length): string {
		$text = '';
		if (is_scalar($value) === true) {
			$text = mb_substr(trim((string) $value), 0, $length);
		}

		return $text;
	}//end text()

	/**
	 * A path on the site (`/` and no host), or ''.
	 *
	 * @param mixed $value The configured route.
	 *
	 * @return string The route.
	 */
	private function route(mixed $value): string {
		$route = $this->text(value: $value, length: 200);
		if (preg_match('#^/[^\s]*$#', $route) !== 1 || str_starts_with($route, '//') === true) {
			return '';
		}

		return $route;
	}//end route()

	/**
	 * Whether a key is a language tag such as `nl` or `en-GB`.
	 *
	 * @param mixed $locale The key.
	 *
	 * @return bool True for a tag.
	 */
	private function isLanguageTag(mixed $locale): bool {
		return is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1;
	}//end isLanguageTag()
}//end class
