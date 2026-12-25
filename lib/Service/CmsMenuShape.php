<?php

/**
 * Portaliq Cms Menu Shape
 *
 * A stored menu row in the API shape: its items ordered, each with one
 * level of children.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Shapes a stored menu for the API. Built by CmsReader.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
 */
final class CmsMenuShape {
	/**
	 * Shape a stored menu row for the API.
	 *
	 * @param array $row The stored menu.
	 *
	 * @return array The API shape.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
	 */
	public function shape(array $row): array {
		$items = [];
		foreach ((array)($row['items'] ?? []) as $item) {
			if (is_array($item) === true) {
				$items[] = $this->item(item: $item);
			}
		}

		usort($items, static fn ($a, $b) => $a['order'] <=> $b['order']);

		return [
			'title'    => (string)($row['title'] ?? ''),
			'position' => (int)($row['position'] ?? 0),
			'items'    => $items,
		];
	}//end shape()

	/**
	 * Shape one top-level menu item, with its children ordered.
	 *
	 * @param array $item The stored item.
	 *
	 * @return array The API shape.
	 */
	private function item(array $item): array {
		$children = [];
		foreach ((array)($item['items'] ?? []) as $child) {
			if (is_array($child) === true) {
				$children[] = $this->child(child: $child);
			}
		}

		usort($children, static fn ($a, $b) => $a['order'] <=> $b['order']);

		return [
			'order'       => (int)($item['order'] ?? 0),
			'name'        => (string)($item['name'] ?? ''),
			'link'        => (string)($item['link'] ?? ''),
			'description' => (string)($item['description'] ?? ''),
			'icon'        => (string)($item['icon'] ?? ''),
			'items'       => $children,
		];
	}//end item()

	/**
	 * Shape one child of a menu item.
	 *
	 * Only ONE level of children is emitted. A third level in stored data is
	 * dropped here rather than passed on, so a consumer never has to guess
	 * how deep the tree can go.
	 *
	 * @param array $child The stored child.
	 *
	 * @return array The API shape.
	 */
	private function child(array $child): array {
		return [
			'order' => (int)($child['order'] ?? 0),
			'name'  => (string)($child['name'] ?? ''),
			'link'  => (string)($child['link'] ?? ''),
			'icon'  => (string)($child['icon'] ?? ''),
		];
	}//end child()
}//end class
