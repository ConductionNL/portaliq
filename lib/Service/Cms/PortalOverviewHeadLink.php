<?php

/**
 * Portaliq Portal Overview Head Link
 *
 * The link an app block on the declared overview draws beside its heading
 * (board commonground/PtStart: "Alle tickets" beside "Open tickets", "Naar de
 * omgeving" beside the health tiles): its words in each language, the id of
 * the page it opens and, for a page of another app, that app.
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
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-an-app-block-on-the-overview-may-link-to-another-page-beside-its-heading
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds an overview block's `headLink` to a fixed shape.
 *
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-an-app-block-on-the-overview-may-link-to-another-page-beside-its-heading
 */
class PortalOverviewHeadLink {

	/**
	 * Constructor.
	 *
	 * @param PortalOverviewFigures $figures Reads the per-language wording.
	 */
	public function __construct(
		private readonly PortalOverviewFigures $figures=new PortalOverviewFigures(),
	) {
	}//end __construct()

	/**
	 * The block's head link as `['headLink' => link]`, or nothing when it has
	 * no words or names no well-formed page.
	 *
	 * @param array<mixed> $block The declared block.
	 *
	 * @return array<string, array<string, mixed>> The key, or empty.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-an-app-block-on-the-overview-may-link-to-another-page-beside-its-heading
	 */
	public function keys(array $block): array {
		$link = ($block['headLink'] ?? null);
		if (is_array($link) === false) {
			return [];
		}

		$words = $this->figures->wording(entry: $link, field: 'label');
		$page  = $this->figures->identifier(value: ($link['page'] ?? ''));
		$app   = $this->figures->identifier(value: ($link['app'] ?? ''));
		if (isset($words['label']) === false || $page === '') {
			return [];
		}

		$out = [...$words, 'page' => $page];
		if ($app !== '') {
			$out['app'] = $app;
		}

		return ['headLink' => $out];
	}//end keys()
}//end class
