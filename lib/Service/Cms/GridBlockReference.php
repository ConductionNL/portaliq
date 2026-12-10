<?php

/**
 * Portaliq Grid Block Reference
 *
 * How a Mijn grid widget names the contribution block it shows.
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
 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * A widget's `block` reference: written as the editor writes it (mijnGrid.js
 * `blockReference`) and matched against a page's blocks the way the site does
 * (pageGrid.js `namesBlock`), so two blocks on one collection are told apart.
 *
 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-2
 */
class GridBlockReference {

	/**
	 * Whether a widget's block reference names this block of this app's page.
	 *
	 * @param array<string, mixed> $ref    The widget's `block`.
	 * @param array<string, mixed> $block  A block of the page.
	 * @param string               $app    The contributing app.
	 * @param string               $pageId The page id.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-2
	 */
	public function matches(array $ref, array $block, string $app, string $pageId): bool {
		if (($ref['app'] ?? null) !== $app || ($ref['page'] ?? null) !== $pageId) {
			return false;
		}

		if (($ref['type'] ?? null) !== ($block['type'] ?? null) || (string)($ref['collection'] ?? '') !== (string)($block['collection'] ?? '')) {
			return false;
		}

		if (isset($ref['blockDisplay']) === true && $ref['blockDisplay'] !== (string)($block['display'] ?? '')) {
			return false;
		}

		return isset($ref['blockTogether']) === false || (bool)$ref['blockTogether'] === (($block['together'] ?? false) === true);
	}//end matches()

	/**
	 * The reference a widget keeps to a block, as the editor writes it (mijnGrid.js `blockReference`).
	 *
	 * @param array<string, mixed> $block  The block.
	 * @param string               $app    The contributing app.
	 * @param string               $pageId The page id.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-2
	 */
	public function reference(array $block, string $app, string $pageId): array {
		$ref = [
			'app'        => $app,
			'page'       => $pageId,
			'type'       => (string)($block['type'] ?? ''),
			'collection' => (string)($block['collection'] ?? ''),
		];
		if (is_string($block['display'] ?? null) === true && $block['display'] !== '') {
			$ref['blockDisplay'] = $block['display'];
		}

		if (($block['together'] ?? false) === true) {
			$ref['blockTogether'] = true;
		}

		return $ref;
	}//end reference()
}//end class
