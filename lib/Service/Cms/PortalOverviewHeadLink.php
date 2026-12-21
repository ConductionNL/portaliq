<?php

/**
 * Portaliq Portal Overview Head Link (home-inbox-senders)
 *
 * The link a collection block on the portal's own overview draws beside its
 * heading (board conduction/PtHome "Alle tickets" over "Open tickets"): its
 * words and the id of the page it opens, with the app when that page is
 * another app's.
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
 * @spec openspec/changes/home-inbox-senders/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-link-to-its-page-beside-its-heading
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds an overview collection block's head link to a fixed shape.
 *
 * @spec openspec/changes/home-inbox-senders/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-link-to-its-page-beside-its-heading
 */
final class PortalOverviewHeadLink {

	/**
	 * The longest link label, in characters.
	 */
	public const MAX_LABEL = 120;

	/**
	 * The block's `headLink`, when well formed. The site draws it only when
	 * the visitor is offered that page.
	 *
	 * @param array<mixed> $block The declared block.
	 *
	 * @return array<string, array<string, string>> `['headLink' => {label, page, app?}]`, or empty.
	 *
	 * @spec openspec/changes/home-inbox-senders/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-link-to-its-page-beside-its-heading
	 */
	public function keys(array $block): array {
		$link = ($block['headLink'] ?? null);
		if (is_array($link) === false) {
			return [];
		}

		$label = trim((string) ($link['label'] ?? ''));
		$page  = ($link['page'] ?? null);
		$app   = ($link['app'] ?? null);
		if ($label === '' || mb_strlen($label) > self::MAX_LABEL || $this->isId(value: $page) === false
			|| ($app !== null && $this->isId(value: $app) === false)
		) {
			return [];
		}

		$out = ['label' => $label, 'page' => $page];
		if ($app !== null) {
			$out['app'] = $app;
		}

		return ['headLink' => $out];
	}//end keys()

	/**
	 * Whether a value names a page or an app: letters, digits, '-' and '_'.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool True when it does.
	 */
	private function isId(mixed $value): bool {
		return is_string($value) === true && preg_match('/^[A-Za-z0-9_-]{1,80}$/', $value) === 1;
	}//end isId()
}//end class
