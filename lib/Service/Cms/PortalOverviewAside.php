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

		$title = $this->text(value: ($block['title'] ?? ''), length: self::LABEL_LENGTH);
		$text  = $this->text(value: ($block['text'] ?? ''), length: self::TEXT_LENGTH);
		if ($title === '' || $text === '') {
			return null;
		}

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
				'titles' => $this->perLanguage(values: ($block['titles'] ?? null), length: self::LABEL_LENGTH),
				'texts'  => $this->perLanguage(values: ($block['texts'] ?? null), length: self::TEXT_LENGTH),
				'tone'   => $tone,
				'icon'   => $icon,
				'link'   => $this->link(link: ($block['link'] ?? null)),
			],
			fn (mixed $part): bool => $part !== '' && $part !== []
		);
	}//end block()

	/**
	 * A link to a page of the site: `{label, labels?, route}`, or [].
	 *
	 * @param mixed $link The link.
	 *
	 * @return array<string, mixed> The link.
	 */
	private function link(mixed $link): array {
		if (is_array($link) === false) {
			return [];
		}

		$label = $this->text(value: ($link['label'] ?? ''), length: self::LABEL_LENGTH);
		$route = $this->text(value: ($link['route'] ?? ''), length: 200);
		if ($label === '' || preg_match('#^/[^\s]*$#', $route) !== 1 || str_starts_with($route, '//') === true) {
			return [];
		}

		$out    = ['label' => $label, 'route' => $route];
		$labels = $this->perLanguage(values: ($link['labels'] ?? null), length: self::LABEL_LENGTH);
		if ($labels !== []) {
			$out['labels'] = $labels;
		}

		return $out;
	}//end link()

	/**
	 * Text per language: keys are language tags, values plain text.
	 *
	 * @param mixed $values The map.
	 * @param int   $length The longest value.
	 *
	 * @return array<string, string> The texts.
	 */
	private function perLanguage(mixed $values, int $length): array {
		if (is_array($values) === false) {
			return [];
		}

		$out = [];
		foreach ($values as $locale => $value) {
			$text = $this->text(value: $value, length: $length);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $text !== '') {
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
	 */
	private function text(mixed $value, int $length): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string)$value), 0, $length);
	}//end text()
}//end class
