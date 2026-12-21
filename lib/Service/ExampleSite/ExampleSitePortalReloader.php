<?php

/**
 * Portaliq Example Site Portal Reloader
 *
 * What a reload does with the portal object itself: its own settings.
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
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

/**
 * The portal half of a reload. A portal that still holds what the install
 * last wrote takes the shipped settings. A portal staff edited, or one with
 * no fingerprint, is kept whole; the answer names, per declared setting,
 * where the stored value differs from the shipped one, and takes the shipped
 * value only for the settings the administrator named in `apply`. The
 * portal's instance wiring (ExampleSitePortalWiring) is never written, and
 * the fingerprint leaves it out, so wiring the instance set for itself does
 * not count as an edit.
 *
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
 */
class ExampleSitePortalReloader {
	/**
	 * The schema the portal is stored under.
	 */
	private const SCHEMA = 'portal';

	/**
	 * What `portalSettings.error` says when the store did not take the write
	 * (a locked SQLite database, a refused save): the portal is unchanged and
	 * the reload failed, which `kept` alone would read as a refusal.
	 */
	public const STORAGE_ERROR = 'The portal could not be written; nothing was changed. See the server log.';

	/**
	 * Constructor.
	 *
	 * @param ExampleSiteStore        $store       Writes rows.
	 * @param ExampleSiteFingerprint  $fingerprint Tells an unchanged object from an edited one.
	 * @param ExampleSitePortalWiring $wiring      The fields a reload never writes.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function __construct(
		private readonly ExampleSiteStore $store,
		private readonly ExampleSiteFingerprint $fingerprint,
		private readonly ExampleSitePortalWiring $wiring=new ExampleSitePortalWiring(),
	) {
	}//end __construct()

	/**
	 * Keep a portal the install just created in the run: its id, its slug and its fingerprint.
	 *
	 * @param ExampleSiteInstallRun $run The run; its record takes the id and the fingerprint.
	 * @param string                $id  The created portal's id.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function created(ExampleSiteInstallRun $run, string $id): void {
		$run->record['portal']       = $id;
		$run->created[self::SCHEMA][] = $run->slug;
		$this->fingerprinted(run: $run, written: $run->site['portal']);
	}//end created()

	/**
	 * A portal the instance already has: a reload brings the shipped settings
	 * to it or names what differs; a plain install only adds the declared keys
	 * it lacks.
	 *
	 * @param ExampleSiteInstallRun $run    The run.
	 * @param array<string, mixed>  $stored The stored portal.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function existing(ExampleSiteInstallRun $run, array $stored): void {
		if ($this->reloaded(run: $run, stored: $stored) === false) {
			$this->completePortal(run: $run, stored: $stored);
		}
	}//end existing()

	/**
	 * On a reload, bring the shipped portal settings to the stored portal.
	 *
	 * @param ExampleSiteInstallRun $run    The run.
	 * @param array<string, mixed>  $stored The stored portal.
	 *
	 * @return bool Whether this was a reload (false: a plain install, nothing done).
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function reloaded(ExampleSiteInstallRun $run, array $stored): bool {
		if ($run->reload === false) {
			return false;
		}

		if ($this->store->idOf(row: $stored) === '') {
			return true;
		}

		if ($this->replaceable(run: $run, stored: $stored) === true) {
			$this->replace(run: $run, stored: $stored);
			return true;
		}

		$this->named(run: $run);
		$this->keep(run: $run, stored: $stored);

		return true;
	}//end reloaded()

	/**
	 * Add the declared portal keys the stored portal lacks, when this site installed it.
	 *
	 * @param ExampleSiteInstallRun $run    The run.
	 * @param array<string, mixed>  $stored The stored portal.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reinstall-completes-portal/specs/example-site/spec.md#requirement-a-reinstall-completes-the-portal-the-site-installed
	 */
	private function completePortal(ExampleSiteInstallRun $run, array $stored): void {
		$id      = $this->store->idOf(row: $stored);
		$missing = array_filter(
			$run->site['portal'],
			static fn (string|int $key): bool => ($stored[$key] ?? null) === null,
			ARRAY_FILTER_USE_KEY
		);
		if ($id === '' || $id !== (string) ($run->record['portal'] ?? '') || $missing === []) {
			return;
		}

		$this->store->update(schema: self::SCHEMA, id: $id, row: array_merge($stored, $missing));
	}//end completePortal()

	/**
	 * The fingerprint of what the install last wrote to the portal, if any.
	 *
	 * @param ExampleSiteInstallRun $run The run.
	 *
	 * @return array<string, mixed>|null
	 */
	private function recordedOf(ExampleSiteInstallRun $run): ?array {
		$recorded = ($run->record['installed'][self::SCHEMA][$run->slug] ?? null);
		if (is_array($recorded) === false) {
			return null;
		}

		return $recorded;
	}//end recordedOf()

