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
use OCA\Portaliq\Service\ExampleSite\ExampleSiteReloadMode;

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
	 * Outcome: the site was loaded again over the installed portal.
	 */
	public const RELOADED = 'reloaded';

	/**
	 * Constructor.
	 *
	 * @param ExampleSiteCatalogueInterface $catalogue The example sites this app ships.
	 * @param ExampleSiteInstallerInterface $installer Installs an example site.
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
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

	/**
	 * Load the shipped declaration of a portal again, through the same
	 * installer as an install: unchanged objects take the new declaration,
	 * edited ones are kept and named.
	 *
	 * @param string                $portal The portal's slug.
	 * @param ExampleSiteReloadMode $mode   Whether objects with no install fingerprint are replaced.
	 *
	 * @return array<string, mixed> `status`, `ok`, and per schema the keys `replaced`, `edited` and `unrecorded`.
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function reload(string $portal, ExampleSiteReloadMode $mode): array {
		$site = $this->siteOf(portal: $portal);
		if ($site === null) {
			return ['status' => self::UNKNOWN, 'ok' => false];
		}

		$report = $this->installer->install(site: $site, mode: $mode);
		if (($report['available'] ?? false) === false) {
			return ['status' => self::UNAVAILABLE, 'ok' => false];
		}

		return $this->reloaded(report: $report, site: $site);
	}//end reload()

	/**
	 * What a reload answers: its outcome and what it replaced and kept.
	 *
	 * @param array<string, mixed> $report The installer's report.
	 * @param array<string, mixed> $site   The declaration.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	private function reloaded(array $report, array $site): array {
		return [
			'status'     => self::RELOADED,
			'ok'         => (($report['ok'] ?? false) === true && (($report['portalSettings']['error'] ?? '') === '')),
			'site'       => (string) ($site['id'] ?? ''),
			'replaced'   => ($report['replaced'] ?? []),
			'edited'     => ($report['edited'] ?? []),
			'unrecorded' => ($report['unrecorded'] ?? []),
			'portal'     => ($report['portalSettings'] ?? ['differs' => [], 'applied' => [], 'kept' => [], 'skipped' => []]),
		];
	}//end reloaded()

	/**
	 * The shipped declaration whose portal has this slug.
	 *
	 * @param string $portal The portal's slug.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	private function siteOf(string $portal): ?array {
		foreach ($this->catalogue->ids() as $id) {
			$site = $this->catalogue->byId(id: $id);
			if ($site !== null && (string) ($site['portal']['slug'] ?? '') === $portal) {
				return $site;
			}
		}

		return null;
	}//end siteOf()
}//end class
