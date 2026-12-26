<?php

/**
 * Portaliq Portal Figure Measures
 *
 * What a key figure is measured against and the counts its note names, in
 * one projection, so the figures block spreads them in one step.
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
 * @spec openspec/changes/figure-subset-counts/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-note-may-name-counts-of-its-own-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Joins a figure's `against` and `counts` projections.
 *
 * @spec openspec/changes/figure-subset-counts/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-note-may-name-counts-of-its-own-rows
 */
class PortalFigureMeasures {

	/**
	 * A figure's `against`, `shareAsValue` and `counts`, where given.
	 *
	 * @param PortalOverviewFigures $figures The figures block, which shapes a source.
	 * @param array<string, mixed>  $figure  The declared figure.
	 *
	 * @return array<string, mixed> The measures.
	 *
	 * @spec openspec/changes/figure-subset-counts/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-note-may-name-counts-of-its-own-rows
	 */
	public function project(PortalOverviewFigures $figures, array $figure): array {
		return [
			...(new PortalFigureAgainst())->project(figures: $figures, figure: $figure),
			...(new PortalFigureCounts())->project(figures: $figures, figure: $figure),
		];
	}//end project()
}//end class
