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
 * value only for the settings the administrator named in `apply`.
 *
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
 */
class ExampleSitePortalReloader {
	/**
	 * The schema the portal is stored under.
	 */
	private const SCHEMA = 'portal';

	/**
	 * Constructor.
	 *
	 * @param ExampleSiteStore        $store       Writes rows.
	 * @param ExampleSiteFingerprint  $fingerprint Tells an unchanged object from an edited one.
	 * @param ExampleSiteSettingPaths $paths       Compares settings by path.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function __construct(
		private readonly ExampleSiteStore $store,
		private readonly ExampleSiteFingerprint $fingerprint,
		private readonly ExampleSiteSettingPaths $paths,
	) {
	}//end __construct()

	/**
	 * Keep the fingerprint of a portal the install just created.
	 *
	 * @param ExampleSiteInstallRun $run The run; its record takes the fingerprint.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function created(ExampleSiteInstallRun $run): void {
		$run->record['installed'][self::SCHEMA][$run->slug] = $this->fingerprint->fingerprintOf(written: $run->site['portal']);
	}//end created()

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

		$id = $this->store->idOf(row: $stored);
		if ($id === '') {
			return true;
		}

		$recorded = ($run->record['installed'][self::SCHEMA][$run->slug] ?? null);
		if ($this->replaceable(run: $run, stored: $stored, recorded: $recorded) === true) {
			$this->replace(run: $run, stored: $stored, id: $id);
			return true;
		}

		$this->named(run: $run, recorded: is_array($recorded));
		$this->keep(run: $run, stored: $stored, id: $id);

		return true;
	}//end reloaded()

	/**
	 * Whether the portal may take the shipped settings whole: it still matches
	 * its fingerprint, or it has none and the administrator confirmed that
	 * unrecorded objects are replaced (`unrecorded=replace`).
	 *
	 * @param ExampleSiteInstallRun $run      The run.
	 * @param array<string, mixed>  $stored   The stored portal.
	 * @param mixed                 $recorded Its fingerprint, if any.
	 *
	 * @return bool
	 */
	private function replaceable(ExampleSiteInstallRun $run, array $stored, mixed $recorded): bool {
		if (is_array($recorded) === false) {
			return $run->replaceUnrecorded;
		}

		return $this->fingerprint->matches(stored: $stored, fingerprint: $recorded);
	}//end replaceable()

	/**
	 * Name a kept portal: edited when it has a fingerprint, unrecorded when not.
	 *
	 * @param ExampleSiteInstallRun $run      The run.
	 * @param bool                  $recorded Whether it has a fingerprint.
	 *
	 * @return void
	 */
	private function named(ExampleSiteInstallRun $run, bool $recorded): void {
		if ($recorded === true) {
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
	 * @param string                $id     Its id.
	 *
	 * @return void
	 */
	private function replace(ExampleSiteInstallRun $run, array $stored, string $id): void {
		if ($this->store->update(schema: self::SCHEMA, id: $id, row: array_merge($stored, $run->site['portal'])) === false) {
			return;
		}

		$run->replaced[self::SCHEMA][] = $run->slug;
		$this->created(run: $run);
	}//end replace()

	/**
	 * Keep an edited or unrecorded portal; name what differs and take the named settings.
	 *
	 * @param ExampleSiteInstallRun $run    The run; its `portalSettings` takes differs, applied and skipped.
	 * @param array<string, mixed>  $stored The stored portal.
	 * @param string                $id     Its id.
	 *
	 * @return void
	 */
	private function keep(ExampleSiteInstallRun $run, array $stored, string $id): void {
		$shipped = $run->site['portal'];
		$row     = $stored;
		$applied = [];
		$skipped = [];
		foreach ($run->apply as $path) {
			if ($this->paths->declares(shipped: $shipped, path: $path) === false) {
				$skipped[] = $path;
				continue;
			}

			$row       = $this->paths->taken(stored: $row, shipped: $shipped, path: $path);
			$applied[] = $path;
		}

		if ($applied !== [] && $this->store->update(schema: self::SCHEMA, id: $id, row: $row) === false) {
			$skipped = array_merge($skipped, $applied);
			$applied = [];
			$row     = $stored;
		}

		$run->portalSettings = [
			'differs' => $this->paths->differing(shipped: $shipped, stored: $row),
			'applied' => $applied,
			'skipped' => $skipped,
		];
	}//end keep()
}//end class
