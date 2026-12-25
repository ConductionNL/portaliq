<?php

/**
 * The public text of the block on how to get an account under the sign-in
 * form (board conduction/PtSignIn "Nog geen account?").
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
 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-sign-in-may-say-how-to-get-an-account
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Projects `authentication.signInPage.accountHelp`: a title, a text and a
 * line with one link, plain text only. Null without a title; the link only
 * with a label and an address that can be followed.
 *
 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-sign-in-may-say-how-to-get-an-account
 */
class PortalAccountHelpText {

	/**
	 * Constructor.
	 *
	 * @param SignInWords $words The plain-text helpers.
	 */
	public function __construct(
		private readonly SignInWords $words=new SignInWords(),
	) {
	}//end __construct()

	/**
	 * The page's parts with the block under `accountHelp`, when it has a title.
	 *
	 * @param array<string, mixed> $kept The parts so far.
	 * @param mixed                $page The authored `signInPage`.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-sign-in-may-say-how-to-get-an-account
	 */
	public function onto(array $kept, mixed $page): array {
		$help = $this->project(source: $this->words->part(source: $page, key: 'accountHelp'));
		return [...$kept, ...array_filter(array: ['accountHelp' => $help])];
	}//end onto()

	/**
	 * The block, or null when it has no title.
	 *
	 * @param mixed $source The authored `accountHelp`.
	 *
	 * @return array<string, mixed>|null `title`, `text?` and `link?` (`text?`, `label`, `href`).
	 *
	 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-sign-in-may-say-how-to-get-an-account
	 */
	public function project(mixed $source): ?array {
		$help = $this->words->texts(source: $source, keys: ['title', 'text']);
		if (($help['title'] ?? '') === '') {
			return null;
		}

		$link = $this->words->texts(source: $this->words->part(source: $source, key: 'link'), keys: ['text', 'label', 'href']);
		if (($link['label'] ?? '') !== '' && $this->words->followable(href: ($link['href'] ?? '')) === true) {
			$help['link'] = $link;
		}

		return $help;
	}//end project()
}//end class
