<?php

/**
 * Portaliq Shipped Example Site Lookup
 *
 * The lookup the example-site commands share: read the site argument and
 * name the sites that exist when it is unknown.
 *
 * @category Command
 * @package  OCA\Portaliq\Command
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
 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-an-administrator-must-be-able-to-install-an-example-site-with-one-command
 */

declare(strict_types=1);

namespace OCA\Portaliq\Command;

use OCA\Portaliq\Kernel\Contracts\ExampleSiteCatalogueInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Finds the shipped site a command was asked for, or says which exist.
 */
trait FindsShippedExampleSite {

	/**
	 * The site the command was asked for, or null after the error is written.
	 *
	 * @param ExampleSiteCatalogueInterface $catalogue The shipped sites.
	 * @param string                        $id        The id given on the command line.
	 * @param OutputInterface               $output    The command output.
	 * @param string                        $listing   The words that introduce the list of known ids.
	 *
	 * @return array<string, mixed>|null The site, or null when the id is unknown.
	 */
	private function shippedSite(ExampleSiteCatalogueInterface $catalogue, string $id, OutputInterface $output, string $listing): ?array {
		$site = $catalogue->byId(id: $id);
		if ($site === null) {
			$output->writeln('<error>No example site "' . $id . '". ' . $listing . ': ' . implode(', ', $catalogue->ids()) . '</error>');
		}

		return $site;
	}//end shippedSite()
}//end trait
