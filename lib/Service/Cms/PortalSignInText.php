<?php

/**
 * The public text of a portal's sign-in page: a card per way in and the page
 * around the cards (site-chrome-follows-the-design).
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
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Projects `authentication.modeLabels` and `authentication.signInPage` on
 * named keys, plain text only, a link only when it can be followed.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
 */
class PortalSignInText {

	/**
	 * Constructor.
	 *
	 * @param PortalSignInOverlay $overlay  Writes a language's text over the site's own.
	 * @param PortalLinkSentText  $linkSent The page after a sign-in link is asked for.
	 */
	public function __construct(
		private readonly PortalSignInOverlay $overlay=new PortalSignInOverlay(),
		private readonly PortalLinkSentText $linkSent=new PortalLinkSentText(),
	) {
	}//end __construct()

	/**
	 * The ways in a sign-in card may be written for (the portal's modes
	 * besides `public`).
	 */
	public const MODES = ['nextcloud', 'local', 'oidc', 'digid', 'eherkenning', 'eidas', 'email-link'];

	/**
	 * The sign-in keys of an authentication block that say something.
	 *
	 * @param array<array-key, mixed> $auth The portal's authentication block.
	 *
	 * @return array<string, mixed> `modeLabels`, `signInPage` and `translations`, each only when not empty.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	public function project(array $auth): array {
		$public = $this->projectOne(auth: $auth);

		$translations = $this->translations(auth: $auth);
		if ($translations !== []) {
			$public['translations'] = $translations;
		}

		return $public;
	}//end project()

	/**
	 * The cards and the page text of one language.
	 *
	 * @param array<array-key, mixed> $auth The authentication block, or a language's merge of it.
	 *
	 * @return array<string, mixed> `modeLabels` and `signInPage`, each only when not empty.
	 */
	private function projectOne(array $auth): array {
		$public = [];
		$labels = $this->modeLabels(labels: ($auth['modeLabels'] ?? []));
		if ($labels !== []) {
			$public['modeLabels'] = $labels;
		}

		$page = $this->signInPage(page: ($auth['signInPage'] ?? []));
		if ($page !== []) {
			$public['signInPage'] = $page;
		}

		return $public;
	}//end projectOne()

	/**
	 * The sign-in text in each other language of the site: a language's
	 * `translations` entry written over the site's own text, part by part,
	 * so a translation that leaves a part out keeps the site's own. Keys are
	 * language tags (`en`, `en-GB`); anything else is left out.
	 *
	 * @param array<array-key, mixed> $auth The portal's authentication block.
	 *
	 * @return array<string, array<string, mixed>> Language to `{modeLabels?, signInPage?}`.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-may-speak-each-language-of-the-site
	 */
	private function translations(array $auth): array {
		$authored = $auth['translations'] ?? null;
		if (is_array($authored) === false) {
			return [];
		}

		$out = [];
		foreach ($authored as $locale => $overlay) {
			if (is_string($locale) === false
				|| preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) !== 1
				|| is_array($overlay) === false
			) {
				continue;
			}

			$one = $this->projectOne(auth: $this->overlay->merged(auth: $auth, overlay: $overlay));
			if ($one !== []) {
				$out[$locale] = $one;
			}
		}

