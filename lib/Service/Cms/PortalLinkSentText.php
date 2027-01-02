<?php

/**
 * The public text of the page after "Send me a sign-in link": what the
 * visitor does next, the card with the address and the tiles under it
 * (board zuidwaard/PtSignIn).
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
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-portal-may-show-a-status-page-after-a-sign-in-link-is-asked-for
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Projects `authentication.signInPage.linkSent` on named keys, plain text
 * only, a link only when it can be followed. Null when it says nothing, so
 * the portal keeps the one sentence under the form.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-portal-may-show-a-status-page-after-a-sign-in-link-is-asked-for
 */
class PortalLinkSentText {

	/**
	 * The most steps and tiles the page shows.
	 */
	public const MAX_ITEMS = 6;

	/**
	 * The status page's text, or null when it has no heading or no card title.
	 *
	 * @param mixed $source The authored `linkSent` block.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-portal-may-show-a-status-page-after-a-sign-in-link-is-asked-for
	 */
	public function project(mixed $source): ?array {
		if (is_array($source) === false) {
			return null;
		}

		$kept = $this->texts(source: $source, keys: ['title', 'intro']);
		$card = $this->texts(source: ($source['card'] ?? null), keys: ['title', 'sentLine', 'resend', 'resendWait', 'otherAddress', 'note']);
		if (($kept['title'] ?? '') === '' || ($card['title'] ?? '') === '') {
			return null;
		}

		$kept['card'] = $card;

		return $kept + $this->extras(source: $source);
	}//end project()

	/**
	 * The optional parts: steps, help, tiles and the staff link, each only when it holds something.
	 *
	 * @param array<string, mixed> $source The authored `linkSent` block.
	 *
	 * @return array<string, mixed>
	 */
	private function extras(array $source): array {
		// Every part is an array, so array_filter drops exactly the empty ones.
		return array_filter(
			[
				'steps'     => $this->items(source: ($source['steps'] ?? null), withLink: false),
				'help'      => $this->help(source: $source),
				'tiles'     => $this->items(source: ($source['tiles'] ?? null), withLink: true),
				'staffLink' => $this->staffLink(source: $source),
			]
		);
	}//end extras()

	/**
	 * The help block, or nothing when it has no text.
	 *
	 * @param array<string, mixed> $source The authored `linkSent` block.
	 *
	 * @return array<string, string>
	 */
	private function help(array $source): array {
		$help = $this->texts(source: ($source['help'] ?? null), keys: ['title', 'text']);
		if (($help['text'] ?? '') === '') {
			return [];
		}

		return $help;
	}//end help()

	/**
	 * The staff link, or nothing when it has no label or cannot be followed.
	 *
	 * @param array<string, mixed> $source The authored `linkSent` block.
	 *
	 * @return array<string, string>
	 */
	private function staffLink(array $source): array {
		$staff = $this->texts(source: ($source['staffLink'] ?? null), keys: ['text', 'label', 'href']);
		if (($staff['label'] ?? '') === '' || $this->followable(href: ($staff['href'] ?? '')) === false) {
			return [];
		}

		return $staff;
	}//end staffLink()

	/**
	 * Steps or tiles: each a title and a text, a tile also a link that can
	 * be followed. One without a title is left out.
	 *
	 * @param mixed $source   The authored list.
	 * @param bool  $withLink Whether an item may carry a link.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function items(mixed $source, bool $withLink): array {
		$kept = [];
		foreach ((array)($source ?? []) as $item) {
			$one = $this->texts(source: $item, keys: ['title', 'text']);
			if (($one['title'] ?? '') === '') {
				continue;
			}

			if ($withLink === true) {
				$one = $this->withLink(one: $one, item: $item);
			}

			$kept[] = $one;
			if (count($kept) === self::MAX_ITEMS) {
				break;
			}
		}

		return $kept;
	}//end items()

	/**
	 * An item with its link added when the link has a label and a followable address.
	 *
	 * @param array<string, mixed> $one  The item's texts.
	 * @param mixed                $item The item as stored.
	 *
	 * @return array<string, mixed>
	 */
	private function withLink(array $one, mixed $item): array {
		if (is_array($item) === false) {
			return $one;
		}

		$link = $this->texts(source: ($item['link'] ?? null), keys: ['label', 'href']);
		if (($link['label'] ?? '') !== '' && $this->followable(href: ($link['href'] ?? '')) === true) {
			$one['link'] = $link;
		}

		return $one;
	}//end withLink()

	/**
	 * The named keys of an authored block that hold text, trimmed.
	 *
	 * @param mixed        $source The block; anything but an array says nothing.
	 * @param list<string> $keys   The keys to keep.
	 *
	 * @return array<string, string>
	 */
	private function texts(mixed $source, array $keys): array {
		if (is_array($source) === false) {
			return [];
		}

		$kept = [];
		foreach ($keys as $key) {
			$value = $source[$key] ?? '';
			if (is_scalar($value) === false) {
				continue;
			}

			$value = trim((string)$value);
			if ($value !== '') {
				$kept[$key] = $value;
			}
		}

		return $kept;
	}//end texts()

	/**
	 * Whether a visitor can follow this destination: an in-site route or a
	 * web, mail or phone address.
	 *
	 * @param string $href The destination.
	 *
	 * @return bool
	 */
	private function followable(string $href): bool {
		return preg_match('#^(/(?!/)|https?://|mailto:|tel:)#i', $href) === 1;
	}//end followable()
}//end class
