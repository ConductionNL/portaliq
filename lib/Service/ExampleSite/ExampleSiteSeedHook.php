<?php

/**
 * Portaliq Example Site Seed Hook
 *
 * OpenRegister's example-set install calls this hook for the `seed` part of
 * portaliq's fragment, so the config line (or the setup wizard) installs the
 * shipped example site itself instead of relying on a separate
 * `occ portaliq:example-site:install` run.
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
 * @spec openspec/changes/archive/2026-12-26-example-site-seed-hook/specs/example-site/spec.md#requirement-the-example-set-installs-the-example-site
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

use OCA\Portaliq\Kernel\Contracts\ExampleSiteCatalogueInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteInstallerInterface;
use OCA\Portaliq\Kernel\Contracts\ExampleSiteRemoverInterface;
use RuntimeException;

/**
 * Installs (apply) and removes (revert) a shipped example site for an example set.
 *
 * @spec openspec/changes/archive/2026-12-26-example-site-seed-hook/specs/example-site/spec.md#requirement-the-example-set-installs-the-example-site
 */
class ExampleSiteSeedHook {
	/**
	 * Constructor.
	 *
	 * @param ExampleSiteCatalogueInterface $catalogue The shipped sites.
	 * @param ExampleSiteInstallerInterface $installer Installs a site; existing content is never changed.
	 * @param ExampleSiteRemoverInterface   $remover   Removes what an install recorded.
	 */
	public function __construct(
		private readonly ExampleSiteCatalogueInterface $catalogue,
		private readonly ExampleSiteInstallerInterface $installer,
		private readonly ExampleSiteRemoverInterface $remover,
	) {
	}//end __construct()

	/**
	 * Install the example site named by the seed id.
	 *
	 * @param string               $seed    The example site id, for example zuiddrecht.
	 * @param array<string, mixed> $options The run's options (accounts, password); not used.
	 *
	 * @return array<string, string> The site and portal slug when this run created anything, else [].
	 *
	 * @throws RuntimeException When the site is unknown or the install did not complete.
	 *
	 * @SuppressWarnings(PHPMD.UnusedFormalParameter) The hook contract passes options to every hook.
	 *
	 * @spec openspec/changes/archive/2026-12-26-example-site-seed-hook/specs/example-site/spec.md#requirement-the-example-set-installs-the-example-site
	 */
	public function apply(string $seed, array $options=[]): array {
		$site = $this->catalogue->byId(id: $seed);
		if ($site === null) {
			throw new RuntimeException('No example site "'.$seed.'".');
		}

		$report = $this->installer->install(site: $site);
		if ($report['ok'] === false) {
			throw new RuntimeException('The example site "'.$seed.'" is not complete: '.(string) ($report['refusal'] ?? ''));
		}

		$created = array_sum(array_column((array) $report['types'], 'created'));
		if ($created === 0) {
			return [];
		}

		return ['site' => $seed, 'portal' => (string) $report['portal']];
	}//end apply()

	/**
	 * Remove the example site an earlier apply installed.
	 *
	 * @param string               $seed The example site id.
	 * @param array<string, mixed> $made What apply returned.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-26-example-site-seed-hook/specs/example-site/spec.md#requirement-the-example-set-installs-the-example-site
	 */
	public function revert(string $seed, array $made): void {
		$this->remover->remove(site: (string) ($made['site'] ?? $seed), slug: (string) ($made['portal'] ?? $seed));
	}//end revert()
}//end class
