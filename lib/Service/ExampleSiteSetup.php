<?php

/**
 * Offers and installs the example sites the setup wizard lists.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/first-time-setup/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\ExampleSiteCatalogueInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteInstallerInterface;

/**
 * Joins the catalogue of example sites to the installer that writes one, so
 * the setup wizard talks to a single collaborator.
 *
 * @spec openspec/specs/first-time-setup/spec.md
 */
class ExampleSiteSetup {

	/**
	 * Outcome: the site is not in the catalogue.
	 */
	public const UNKNOWN = 'unknown';

	/**
	 * Outcome: OpenRegister is not available, so nothing was written.
	 */
	public const UNAVAILABLE = 'unavailable';

	/**
	 * Outcome: the installer ran.
	 */
	public const INSTALLED = 'installed';

	/**
	 * Constructor.
	 *
	 * @param ExampleSiteCatalogueInterface $catalogue The example sites this app ships.
	 * @param ExampleSiteInstallerInterface $installer Installs an example site.
	 */
	public function __construct(
		private readonly ExampleSiteCatalogueInterface $catalogue,
		private readonly ExampleSiteInstallerInterface $installer,
	) {
	}//end __construct()

	/**
	 * The wizard choices for every example site.
	 *
	 * @param string $idPrefix Put before each site id, so a site and a set may share a name.
	 *
	 * @return array<int, array<string, mixed>> The choices.
	 *
	 * @spec openspec/specs/first-time-setup/spec.md
	 */
	public function choices(string $idPrefix): array {
		$choices = [];
		foreach ($this->catalogue->ids() as $id) {
			$site = $this->catalogue->byId(id: $id);
			if ($site === null) {
				continue;
			}

			$choices[] = [
				'id'          => $idPrefix . $id,
				'label'       => (string)($site['name'] ?? $id),
				'description' => (string)($site['description'] ?? ''),
				'objectCount' => 0,
				'icon'        => 'Web',
			];
		}

		return $choices;
	}//end choices()

	/**
	 * Install one example site.
	 *
	 * @param string $id The site id.
	 *
	 * @return array{status: string, ok: bool} The outcome and whether everything arrived.
	 *
	 * @spec openspec/specs/first-time-setup/spec.md
	 */
	public function install(string $id): array {
		$site = $this->catalogue->byId(id: $id);
		if ($site === null) {
			return ['status' => self::UNKNOWN, 'ok' => false];
		}

		$report = $this->installer->install(site: $site);
		if (($report['available'] ?? false) === false) {
			return ['status' => self::UNAVAILABLE, 'ok' => false];
		}

		return ['status' => self::INSTALLED, 'ok' => (($report['ok'] ?? false) === true)];
	}//end install()
}//end class
