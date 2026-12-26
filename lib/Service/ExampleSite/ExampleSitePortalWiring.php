<?php

/**
 * Portaliq Example Site Portal Wiring
 *
 * The fields of a portal that tie it to this instance, which a reload never writes.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\ExampleSite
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
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-never-writes-the-portals-instance-wiring
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

/**
 * The instance wiring of a portal: the organisation it belongs to, its
 * domains, its client link, and how visitors sign in (modes, trust levels,
 * registration groups). An instance sets these for itself, so a reload of the
 * shipped site leaves them as stored. The presentation of signing in (the
 * sign-in page, the mode labels and their translations) is not wiring.
 *
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-never-writes-the-portals-instance-wiring
 */
final class ExampleSitePortalWiring {
	/**
	 * Top-level fields that are wiring as a whole.
	 */
	private const FIELDS = ['organisation', 'bindsDefaultOrganisation', 'domains', 'clientLink'];

	/**
	 * The field whose parts are wiring, except the parts named in PRESENTATION.
	 */
	private const AUTHENTICATION = 'authentication';

	/**
	 * The parts of `authentication` a reload does write.
	 */
	private const PRESENTATION = ['signInPage', 'modeLabels', 'translations'];

	/**
	 * A portal object without its wiring; an `authentication` left empty is dropped.
	 *
	 * @param array<string, mixed> $portal The portal object.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-never-writes-the-portals-instance-wiring
	 */
	public function without(array $portal): array {
		$portal = array_diff_key($portal, array_flip(self::FIELDS));
		if (array_key_exists(self::AUTHENTICATION, $portal) === false || is_array($portal[self::AUTHENTICATION]) === false) {
			return $portal;
		}

		$shown = array_intersect_key($portal[self::AUTHENTICATION], array_flip(self::PRESENTATION));
		unset($portal[self::AUTHENTICATION]);
		if ($shown !== []) {
			$portal[self::AUTHENTICATION] = $shown;
		}

		return $portal;
	}//end without()

	/**
	 * A row about to be written, with the wiring put back as it is stored:
	 * a wiring field the stored row has keeps its value, one it lacks stays absent.
	 *
	 * @param array<string, mixed> $row    The row to write.
	 * @param array<string, mixed> $stored The stored row.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-never-writes-the-portals-instance-wiring
	 */
	public function restored(array $row, array $stored): array {
		$row = array_merge(array_diff_key($row, array_flip(self::FIELDS)), array_intersect_key($stored, array_flip(self::FIELDS)));
		$storedAuth = ($stored[self::AUTHENTICATION] ?? null);
		$rowAuth    = ($row[self::AUTHENTICATION] ?? null);
		if (is_array($rowAuth) === false) {
			return $row;
		}

		if (is_array($storedAuth) === false) {
			$storedAuth = [];
		}

		$row[self::AUTHENTICATION] = array_merge(
			array_intersect_key($rowAuth, array_flip(self::PRESENTATION)),
			array_diff_key($storedAuth, array_flip(self::PRESENTATION))
		);

		return $row;
	}//end restored()
}//end class
