<?php

/**
 * Portaliq Portal Greeting Actions (greeting-actions-from-the-portal)
 *
 * The buttons a portal places beside the overview's greeting: at most two,
 * each a label and an in-site route, optionally with the label in other
 * languages. The first is the primary action, a second the secondary one.
 * An entry without a label or with a route that is not an in-site path is
 * left out, so nothing a record holds reaches a visitor as it came.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's greeting actions to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
 */
class PortalGreetingActions {

	/**
	 * At most this many buttons stand beside the greeting.
	 */
	public const MAX = 2;

	/**
	 * The longest label, in characters.
	 */
	private const LABEL_LENGTH = 80;

	/**
	 * The actions, well formed: `[{label, route, labels?, primary?, icon?}]`.
	 *
	 * @param mixed $actions The portal's `greetingActions`.
	 *
	 * @return array<int, array<string, mixed>> The actions, at most {@see self::MAX}.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
	 */
	public function project(mixed $actions): array {
		if (is_array($actions) === false || array_is_list($actions) === false) {
			return [];
		}

		$out = [];
		foreach ($actions as $action) {
			$one = $this->action(action: $action);
			if ($one !== null) {
				$out[] = $one;
			}

			if (count($out) === self::MAX) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * One action, or null when it has no label or no in-site route.
	 *
	 * @param mixed $action One entry.
	 *
	 * @return array<string, mixed>|null The action.
	 */
	private function action(mixed $action): ?array {
		if (is_array($action) === false) {
			return null;
		}

		$label = $this->text(value: ($action['label'] ?? ''));
		$route = $this->text(value: ($action['route'] ?? ''));
		if ($label === '' || preg_match('#^/(?!/)[^\s]*$#', $route) !== 1) {
			return null;
		}

		return ['label' => $label, 'route' => $route, ...$this->extras(action: $action)];
	}//end action()

	/**
	 * An action's labels per language, its primary mark and its icon, each only when set.
	 *
	 * @param array<mixed> $action One entry.
	 *
	 * @return array<string, mixed> `labels`, `primary` and `icon`, when given.
	 */
	private function extras(array $action): array {
		$out    = [];
		$labels = $this->labels(labels: ($action['labels'] ?? null));
		if ($labels !== []) {
			$out['labels'] = $labels;
		}

		// The main action when it is not the first button (board conduction/PtHome).
		if (($action['primary'] ?? false) === true) {
			$out['primary'] = true;
		}

		// An icon before the words, by its Material Design Icons name (board conduction/PtHome: the plus on Nieuw ticket).
		$icon = ($action['icon'] ?? null);
		if (is_string($icon) === true && preg_match('/^[A-Z][A-Za-z0-9]{0,63}$/', $icon) === 1) {
			$out['icon'] = $icon;
		}

		return $out;
	}//end extras()

	/**
	 * The label per language: keys are language tags, values plain text.
	 *
	 * @param mixed $labels The entry's `labels`.
	 *
	 * @return array<string, string> The labels.
	 */
	private function labels(mixed $labels): array {
		if (is_array($labels) === false) {
			return [];
		}

		$out = [];
		foreach ($labels as $locale => $label) {
			$text = $this->text(value: $label);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end labels()

	/**
	 * A scalar as trimmed text of at most {@see self::LABEL_LENGTH} characters, else ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string)$value), 0, self::LABEL_LENGTH);
	}//end text()
}//end class
