<?php

/**
 * Portaliq Head Link
 *
 * The link a collection block draws beside its heading (`headLink`): its
 * words, the id of the page it opens and, for a page of another app, that
 * app. One rule for a contributed rows block and for a collection block on
 * the portal's own overview (board conduction/PtHome "Alle tickets").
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-link-to-another-page-beside-its-heading
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Holds a block's head link to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-link-to-another-page-beside-its-heading
 */
final class HeadLink {

	/**
	 * The longest label, in characters.
	 */
	public const MAX_LABEL = 80;

	/**
	 * The block's `headLink` when well formed: a label, a page id and, for
	 * another app's page, that app. The site draws it only when the visitor
	 * is offered that page.
	 *
	 * @param array<mixed> $block The declared block.
	 *
	 * @return array<string, array<string, string>> `['headLink' => {label, page, app?}]`, or empty.
	 *
	 * @spec openspec/changes/home-inbox-senders/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-link-to-its-page-beside-its-heading
	 */
	public function keys(array $block): array {
		$link = ($block['headLink'] ?? null);
		if (is_array($link) === false || $this->isWellFormed(link: $link) === false) {
			return [];
		}

		$out = ['label' => trim((string) $link['label']), 'page' => $link['page']];
		if (isset($link['app']) === true) {
			$out['app'] = $link['app'];
		}

		return ['headLink' => $out];
	}//end keys()

	/**
	 * Whether a link has a label within bounds, a page id and, when it names
	 * one, an app id.
	 *
	 * @param array<mixed> $link The declared link.
	 *
	 * @return bool True when it does.
	 */
	private function isWellFormed(array $link): bool {
		$label = trim((string) ($link['label'] ?? ''));
		$app   = ($link['app'] ?? null);
		return $label !== '' && mb_strlen($label) <= self::MAX_LABEL
			&& $this->isId(value: ($link['page'] ?? null)) === true
			&& ($app === null || $this->isId(value: $app) === true);
	}//end isWellFormed()

	/**
	 * Whether a value names a page or an app: a letter, then letters, digits,
	 * '-' or '_', at most 64 in all.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool True when it does.
	 */
	private function isId(mixed $value): bool {
		return is_string($value) === true && preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $value) === 1;
	}//end isId()
}//end class
