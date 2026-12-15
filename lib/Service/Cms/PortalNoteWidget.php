<?php

/**
 * Portaliq Portal Note Widget
 *
 * The live widget a side-column note draws under its title (board
 * commonground/PtTickets "Storingen en onderhoud": the state of the
 * visitor's own environment): a public site widget by its key and its props
 * as plain values. The widget reads through its own subject-scoped read, so
 * the note only names what to mount.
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
 * @spec openspec/changes/aside-note-widget/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a note's widget to a fixed shape.
 *
 * @spec openspec/changes/aside-note-widget/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
 */
class PortalNoteWidget {

	/**
	 * The longest key or string prop, in characters.
	 */
	private const LENGTH = 80;

	/**
	 * The most widgets one note draws.
	 */
	private const MOST = 3;

	/**
	 * The note's widget as it is given: one widget, or a list of at most
	 * three (board commonground/PtTickets "Storingen en onderhoud": the
	 * environment's state, then the next planned maintenance). Ill-formed
	 * entries are dropped; null when none is left.
	 *
	 * @param mixed $widget The note's `widget`.
	 *
	 * @return array<mixed>|null The widget or the list of widgets.
	 *
	 * @spec openspec/changes/aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-several-live-widgets
	 */
	public function projectAll(mixed $widget): ?array {
		if (is_array($widget) === false || array_is_list($widget) === false) {
			return $this->project(widget: $widget);
		}

		$list = [];
		foreach (array_slice($widget, 0, self::MOST) as $one) {
			$projected = $this->project(widget: $one);
			if ($projected !== null) {
				$list[] = $projected;
			}
		}

		if ($list === []) {
			return null;
		}

		return $list;
	}//end projectAll()

	/**
	 * The widget, well formed, or null without a public key (`nl` and a capital).
	 *
	 * @param mixed $widget The note's `widget`.
	 *
	 * @return array{widgetKey: string, props: array<string, string|int|float|bool>}|null The widget.
	 *
	 * @spec openspec/changes/aside-note-widget/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
	 */
	public function project(mixed $widget): ?array {
		if (is_array($widget) === false || array_is_list($widget) === true) {
			return null;
		}

		$key = $widget['widgetKey'] ?? '';
		if (is_string($key) === false || preg_match('/^nl[A-Z][A-Za-z0-9_]*$/', trim($key)) !== 1) {
			return null;
		}

		return [
			'widgetKey' => mb_substr(trim($key), 0, self::LENGTH),
			'props'     => $this->props(given: ($widget['props'] ?? [])),
		];
	}//end project()

	/**
	 * The props that are plain values under a plain name; the rest is dropped.
	 *
	 * @param mixed $given The widget's `props`.
	 *
	 * @return array<string, string|int|float|bool> The props.
	 */
	private function props(mixed $given): array {
		if (is_array($given) === false) {
			return [];
		}

		$props = [];
		foreach ($given as $name => $value) {
			if (is_string($name) === false || preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $name) !== 1) {
				continue;
			}

			if (is_string($value) === true) {
				$props[$name] = mb_substr(trim($value), 0, self::LENGTH);
				continue;
			}

			if (is_scalar($value) === true) {
				$props[$name] = $value;
			}
		}

		return $props;
	}//end props()
}//end class
