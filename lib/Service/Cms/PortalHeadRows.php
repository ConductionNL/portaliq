<?php

/**
 * The own rows a portal's page head is filled from.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * A page head's `rows`: the collections of the visitor's own data whose first
 * row fills the head's `filledTitle` and `filledLede`.
 *
 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
 */
class PortalHeadRows {

	/**
	 * The collections whose first own row fills the head's `filledTitle` and
	 * `filledLede` (board commonground/PtInvoices: "€ 1.340 per maand" from
	 * the client's contract, the billing e-mail in the lede from the client's
	 * organisation): each an `app` and a `collection` id, at most three;
	 * anything else is left out.
	 *
	 * @param mixed $rows The head's `rows`.
	 *
	 * @return array<int, array{app: string, collection: string}> The collections.
	 *
	 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
	 */
	public function project(mixed $rows): array {
		if (is_array($rows) === false) {
			return [];
		}

		$out = [];
		foreach ($rows as $one) {
			if (is_array($one) === false) {
				continue;
			}

			$app        = $this->trimmed(value: ($one['app'] ?? ''));
			$collection = $this->trimmed(value: ($one['collection'] ?? ''));
			if (preg_match('/^[a-z][a-z0-9_-]{0,63}$/', $app) === 1
				&& preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $collection) === 1
			) {
				$out[] = ['app' => $app, 'collection' => $collection];
			}

			if (count($out) === 3) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * A value as trimmed text, or empty when it is no string.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function trimmed(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end trimmed()
}//end class
