<?php

/**
 * Portaliq Example Site Reloader
 *
 * Writes a reloaded declaration over the objects nobody changed since the install.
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
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

/**
 * The reload half of an install run: an object that still holds what the
 * install last wrote takes its new declaration, an edited one is kept and
 * named, and every write leaves a fingerprint for the next reload.
 *
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */
class ExampleSiteReloader {
	/**
	 * Constructor.
	 *
	 * @param ExampleSiteStore       $store       Writes rows.
	 * @param ExampleSiteFingerprint $fingerprint Tells an unchanged object from an edited one.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly ExampleSiteStore $store,
		private readonly ExampleSiteFingerprint $fingerprint,
	) {
	}//end __construct()

	/**
	 * Set a run up for a reload; a run without a mode is a plain install.
	 *
	 * @param ExampleSiteInstallRun      $run  The run.
	 * @param ExampleSiteReloadMode|null $mode The reload mode.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function begin(ExampleSiteInstallRun $run, ?ExampleSiteReloadMode $mode): void {
		if ($mode === null) {
			return;
		}

		$run->reload            = true;
		$run->replaceUnrecorded = $mode->replacesUnrecorded;
	}//end begin()

	/**
	 * On a reload, write the new declaration over a stored object that still
	 * holds what the install last wrote; name it when it does not.
	 *
	 * @param string                $schema The schema.
	 * @param string                $key    The object's key.
	 * @param array<string, mixed>  $stored The stored row.
	 * @param array<string, mixed>  $data   The declared object as it is written.
	 * @param ExampleSiteInstallRun $run    The run.
	 *
	 * @return bool Whether the object was replaced; always false outside a reload.
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function replaced(string $schema, string $key, array $stored, array $data, ExampleSiteInstallRun $run): bool {
		if ($run->reload === false) {
			return false;
		}

		$recorded = ($run->record['installed'][$schema][$key] ?? null);
		if (is_array($recorded) === false && $run->replaceUnrecorded === false) {
			$run->unrecorded[$schema][] = $key;
			return false;
		}

		if (is_array($recorded) === true && $this->fingerprint->matches(stored: $stored, fingerprint: $recorded) === false) {
			$run->edited[$schema][] = $key;
			return false;
		}

		$id = $this->store->idOf(row: $stored);
		if ($id === '' || $this->store->update(schema: $schema, id: $id, row: array_merge($stored, $data)) === false) {
			return false;
		}

		$run->replaced[$schema][] = $key;
		$this->written(schema: $schema, key: $key, data: $data, run: $run);

		return true;
	}//end replaced()

	/**
	 * Keep the fingerprint of what was just written for an object.
	 *
	 * @param string                $schema The schema.
	 * @param string                $key    The object's key.
	 * @param array<string, mixed>  $data   What was written.
	 * @param ExampleSiteInstallRun $run    The run; its record takes the fingerprint.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function written(string $schema, string $key, array $data, ExampleSiteInstallRun $run): void {
		$run->record['installed'][$schema][$key] = $this->fingerprint->fingerprintOf(written: $data);
	}//end written()

	/**
	 * The report with what a reload replaced, kept as edited and kept as unrecorded.
	 *
	 * @param array<string, mixed>  $report The install report.
	 * @param ExampleSiteInstallRun $run    The run.
	 *
	 * @return array<string, mixed> The report; unchanged outside a reload.
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function reported(array $report, ExampleSiteInstallRun $run): array {
		if ($run->reload === false) {
			return $report;
		}

		$report['replaced']   = $run->replaced;
		$report['edited']     = $run->edited;
		$report['unrecorded'] = $run->unrecorded;

		return $report;
	}//end reported()
}//end class
