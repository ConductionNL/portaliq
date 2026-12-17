<?php

/**
 * Portaliq Portal Footer
 *
 * The footer's content on named keys only, split from {@see PortalShell}.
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
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Projects the portal's authored footer onto the keys the public site serves.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
 */
class PortalFooter {

	/**
	 * Constructor.
	 *
	 * @param PortalFooterOverlay $overlay The footer's text per language.
	 */
	public function __construct(
		private readonly PortalFooterOverlay $overlay=new PortalFooterOverlay(),
	) {
	}//end __construct()

	/**
	 * The portal's footer content, on named keys only.
	 *
	 * A social link, legal link or badge without a label or a followable
	 * destination is dropped: a link that leads nowhere, or names nothing, is
	 * worse than no link.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed> `{description, colophon, socials, legalLinks, badges, cta, contact, ground?, brandColumn?, layout?, translations?}`;
	 *                              each list holds `{label, href}` entries, `translations` the same parts per language.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
	 */
	public function project(array $portal): array {
		$footer = $portal['footer'] ?? [];
		if (is_array($footer) === false) {
			$footer = [];
		}

		$public       = $this->footerParts(footer: $footer) + $this->footerLook(footer: $footer);
		$translations = [];
		foreach ($this->overlay->languages(footer: $footer) as $locale => $merged) {
			$translations[$locale] = $this->footerParts(footer: $merged);
		}

		if ($translations !== []) {
			$public['translations'] = $translations;
		}

		return $public;
	}//end project()

	/**
	 * How the footer stands on the page, the same in every language: `ground`
	 * only when it is `light`, `brandColumn` only when the portal turned the
	 * brand column off, `layout` only when it is `bar` (one light row, board
	 * conduction/PtFooter). A footer that sets none of them keeps its shape.
	 *
	 * @param array<array-key, mixed> $footer The authored footer.
	 *
	 * @return array<string, mixed> `{ground?: 'light', brandColumn?: false, layout?: 'bar'}`.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-stand-its-footer-on-a-light-ground-with-only-its-menu-columns
	 */
	private function footerLook(array $footer): array {
		$look = [];
		if (($footer['ground'] ?? null) === 'light') {
			$look['ground'] = 'light';
		}

		if (($footer['brandColumn'] ?? null) === false) {
			$look['brandColumn'] = false;
		}

		if (($footer['layout'] ?? null) === 'bar') {
			$look['layout'] = 'bar';
		}

		return $look;
	}//end footerLook()

	/**
	 * One language's footer content, on named keys only.
	 *
	 * @param array<array-key, mixed> $footer The authored footer, or a language's merge of it.
	 *
	 * @return array<string, mixed> `{description, colophon, socials, legalLinks, badges, cta, contact}`.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-may-speak-each-language-of-the-site
	 */
	private function footerParts(array $footer): array {
		$cta = $this->links(entries: [($footer['cta'] ?? null)], extra: null);

		return [
			'description' => $this->text(value: ($footer['description'] ?? '')),
			'colophon'    => $this->text(value: ($footer['colophon'] ?? '')),
			'socials'     => $this->links(entries: ($footer['socials'] ?? []), extra: 'icon'),
			'legalLinks'  => $this->links(entries: ($footer['legalLinks'] ?? []), extra: null),
			'badges'      => $this->links(entries: ($footer['badges'] ?? []), extra: null),
			'cta'         => ($cta[0] ?? null),
			'contact'     => $this->contact(contact: ($footer['contact'] ?? null)),
		];
	}//end footerParts()

	/**
	 * The footer's contact column: a title and plain lines, a line with a
	 * followable `href` rendered as a link. Null when it has no line.
	 *
	 * @param mixed $contact The authored column.
	 *
	 * @return array{title: string, lines: list<array<string, string>>}|null The column.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
	 */
	private function contact(mixed $contact): ?array {
		if (is_array($contact) === false) {
			return null;
		}

		$lines = $this->contactLines(contact: $contact);
		if ($lines === []) {
			return null;
		}

		return ['title' => $this->text(value: ($contact['title'] ?? '')), 'lines' => $lines];
	}//end contact()

	/**
	 * The contact column's lines that carry text.
	 *
	 * @param array<string, mixed> $contact The authored column.
	 *
	 * @return list<array<string, string>>
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
	 */
	private function contactLines(array $contact): array {
		$lines = [];
		foreach ((array)($contact['lines'] ?? []) as $line) {
			$kept = $this->contactLine(line: $line);
			if ($kept !== null) {
				$lines[] = $kept;
			}
		}

		return $lines;
	}//end contactLines()

	/**
	 * One contact line: its text, and its `href` when followable. Null without text.
	 *
	 * @param mixed $line The authored line.
	 *
	 * @return array<string, string>|null
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
	 */
	private function contactLine(mixed $line): array|null {
		if (is_array($line) === false) {
			return null;
		}

		$text = $this->text(value: ($line['text'] ?? ''));
		if ($text === '') {
			return null;
		}

		$kept = ['text' => $text];
		$href = $this->text(value: ($line['href'] ?? ''));
		if ($this->followable(href: $href) === true) {
			$kept['href'] = $href;
		}

		return $kept;
	}//end contactLine()

	/**
	 * The entries that carry both a label and a followable destination.
	 *
	 * @param mixed       $entries The authored list.
	 * @param string|null $extra   One more text key an entry may carry.
	 *
	 * @return list<array<string, string>> `{label, href}` entries, plus `$extra` when set.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 */
	private function links(mixed $entries, ?string $extra): array {
		$kept = [];
		if (is_array($entries) === false) {
			return [];
		}

		foreach ($entries as $entry) {
			$link = $this->linkOf(entry: $entry, extra: $extra);
			if ($link !== null) {
				$kept[] = $link;
			}
		}

		return $kept;
	}//end links()

	/**
	 * One entry's `{label, href}`, plus `$extra` when set; null without a
	 * label or a followable destination.
	 *
	 * @param mixed       $entry The authored entry.
	 * @param string|null $extra One more text key an entry may carry.
	 *
	 * @return array<string, string>|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 */
	private function linkOf(mixed $entry, string|null $extra): array|null {
		if (is_array($entry) === false) {
			return null;
		}

		$label = $this->text(value: ($entry['label'] ?? ''));
		$href  = $this->text(value: ($entry['href'] ?? ''));
		if ($label === '' || $this->followable(href: $href) === false) {
			return null;
		}

		return $this->withExtra(link: ['label' => $label, 'href' => $href], entry: $entry, extra: $extra);
	}//end linkOf()

	/**
	 * The link with the entry's `$extra` text when set.
	 *
	 * @param array<string, string> $link  The link.
	 * @param array<string, mixed>  $entry The authored entry.
	 * @param string|null           $extra One more text key an entry may carry.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 */
	private function withExtra(array $link, array $entry, string|null $extra): array {
		if ($extra !== null && $this->text(value: ($entry[$extra] ?? '')) !== '') {
			$link[$extra] = $this->text(value: $entry[$extra]);
		}

		return $link;
	}//end withExtra()

	/**
	 * Whether a visitor can follow this destination: an in-site route or a
	 * web, mail or phone address. A `javascript:` or `data:` target is not.
	 *
	 * @param string $href The destination.
	 *
	 * @return bool True when it may be rendered as a link.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 */
	private function followable(string $href): bool {
		return preg_match('#^(/(?!/)|https?://|mailto:|tel:)#i', $href) === 1;
	}//end followable()

	/**
	 * A scalar as trimmed text; anything else as empty.
	 *
	 * @param mixed $value The authored value.
	 *
	 * @return string The text.
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end text()
}//end class