		return $out;
	}//end translations()

	/**
	 * The sign-in card per way in: title, text, button, hint and icon, each
	 * plain text. A mode the portal could not offer is dropped; so is a card
	 * that says nothing.
	 *
	 * @param mixed $labels The authored map, mode to card.
	 *
	 * @return array<string, array<string, string>> Mode to `{title?, text?, button?, hint?, icon?}`.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	private function modeLabels(mixed $labels): array {
		if (is_array($labels) === false) {
			return [];
		}

		$kept = [];
		foreach (self::MODES as $mode) {
			$card = $labels[$mode] ?? null;
			if (is_array($card) === false) {
				continue;
			}

			// `form: password` draws the account's fields in the page (portal-sign-in-in-page).
			$texts = $this->texts(
				source: $card,
				keys: ['title', 'text', 'button', 'hint', 'icon', 'form', 'userLabel', 'userPlaceholder', 'passwordLabel', 'lostPasswordLabel']
			);
			if ($texts !== []) {
				$kept[$mode] = $texts;
			}
		}

		return $kept;
	}//end modeLabels()

	/**
	 * The text around the sign-in cards: the page's title and intro, a
	 * notice under the cards, a line for staff with its link, and a side
	 * panel of points. Plain text; a link only when it can be followed.
	 *
	 * @param mixed $page The authored block.
	 *
	 * @return array<string, mixed> The parts that say something.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	private function signInPage(mixed $page): array {
		if (is_array($page) === false) {
			return [];
		}

		$kept = $this->texts(source: $page, keys: ['title', 'intro']);
		$kept = $this->withNotice(kept: $kept, page: $page);
		$kept = $this->withStaffLink(kept: $kept, page: $page);

		$kept = $this->withPanel(kept: $kept, page: $page);
		$kept = $this->withGround(kept: $kept, page: $page);
		$kept = $this->withUnavailable(kept: $kept, page: $page);

		// The page after "Send me a sign-in link" (board zuidwaard/PtSignIn).
		$sent = $this->linkSent->project(source: ($page['linkSent'] ?? null));
		if ($sent !== null) {
			$kept['linkSent'] = $sent;
		}

		return $this->withBlocks(kept: $kept, page: $page);
	}//end signInPage()

	/**
	 * The parts with the page's ground, when it is one the page knows.
	 *
	 * @param array<string, mixed>    $kept The parts so far.
	 * @param array<array-key, mixed> $page The authored block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-page-may-carry-blocks-beside-its-cards
	 */
	private function withGround(array $kept, array $page): array {
		// `breadcrumb: false`: the page stands without a trail.
		if (($page['breadcrumb'] ?? null) === false) {
			$kept['breadcrumb'] = false;
		}

		if ($this->text(value: ($page['ground'] ?? '')) === 'primary-light') {
			$kept['ground'] = 'primary-light';
		}

		return $kept;
	}//end withGround()

	/**
	 * The parts with the card of ways shown but not offered here, when it
	 * says something: a title, a text, buttons with a label and an icon
	 * name, and a note.
	 *
	 * @param array<string, mixed>    $kept The parts so far.
	 * @param array<array-key, mixed> $page The authored block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-page-may-carry-blocks-beside-its-cards
	 */
	private function withUnavailable(array $kept, array $page): array {
		$source  = $page['unavailable'] ?? null;
		$card    = $this->texts(source: $source, keys: ['title', 'text', 'note']);
		$buttons = $this->buttons(source: $this->part(source: $source, key: 'buttons'), keys: ['label', 'icon']);
		if ($buttons !== []) {
			$card['buttons'] = $buttons;
		}

		if ($card !== []) {
			$kept['unavailable'] = $card;
		}

		return $kept;
	}//end withUnavailable()

	/**
	 * The parts with the blocks beside the cards: each a tone, a title, a
	 * text, buttons and a link, a destination only when it can be followed.
	 *
	 * @param array<string, mixed>    $kept The parts so far.
	 * @param array<array-key, mixed> $page The authored block.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-page-may-carry-blocks-beside-its-cards
	 */
	private function withBlocks(array $kept, array $page): array {
		$blocks = [];
		foreach ((array)($page['blocks'] ?? []) as $source) {
			$block   = $this->texts(source: $source, keys: ['tone', 'title', 'text']);
			$buttons = $this->buttons(source: $this->part(source: $source, key: 'buttons'), keys: ['label', 'href']);
			if ($buttons !== []) {
				$block['buttons'] = $buttons;
			}

			$link = $this->texts(source: $this->part(source: $source, key: 'link'), keys: ['label', 'href']);
			if (($link['label'] ?? '') !== '' && $this->followable(href: ($link['href'] ?? '')) === true) {
				$block['link'] = $link;
			}

			if (($block['title'] ?? '') !== '' || ($block['text'] ?? '') !== '') {
				$blocks[] = $block;
			}
		}

		if ($blocks !== []) {
			$kept['blocks'] = $blocks;
		}

		return $kept;
	}//end withBlocks()

	/**
	 * Buttons with a label; an `href` is kept only when it can be followed.
	 *
	 * @param mixed        $source The authored list.
	 * @param list<string> $keys   The keys to keep.
	 *
	 * @return list<array<string, string>> The buttons that have a label.
	 */
	private function buttons(mixed $source, array $keys): array {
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
	 * The parts with the notice under the cards, when it has a text.
	 *
	 * @param array<string, mixed>    $kept The parts so far.
	 * @param array<array-key, mixed> $page The authored block.
	 *
	 * @return array<string, mixed>
	 */
	private function withNotice(array $kept, array $page): array {
		$notice = $this->texts(source: ($page['notice'] ?? null), keys: ['title', 'text']);
		if (($notice['text'] ?? '') !== '') {
			$kept['notice'] = $notice;
		}

		return $kept;
	}//end withNotice()

	/**
	 * The parts with the line for staff, when it has a label and a link that can be followed.
	 *
	 * @param array<string, mixed>    $kept The parts so far.
	 * @param array<array-key, mixed> $page The authored block.
	 *
	 * @return array<string, mixed>
	 */
	private function withStaffLink(array $kept, array $page): array {
		$staff = $this->texts(source: ($page['staffLink'] ?? null), keys: ['text', 'label', 'href']);
		if (($staff['label'] ?? '') !== '' && $this->followable(href: ($staff['href'] ?? '')) === true) {
			$kept['staffLink'] = $staff;
		}

		return $kept;
	}//end withStaffLink()

	/**
	 * The parts with the side panel, when it has points.
	 *
	 * @param array<string, mixed>    $kept The parts so far.
	 * @param array<array-key, mixed> $page The authored block.
	 *
	 * @return array<string, mixed>
	 */
	private function withPanel(array $kept, array $page): array {
		$panel = $this->panel(panel: ($page['panel'] ?? null));
		if ($panel !== null) {
			$kept['panel'] = $panel;
		}

		return $kept;
	}//end withPanel()

	/**
	 * The side panel: a title and the points that have a title. Null when
	 * it says nothing.
	 *
	 * @param mixed $panel The authored panel.
	 *
	 * @return array{title: string, items: list<array<string, string>>}|null The panel.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	private function panel(mixed $panel): ?array {
		if (is_array($panel) === false) {
			return null;
		}

		$items = [];
		foreach ((array)($panel['items'] ?? []) as $item) {
			$texts = $this->texts(source: $item, keys: ['title', 'text', 'icon']);
			if (($texts['title'] ?? '') !== '') {
				$items[] = $texts;
			}
		}

		$title = $this->text(value: ($panel['title'] ?? ''));
		if ($title === '' && $items === []) {
			return null;
		}

		return ['title' => $title, 'items' => $items];
	}//end panel()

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
	private function texts(mixed $source, array $keys): array {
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
	 * Whether a visitor can follow this destination: an in-site route or a
	 * web, mail or phone address.
	 *
	 * @param string $href The destination.
	 *
	 * @return bool True when it may be rendered as a link.
	 *
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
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
	 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-must-offer-each-way-in-as-a-card-for-its-role
	 */
	private function text(mixed $value): string {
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
	 */
	private function part(mixed $source, string $key): mixed {
		if (is_array($source) === false) {
			return null;
		}

		return ($source[$key] ?? null);
	}//end part()
}//end class
