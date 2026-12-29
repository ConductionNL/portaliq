<?php

/**
 * Portaliq Portal Site Path
 *
 * A path in the site that a block of the overview opens, held to a safe
 * shape: one leading slash, no whitespace, control character or backslash,
 * at most 200 characters. A scheme, another host and `//host` are dropped.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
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
 * @spec openspec/changes/figure-link/specs/site-mijn-omgeving/spec.md#requirement-a-key-figure-may-open-the-page-it-summarises
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a declared link to a path in the site.
 *
 * @spec openspec/changes/figure-link/specs/site-mijn-omgeving/spec.md#requirement-a-key-figure-may-open-the-page-it-summarises
 */
class PortalSitePath {

	/**
	 * The longest path, in characters.
	 */
	private const PATH_LENGTH = 200;

	/**
	 * A declared link, kept only as a path in the site.
	 *
	 * @param mixed $value The declared `href`.
	 *
	 * @return string The path, or '' when it is not a path in the site.
	 *
	 * @spec openspec/changes/figure-link/specs/site-mijn-omgeving/spec.md#requirement-a-key-figure-may-open-the-page-it-summarises
	 */
	public function project(mixed $value): string {
		if (is_string($value) === false || strlen($value) > self::PATH_LENGTH) {
			return '';
		}

		if (preg_match(pattern: '~^/(?!/)[^\s\\\\\x00-\x1f\x7f]*$~D', subject: $value) !== 1) {
			return '';
		}

		return $value;
	}//end project()

	/**
	 * The `href` entry a figure gets: the path, or nothing.
	 *
	 * @param mixed $value The declared `href`.
	 *
	 * @return array<string, string> `['href' => ...]`, or an empty array.
	 *
	 * @spec openspec/changes/figure-link/specs/site-mijn-omgeving/spec.md#requirement-a-key-figure-may-open-the-page-it-summarises
	 */
	public function field(mixed $value): array {
		$path = $this->project(value: $value);

		if ($path === '') {
			return [];
		}

		return ['href' => $path];
	}//end field()
}//end class
