<?php

/**
 * Portaliq Portal Image Field
 *
 * A portal image field as the address the site can load.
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
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-head-and-the-hero-use-the-portals-images-req-pia-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * A media:<id> reference becomes the published item's public address of the
 * portal, '' when it does not resolve; any other string is sent as stored.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-head-and-the-hero-use-the-portals-images-req-pia-002
 */
final class PortalImageField {

	/**
	 * Constructor.
	 *
	 * @param MediaReferences|null $media Resolves the portal's media:<id> images, when wired.
	 */
	public function __construct(
		private readonly ?MediaReferences $media = null,
	) {
	}//end __construct()

	/**
	 * The address of a portal image field.
	 *
	 * @param array<string, mixed> $portal The serving portal.
	 * @param string               $field  The image field.
	 *
	 * @return string The address, or ''.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-head-and-the-hero-use-the-portals-images-req-pia-002
	 */
	public function resolve(array $portal, string $field): string {
		$value = $portal[$field] ?? '';
		if (is_string($value) === false) {
			return '';
		}

		if ((new MediaReferenceCheck())->isReference(value: $value) === false) {
			return $value;
		}

		if ($this->media === null) {
			return '';
		}

		return $this->media->image(portal: (string)($portal['slug'] ?? ''), value: $value);
	}//end resolve()
}//end class
