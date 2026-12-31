<?php

/**
 * Portaliq Column Link Normaliser (line-column-link)
 *
 * A column of a field of lines MAY read as a link (`render: link`): `href` is
 * the address with `{value}` standing for the line's value, and `text` the
 * word the link reads ('Details' under Actie on board
 * conduction/PtEnvironment). Only an address on the portal's own host (a
 * path starting with one `/`) or an https address is kept, so a declared
 * column can never carry a script or another scheme into the page.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/changes/line-column-link/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a link column's `href` and `text`, or turns the column back to text
 * when either is unusable.
 *
 * @spec openspec/changes/line-column-link/specs/portal-contribution-contract/spec.md
 */
class ColumnLinkNormaliser {
	/**
	 * The longest address template kept.
	 */
	private const MAX_HREF_LENGTH = 500;

	/**
	 * The longest link word kept.
	 */
	private const MAX_TEXT_LENGTH = 200;

	/**
	 * The entry with its `href` and `text` when it is a link column with a
	 * usable address and word; a link column without them reads as text.
	 *
	 * @param array<string, mixed> $entry  The column so far.
	 * @param array<mixed>         $source The declared column.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/line-column-link/specs/portal-contribution-contract/spec.md
	 */
	public function apply(array $entry, array $source): array {
		if (($entry['render'] ?? null) !== 'link') {
			return $entry;
		}

		$href = ($source['href'] ?? null);
		$text = ($source['text'] ?? null);
		if (self::isAddress(href: $href) === false || self::isWord(text: $text) === false) {
			$entry['render'] = 'text';
			return $entry;
		}

		$entry['href'] = $href;
		$entry['text'] = $text;
		return $entry;
	}//end apply()

	/**
	 * A total, which is one figure of the record and never links: one that
	 * asked for the link render reads as text.
	 *
	 * @param array<string, mixed>|null $entry The total, or null.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/line-column-link/specs/portal-contribution-contract/spec.md
	 */
	public function forTotal(?array $entry): ?array {
		if ($entry !== null && ($entry['render'] ?? null) === 'link') {
			$entry['render'] = 'text';
		}

		return $entry;
	}//end forTotal()

	/**
	 * Whether an address template is an https address or a path on the
	 * portal's own host, with `{value}` in it.
	 *
	 * @param mixed $href The declared template.
	 *
	 * @return bool
	 */
	private static function isAddress(mixed $href): bool {
		if (is_string($href) === false || strlen($href) > self::MAX_HREF_LENGTH || str_contains($href, '{value}') === false) {
			return false;
		}

		return preg_match('#^(https://[^/\s]+|/(?!/))[^\s]*$#', $href) === 1;
	}//end isAddress()

	/**
	 * Whether a link word is a non-empty string of at most 200 characters.
	 *
	 * @param mixed $text The declared word.
	 *
	 * @return bool
	 */
	private static function isWord(mixed $text): bool {
		return is_string($text) === true && trim($text) !== '' && mb_strlen($text) <= self::MAX_TEXT_LENGTH;
	}//end isWord()
}//end class
