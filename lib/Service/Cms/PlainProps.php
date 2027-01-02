<?php

/**
 * Reads of a widget's props for the plain page.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-site-search-works-without-javascript
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Small pure reads of the untyped props a widget placement carries.
*
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-site-search-works-without-javascript
 */
class PlainProps {

	/**
	 * A prop as a trimmed string, else the fallback.
	 *
	 * @param mixed  $value    The prop.
	 * @param string $fallback The default.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-site-search-works-without-javascript
	 */
	public function string(mixed $value, string $fallback): string {
		$text = '';
		if (is_string($value) === true) {
			$text = trim($value);
		}

		if ($text === '') {
			return $fallback;
		}

		return $text;
	}//end string()
}//end class
