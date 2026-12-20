<?php

/**
 * Portaliq Example Site Reload Mode
 *
 * How a reload treats objects installed before fingerprints were kept.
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
 * A reload of a shipped site. An object with no fingerprint of its install
 * (a site installed before fingerprints were kept) is kept and listed, unless
 * the administrator confirmed that such objects may be replaced.
 *
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */
final class ExampleSiteReloadMode {
	/**
	 * Constructor.
	 *
	 * @param bool               $replacesUnrecorded Whether objects with no fingerprint are replaced too.
	 * @param array<int, string> $apply              Portal settings (dotted paths) to take from the shipped
	 *                                               declaration even when the stored portal is kept.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function __construct(
		public readonly bool $replacesUnrecorded,
		public readonly array $apply=[],
	) {
	}//end __construct()

	/**
	 * A reload that keeps and lists objects with no fingerprint.
	 *
	 * @return self
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public static function keepingUnrecorded(): self {
		return new self(replacesUnrecorded: false);
	}//end keepingUnrecorded()

	/**
	 * A reload the administrator confirmed after seeing the unrecorded objects.
	 *
	 * @return self
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public static function replacingUnrecorded(): self {
		return new self(replacesUnrecorded: true);
	}//end replacingUnrecorded()
}//end class
