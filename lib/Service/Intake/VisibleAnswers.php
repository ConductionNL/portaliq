<?php

/**
 * Portaliq Visible Answers
 *
 * The answers a form keeps of what the browser sent: only those to fields it
 * shows under their conditions (REQ-ICQ-002), and never a field the server
 * fills (a calculated or decided one). A saved form keeps no more than a
 * submitted one would.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Intake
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
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

/**
 * Filters answers down to the shown, browser-filled fields.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
class VisibleAnswers {

	/**
	 * Constructor.
	 *
	 * @param VisibleWhenLocal $visibleWhen Whether a field's condition shows it.
	 */
	public function __construct(
		private readonly VisibleWhenLocal $visibleWhen = new VisibleWhenLocal(),
	) {
	}//end __construct()

	/**
	 * The answers to the fields the form shows, by their conditions; never a field the server fills.
	 *
	 * @param array<string, mixed> $render  What the binding renders to.
	 * @param array<string, mixed> $answers The answers, by field name.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function keptOf(array $render, array $answers): array {
		$kept = [];
		foreach ((array)($render['fields'] ?? []) as $field) {
			$name = $this->keptName(field: $field, answers: $answers);
			if ($name !== null) {
				$kept[$name] = $answers[$name];
			}
		}

		return $kept;
	}//end keptOf()

	/**
	 * The field's name when its answer is kept, else null.
	 *
	 * @param mixed                $field   The rendered field.
	 * @param array<string, mixed> $answers The answers, which its condition reads.
	 *
	 * @return string|null
	 */
	private function keptName(mixed $field, array $answers): ?string {
		if (is_array($field) === false) {
			return null;
		}

		$name = (string)($field['name'] ?? '');
		if ($name === '' || array_key_exists($name, $answers) === false) {
			return null;
		}

		if (isset($field['calculate']) === true || ($field['computed'] ?? false) === true) {
			return null;
		}

		if ($this->visibleWhen->isVisible(condition: ($field['visibleWhen'] ?? null), answers: $answers) === false) {
			return null;
		}

		return $name;
	}//end keptName()
}//end class
