<?php

/**
 * Portaliq Portal Figure Against
 *
 * What a key figure is measured against (a quota, a number of seats): a
 * second source with a field, in the shape of a figure's source. A source
 * without a field is left out, since there is no value to measure against.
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
 * @spec openspec/changes/figure-measured-against/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-be-measured-against-a-second-source
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a figure's `against` source to a fixed shape.
 *
 * @spec openspec/changes/figure-measured-against/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-be-measured-against-a-second-source
 */
class PortalFigureAgainst {

	/**
	 * A figure's `against` as `['against' => source]`, with `shareAsValue`
	 * when the figure shows its share of it as its value, or [] without a
	 * source that names a field.
	 *
	 * @param PortalOverviewFigures $figures The figures block, which shapes a source.
	 * @param array<string, mixed>  $figure  The declared figure.
	 *
	 * @return array<string, mixed> The measure.
	 *
	 * @spec openspec/changes/figure-measured-against/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-be-measured-against-a-second-source
	 * @spec openspec/changes/archive/2026-12-26-figure-share-as-value/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-show-its-share-of-what-it-is-measured-against
	 */
	public function project(PortalOverviewFigures $figures, array $figure): array {
		$against = $figures->source(source: ($figure['against'] ?? null));
		if ($against === null || isset($against['field']) === false) {
			return [];
		}

		// The share of it as the figure's value ("92%"), board commonground/PtStart.
		if (($figure['shareAsValue'] ?? null) === true) {
			return ['against' => $against, 'shareAsValue' => true];
		}

		return ['against' => $against];
	}//end project()
}//end class
