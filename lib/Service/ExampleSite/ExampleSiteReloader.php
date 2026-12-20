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
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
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
	 * @return ExampleSiteInstallRun The run.
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function begin(ExampleSiteInstallRun $run, ?ExampleSiteReloadMode $mode): ExampleSiteInstallRun {
		$run->reload            = ($mode !== null);
		$run->replaceUnrecorded = ($mode?->replacesUnrecorded === true);
		$run->apply             = array_values(array_unique($mode?->apply ?? []));

		return $run;
	}//end begin()

	/**
	 * On a reload, write the new declaration over a stored object that still
	 * holds what the install last wrote; name it when it does not.
	 *
	 * @param array<string, mixed>  $entry `schema`, `key`, `data` (as written) and `stored` (the stored row).
	 * @param ExampleSiteInstallRun $run   The run.
	 *
	 * @return bool Whether the object was replaced; always false outside a reload.
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function replaced(array $entry, ExampleSiteInstallRun $run): bool {
		if ($run->reload === false || $this->replaceable(entry: $entry, run: $run) === false) {
			return false;
		}

		$id = $this->store->idOf(row: $entry['stored']);
		if ($id === '' || $this->store->update(schema: $entry['schema'], id: $id, row: array_merge($entry['stored'], $entry['data'])) === false) {
			return false;
		}

		$run->replaced[$entry['schema']][] = $entry['key'];
		$this->fingerprinted(entry: $entry, run: $run);

		return true;
	}//end replaced()

	/**
	 * Keep a created object in the run: its id, its key and its fingerprint.
	 *
	 * @param array<string, mixed>  $entry `schema`, `key`, `data` (as written) and `id` (null when the write failed).
	 * @param ExampleSiteInstallRun $run   The run.
	 *
	 * @return bool Whether the object was created.
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function created(array $entry, ExampleSiteInstallRun $run): bool {
		if ($entry['id'] === null) {
			return false;
		}

		$run->record[$entry['schema']][]  = $entry['id'];
		$run->created[$entry['schema']][] = $entry['key'];
		$this->fingerprinted(entry: $entry, run: $run);

		return true;
	}//end created()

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

		return $report + [
			'replaced'       => $run->replaced,
			'edited'         => $run->edited,
			'unrecorded'     => $run->unrecorded,
			'portalSettings' => $run->portalSettings,
		];
	}//end reported()

	/**
	 * Whether a stored object may take its new declaration: it still matches
	 * its fingerprint, or it has none and the reload replaces those too.
	 *
	 * @param array<string, mixed>  $entry The entry.
	 * @param ExampleSiteInstallRun $run   The run; an object kept is named on it.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	private function replaceable(array $entry, ExampleSiteInstallRun $run): bool {
		$recorded = ($run->record['installed'][$entry['schema']][$entry['key']] ?? null);
		if (is_array($recorded) === false) {
			return $this->unrecordedReplaceable(entry: $entry, run: $run);
		}

		if ($this->fingerprint->matches(stored: $entry['stored'], fingerprint: $recorded) === true) {
			return true;
		}

		$run->edited[$entry['schema']][] = $entry['key'];

		return false;
	}//end replaceable()

	/**
	 * Whether an object with no fingerprint may be replaced; named when not.
	 *
	 * @param array<string, mixed>  $entry The entry.
	 * @param ExampleSiteInstallRun $run   The run.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	private function unrecordedReplaceable(array $entry, ExampleSiteInstallRun $run): bool {
		if ($run->replaceUnrecorded === true) {
			return true;
		}

		$run->unrecorded[$entry['schema']][] = $entry['key'];

		return false;
	}//end unrecordedReplaceable()

	/**
	 * Keep the fingerprint of what was just written for an object.
	 *
	 * @param array<string, mixed>  $entry `schema`, `key` and `data`.
	 * @param ExampleSiteInstallRun $run   The run; its record takes the fingerprint.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	private function fingerprinted(array $entry, ExampleSiteInstallRun $run): void {
		$run->record['installed'][$entry['schema']][$entry['key']] = $this->fingerprint->fingerprintOf(written: $entry['data']);
	}//end fingerprinted()
}//end class