	/**
	 * Whether the portal may take the shipped settings whole: it still matches
	 * its fingerprint, or it has none and the administrator confirmed that
	 * unrecorded objects are replaced (`unrecorded=replace`). A fingerprint
	 * kept before the wiring was left out of it still matches the whole row.
	 *
	 * @param ExampleSiteInstallRun $run    The run.
	 * @param array<string, mixed>  $stored The stored portal.
	 *
	 * @return bool
	 */
	private function replaceable(ExampleSiteInstallRun $run, array $stored): bool {
		$recorded = $this->recordedOf(run: $run);
		if ($recorded === null) {
			return $run->replaceUnrecorded;
		}

		return $this->fingerprint->matches(stored: $this->wiring->without(portal: $stored), fingerprint: $recorded) === true
			|| $this->fingerprint->matches(stored: $stored, fingerprint: $recorded) === true;
	}//end replaceable()

	/**
	 * Name a kept portal: edited when it has a fingerprint, unrecorded when not.
	 *
	 * @param ExampleSiteInstallRun $run The run.
	 *
	 * @return void
	 */
	private function named(ExampleSiteInstallRun $run): void {
		if ($this->recordedOf(run: $run) !== null) {
			$run->edited[self::SCHEMA][] = $run->slug;
			return;
		}

		$run->unrecorded[self::SCHEMA][] = $run->slug;
	}//end named()

	/**
	 * Write the shipped settings over an untouched portal.
	 *
	 * @param ExampleSiteInstallRun $run    The run.
	 * @param array<string, mixed>  $stored The stored portal.
	 *
	 * @return void
	 */
	private function replace(ExampleSiteInstallRun $run, array $stored): void {
		$settings = $this->settingsOf(run: $run);
		$differs  = $settings->differing(stored: $stored);
		$row      = $this->wiring->restored(row: $settings->applied(stored: $stored, paths: $settings->paths())['row'], stored: $stored);
		$row      = $this->inPlace(row: $row, stored: $stored);
		if ($this->store->update(schema: self::SCHEMA, id: $this->store->idOf(row: $stored), row: $row) === false) {
			$run->portalSettings = ['differs' => $differs, 'applied' => [], 'kept' => $differs, 'skipped' => [], 'error' => self::STORAGE_ERROR];
			return;
		}

		$run->replaced[self::SCHEMA][] = $run->slug;
		$run->portalSettings           = ['differs' => $differs, 'applied' => $differs, 'kept' => [], 'skipped' => []];
		$this->fingerprinted(run: $run, written: $row);
	}//end replace()

	/**
	 * Keep an edited or unrecorded portal; name what differs and take the named settings.
	 *
	 * @param ExampleSiteInstallRun $run    The run; its `portalSettings` takes differs, applied, kept and skipped.
	 * @param array<string, mixed>  $stored The stored portal.
	 *
	 * @return void
	 */
	private function keep(ExampleSiteInstallRun $run, array $stored): void {
		$settings = $this->settingsOf(run: $run);
		$differs  = $settings->differing(stored: $stored);
		$outcome  = $settings->applied(stored: $stored, paths: $run->apply);
		$outcome['row'] = $this->inPlace(row: $this->wiring->restored(row: $outcome['row'], stored: $stored), stored: $stored);
		$failed         = ($outcome['applied'] !== []
			&& $this->store->update(schema: self::SCHEMA, id: $this->store->idOf(row: $stored), row: $outcome['row']) === false);
		if ($failed === true) {
			$outcome = ['row' => $stored, 'applied' => [], 'skipped' => array_merge($outcome['skipped'], $outcome['applied'])];
		}

		$run->portalSettings = [
			'differs' => $differs,
			'applied' => $outcome['applied'],
			'kept'    => $settings->differing(stored: $outcome['row']),
			'skipped' => $outcome['skipped'],
		];
		if ($failed === true) {
			$run->portalSettings['error'] = self::STORAGE_ERROR;
		}
	}//end keep()

	/**
	 * The row as it is written over the stored portal: in place, never as a
	 * new portal. The stored slug and id stay whatever the declaration says,
	 * so every portal account that points at this portal still resolves
	 * after the reload.
	 *
	 * @param array<string, mixed> $row    The row about to be written.
	 * @param array<string, mixed> $stored The stored portal.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-updates-the-portal-in-place
	 */
	private function inPlace(array $row, array $stored): array {
		foreach (['id', 'uuid', 'slug'] as $identity) {
			if (array_key_exists($identity, $stored) === true) {
				$row[$identity] = $stored[$identity];
			}
		}

		return $row;
	}//end inPlace()

	/**
	 * The shipped portal settings a reload may write: the declaration without its wiring.
	 *
	 * @param ExampleSiteInstallRun $run The run.
	 *
	 * @return ExampleSiteShippedSettings
	 */
	private function settingsOf(ExampleSiteInstallRun $run): ExampleSiteShippedSettings {
		return new ExampleSiteShippedSettings(shipped: $this->wiring->without(portal: $run->site['portal']), fingerprint: $this->fingerprint);
	}//end settingsOf()

	/**
	 * Keep the fingerprint of the declared portal fields as just written, without the wiring.
	 *
	 * @param ExampleSiteInstallRun $run     The run; its record takes the fingerprint.
	 * @param array<string, mixed>  $written The portal as written.
	 *
	 * @return void
	 */
	private function fingerprinted(ExampleSiteInstallRun $run, array $written): void {
		$declared = array_intersect_key($this->wiring->without(portal: $written), $run->site['portal']);
		$run->record['installed'][self::SCHEMA][$run->slug] = $this->fingerprint->fingerprintOf(written: $declared);
	}//end fingerprinted()
}//end class
