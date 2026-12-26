<?php

/**
 * Portaliq Portal Figure Link
 *
 * The link of a figure in a portal-declared overview: a path inside the
 * portal or an https address. Anything else (another scheme, a `//host`
 * address, spaces) is dropped, so a declared overview cannot smuggle a
 * `javascript:` link into a tile.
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
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a figure's `href` to a path inside the portal or an https address.
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
 */
class PortalFigureLink {

	/**
	 * The longest link, in characters.
	 */
	private const LENGTH = 120;

	/**
	 * A figure's `href` when it is a path inside the portal or an https address.
	 *
	 * @param array<string, mixed> $figure The figure.
	 *
	 * @return array<string, string> `['href' => ...]`, or an empty array.
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
	 */
	public function project(array $figure): array {
		$href = ($figure['href'] ?? '');
		if (is_string($href) === false) {
			return [];
		}

		$href = mb_substr(trim($href), 0, self::LENGTH);
		if (preg_match('#^(/(?!/)|https://)[^\s<>"]+$#', $href) !== 1) {
			return [];
		}

		return ['href' => $href];
	}//end project()
}//end class
