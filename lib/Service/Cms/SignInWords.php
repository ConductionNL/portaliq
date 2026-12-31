<?php

/**
 * Portaliq Sign In Words
 *
 * The authored texts of the sign-in page kept in shape: trimmed scalars,
 * links a browser can follow, and buttons with a label.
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
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Keeps the sign-in page's authored words in shape. Built by PortalSignInText.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
 */
final class SignInWords {
	/**
	 * Buttons with a label; an `href` is kept only when it can be followed.
	 *
	 * @param mixed        $source The authored list.
	 * @param list<string> $keys   The keys to keep.
	 *
	 * @return list<array<string, string>> The buttons that have a label.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	public function buttons(mixed $source, array $keys): array {
		$kept = [];
		foreach ((array)($source ?? []) as $button) {
			$texts = $this->texts(source: $button, keys: $keys);
			if (isset($texts['href']) === true && $this->followable(href: $texts['href']) === false) {
				unset($texts['href']);
			}

			if (($texts['label'] ?? '') !== '') {
				$kept[] = $texts;
			}
		}

		return $kept;
	}//end buttons()

	/**
	 * The named keys of an authored block that hold text, trimmed.
	 *
	 * @param mixed        $source The block; anything but an array says nothing.
	 * @param list<string> $keys   The keys to keep.
	 *
	 * @return array<string, string> The keys that say something.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	public function texts(mixed $source, array $keys): array {
		$kept = [];
		if (is_array($source) === false) {
			return [];
		}

		foreach ($keys as $key) {
			$value = $this->text(value: ($source[$key] ?? ''));
			if ($value !== '') {
				$kept[$key] = $value;
			}
		}

		return $kept;
	}//end texts()

	/**
	 * The texts without their link when the link has no label or a
	 * destination a visitor cannot follow: a link shows whole or not at all.
	 *
	 * @param array<string, string> $texts    The kept texts.
	 * @param string                $labelKey The key of the link's label.
	 * @param string                $hrefKey  The key of the link's destination.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#scenario-the-visitor-asks-for-access
	 */
	public function withFollowableLink(array $texts, string $labelKey, string $hrefKey): array {
		if (($texts[$labelKey] ?? '') === '' || $this->followable(href: ($texts[$hrefKey] ?? '')) === false) {
			unset($texts[$labelKey], $texts[$hrefKey]);
		}

		return $texts;
	}//end withFollowableLink()

	/**
	 * Whether a visitor can follow this destination: an in-site route or a
	 * web, mail or phone address.
	 *
	 * @param string $href The destination.
	 *
	 * @return bool True when it may be rendered as a link.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	public function followable(string $href): bool {
		return preg_match('#^(/(?!/)|https?://|mailto:|tel:)#i', $href) === 1;
	}//end followable()

	/**
	 * A scalar as trimmed text; anything else as empty.
	 *
	 * @param mixed $value The authored value.
	 *
	 * @return string The text.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	public function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end text()

	/**
	 * One part of a sign-in text source, null when the source is not a map.
	 *
	 * @param mixed  $source The source.
	 * @param string $key    The part.
	 *
	 * @return mixed The part, or null.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	public function part(mixed $source, string $key): mixed {
		if (is_array($source) === false) {
			return null;
		}

		return ($source[$key] ?? null);
	}//end part()

	/**
	 * The one value a field may take, when the authored value is it; else
	 * empty, so an unknown layout or tone leaves the page as it was.
	 *
	 * @param mixed  $value   The authored value.
	 * @param string $allowed The value the field knows.
	 *
	 * @return string The allowed value, or ''.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	public function oneOf(mixed $value, string $allowed): string {
		if ($this->text(value: $value) !== $allowed) {
			return '';
		}

		return $allowed;
	}//end oneOf()

	/**
	 * The trimmed strings of an authored list that say something; nothing
	 * when it is not a list.
	 *
	 * @param mixed $source The authored list.
	 *
	 * @return list<string> The strings.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	public function strings(mixed $source): array {
		if (is_array($source) === false) {
			return [];
		}

		$strings = array_map(
			callback: fn (string $value): string => $this->text(value: $value),
			array: array_filter(array: $source, callback: 'is_string')
		);

		return array_values(array_filter(array: $strings, callback: static fn (string $value): bool => $value !== ''));
	}//end strings()
}//end class
