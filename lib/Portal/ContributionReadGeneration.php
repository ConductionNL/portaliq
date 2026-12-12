<?php

/**
 * ContributionReadGeneration
 *
 * @category Portal
 * @package  OCA\Portaliq\Portal
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Portal;

/**
 * A counter every OpenRegister object write moves on, so a read remembered
 * before a write is never answered after it.
 *
 * PortalContributionProvider reads the active portal pages and forms each
 * time the registry asks it for its audiences or a contribution, and one
 * aggregate asks several times. It now keeps its reads for as long as this
 * counter stands still. The counter lives in the PHP process, so a new
 * request starts with no remembered read at all; within one request any
 * create, update or delete (of any object, in any register) moves it on.
 * Every instance shares the one counter, so the listener and the provider
 * agree whether or not the container hands them the same instance.
 *
 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
 */
final class ContributionReadGeneration {

	/**
	 * The current generation.
	 *
	 * @var integer
	 */
	private static int $generation = 0;

	/**
	 * The current generation.
	 *
	 * @return integer
	 *
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
	 */
	public function current(): int {
		return self::$generation;
	}//end current()

	/**
	 * Move on: every read remembered so far is read again on its next use.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-provisioning/spec.md#requirement-an-app-must-be-able-to-provision-a-portal-page-as-data
	 */
	public function advance(): void {
		self::$generation++;
	}//end advance()
}//end class
