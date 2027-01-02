<?php

/**
 * Portaliq Media Reference Check
 *
 * Whether a stored value refers to an item of the portal's media library:
 * a string with the media reference prefix.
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
 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Tells a media library reference from any other stored value.
 *
 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
 */
final class MediaReferenceCheck {
	/**
	 * Whether a stored value refers to a library item.
	 *
	 * @param mixed $value The stored value.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
	 */
	public function isReference(mixed $value): bool {
		return is_string($value) === true && str_starts_with($value, MediaReferencePrefix::VALUE) === true;
	}//end isReference()
}//end class
