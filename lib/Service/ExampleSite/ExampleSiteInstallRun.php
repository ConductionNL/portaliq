<?php

/**
 * What one install of an example site carries from step to step
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\ExampleSite
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

/**
 * The declaration, the install record and the keys created so far in one run.
 *
 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-an-administrator-must-be-able-to-install-an-example-site-with-one-command
 */
final class ExampleSiteInstallRun {
	/**
	 * The portal's slug.
	 *
	 * @var string
	 */
	public readonly string $slug;

	/**
	 * The keys this run created, per schema.
	 *
	 * @var array<string, array<int, string>>
	 */
	public array $created = [
		'portal'       => [],
		'form'         => [],
		'sharedBlock'  => [],
		'menu'         => [],
		'page'         => [],
		'media'        => [],
		'newsItem'     => [],
		'glossaryTerm' => [],
	];

	/**
	 * Whether the run reloads the declaration over objects it installed earlier.
	 *
	 * @var boolean
	 */
	public bool $reload = false;

	/**
	 * Whether a reload also replaces objects with no record of what was installed.
	 *
	 * @var boolean
	 */
	public bool $replaceUnrecorded = false;

	/**
	 * The keys a reload replaced, per schema.
	 *
	 * @var array<string, array<int, string>>
	 */
	public array $replaced = [];

	/**
	 * The keys a reload kept because they differ from what was installed, per schema.
	 *
	 * @var array<string, array<int, string>>
	 */
	public array $edited = [];

	/**
	 * The keys a reload kept because no fingerprint of their install was recorded, per schema.
	 *
	 * @var array<string, array<int, string>>
	 */
	public array $unrecorded = [];

	/**
	 * The portal settings, as dotted paths, a reload takes from the shipped
	 * declaration although the stored portal was edited or is unrecorded.
	 *
	 * @var array<int, string>
	 */
	public array $apply = [];

	/**
	 * What a reload did with the portal's settings: the declared settings
	 * whose stored value `differs` from the shipped one before the reload,
	 * those it `applied`, those still different because the stored value was
	 * `kept`, and the `apply` paths it `skipped` (not declared, instance
	 * wiring, or the write failed). `error` is there only when the store did
	 * not take the portal write.
	 *
	 * @var array{differs: array<int, string>, applied: array<int, string>, kept: array<int, string>, skipped: array<int, string>, error?: string}
	 */
	public array $portalSettings = ['differs' => [], 'applied' => [], 'kept' => [], 'skipped' => []];

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $site   The declaration; its pages change once the forms are installed.
	 * @param array<string, mixed> $record The install record; grows with what is created.
	 *
	 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-an-administrator-must-be-able-to-install-an-example-site-with-one-command
	 */
	public function __construct(
		public array $site,
		public array $record,
	) {
		$this->slug = (string)$site['portal']['slug'];
	}//end __construct()
}//end class
