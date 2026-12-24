<?php

/**
 * Portaliq Portal Overview Aside (overview-facts-check-and-aside)
 *
 * The portal's own short blocks in the side column of the signed-in
 * overview, under the organisation card: a heading, a sentence and at most
 * one link to a page of the site, drawn plain or on the tinted surface
 * ("Zo herken je KVK", "Hulp nodig?" on board kvk/PtHome). Heading, text and
 * link label may carry other languages by language code.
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
 * Holds a portal's overview side blocks to a fixed shape.
 *
 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
 */
class PortalOverviewAside {

	/**
	 * The shared text and link fields.
	 *
	 * @var PortalSiteText
	 */
	private readonly PortalSiteText $siteText;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->siteText = new PortalSiteText();
	}//end __construct()

	/**
	 * At most this many blocks.
	 */
	public const MAX_BLOCKS = 4;

	/**
	 * The longest heading or link label, in characters.
	 */
	private const LABEL_LENGTH = 80;

	/**
	 * The longest text, in characters.
	 */
	private const TEXT_LENGTH = 400;

	/**
	 * The blocks, well formed: `[{title, titles?, text, texts?, tone?, link?}]`.
	 * A block without a title or without a text is left out; `tone` is kept
	 * only as `tint`; a link without a label or an in-site route is dropped.
	 *
	 * @param mixed $blocks The portal's `overviewAside`.
	 *
	 * @return array<int, array<string, mixed>> The blocks.
	 *
	 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
	 */
	public function project(mixed $blocks): array {
		if (is_array($blocks) === false || array_is_list($blocks) === false) {
			return [];
		}

		$out = [];
		foreach ($blocks as $block) {
			$one = $this->block(block: $block);
			if ($one === null) {
				continue;
			}

			$out[] = $one;
			if (count($out) === self::MAX_BLOCKS) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * One block, or null when it has no title or no text.
	 *
	 * @param mixed $block The block as stored.
	 *
	 * @return array<string, mixed>|null The block.
	 */
	private function block(mixed $block): ?array {
		if (is_array($block) === false) {
			return null;
		}

		$title = $this->siteText->text(value: ($block['title'] ?? ''), length: self::LABEL_LENGTH);
		$text  = $this->siteText->text(value: ($block['text'] ?? ''), length: self::TEXT_LENGTH);
		if ($title === '' || $text === '') {
			return null;
		}

		return $this->parts(block: $block, title: $title, text: $text);
	}//end block()

	/**
	 * The block's parts that are set, in the order the site has always read.
	 *
	 * @param array<string, mixed> $block The block as stored.
	 * @param string               $title The block's title.
	 * @param string               $text  The block's text.
	 *
	 * @return array<string, mixed>
	 */
	private function parts(array $block, string $title, string $text): array {
		// An optional icon before the title, by its Material Design Icons
		// name ("ShieldCheck"); the site draws only names it knows.
		$icon = $block['icon'] ?? '';
		if (is_string($icon) === false || preg_match('/^[A-Z][A-Za-z0-9]{1,48}$/', $icon) !== 1) {
			$icon = '';
		}

		$tone = '';
		if (($block['tone'] ?? '') === 'tint') {
			$tone = 'tint';
		}

		// Only the parts that are set, in the order the site has always read.
		return array_filter(
			[
				'title'  => $title,
				'text'   => $text,
				'titles' => $this->siteText->perLanguage(values: ($block['titles'] ?? null), length: self::LABEL_LENGTH),
				'texts'  => $this->siteText->perLanguage(values: ($block['texts'] ?? null), length: self::TEXT_LENGTH),
				'tone'   => $tone,
				'icon'   => $icon,
				'link'   => $this->siteText->link(link: ($block['link'] ?? null)),
			],
			fn (mixed $part): bool => $part !== '' && $part !== []
		);
	}//end parts()
}//end class
