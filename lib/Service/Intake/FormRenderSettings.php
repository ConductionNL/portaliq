<?php

/**
 * Portaliq Form Render Settings
 *
 * The settings a form binding gives its render: address lookup, how a form
 * in parts shows its progress, the cards beside it, its intro, statements
 * and confirmation, and whether it saves drafts.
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
 * @spec openspec/specs/portal-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

/**
 * Reads a binding's render settings. Built by PortalFormBindingResolver.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
final class FormRenderSettings {
	/**
	 * The intake settings a binding declares, as render() carries them.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function settings(array $binding): array {
		return [
			'addressLookup' => (($binding['addressLookup'] ?? false) === true),
			// A form in parts shows them as a task list beside it (board frankendesk/PtForm).
			'progress' => $this->progressOf(binding: $binding),
			// The first part's number on the numbered line: 0 when the form opens with "Voordat u begint" (board rijkshuisstijl/PtForm).
			'progressFrom' => $this->progressFromOf(binding: $binding),
			// Cards beside the form, each step's own button words, and whether "Hulp nodig?" shows at the title.
			'aside' => $this->listOrNull(value: ($binding['aside'] ?? null)),
			'stepButtons' => $this->arrayOrNull(value: ($binding['stepButtons'] ?? null)),
			'helpLink' => (($binding['helpLink'] ?? true) !== false),
			'prefillFromEarlierCases' => (($binding['prefillFromEarlierCases'] ?? false) === true),
			'challenge' => (($binding['challenge'] ?? false) === true),
			// The form shows "Voor medewerkers" (resident-identity-in-forms T06).
			'staffMayFill' => (($binding['staffMayFill'] ?? false) === true),
			'confirmationText' => (string)($binding['confirmationText'] ?? ''),
			// The introduction, the statements asked, the confirmation page and
			// mail (form-statements-intro-and-confirmation-mail). Carried as the
			// binding declares them; the controller adds the portal's wording.
			'intro' => $this->shownIntro(intro: ($binding['intro'] ?? null)),
			'statementsDeclared' => $this->arrayOrNull(value: ($binding['statements'] ?? null)),
			'confirmation' => $this->arrayOrNull(value: ($binding['confirmation'] ?? null)),
			'confirmationMail' => ((($binding['confirmationMail']['enabled'] ?? false)) === true),
			// "Save and continue later" when the binding names its journey
			// (intake-conditional-questions-and-drafts REQ-ICQ-005); never the reference itself.
			'savesDrafts' => (trim((string)($binding['journeyRef'] ?? '')) !== ''),
		];
	}//end settings()

	/**
	 * How a form in parts shows its progress: `tasks` when the binding asks for it, else `steps`.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-12-05-form-task-list/specs/portal-intake-form/spec.md#requirement-a-form-in-parts-may-show-its-parts-as-a-task-list-beside-the-form
	 */
	private function progressOf(array $binding): string {
		$progress = ($binding['progress'] ?? '');
		if ($progress === 'tasks' || $progress === 'line') {
			return $progress;
		}

		return 'steps';
	}//end progressOf()

	/**
	 * The first part's number on the numbered line: 0 when the binding says so, else 1.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return int 0 or 1.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
	 */
	private function progressFromOf(array $binding): int {
		if (($binding['progressFrom'] ?? 1) === 0) {
			return 0;
		}

		return 1;
	}//end progressFromOf()

	/**
	 * A list as declared, or null when the value is no non-empty list.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return array<int, mixed>|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
	 */
	private function listOrNull(mixed $value): ?array {
		if (is_array($value) === false || $value === [] || array_is_list($value) === false) {
			return null;
		}

		return $value;
	}//end listOrNull()

	/**
	 * The introduction the form opens with, or null when it opens at step 1:
	 * an `intro` an administrator switched off (`enabled` false) is kept on
	 * the binding but not shown. Absent `enabled` reads as on.
	 *
	 * @param mixed $intro The binding's `intro`.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t06
	 */
	private function shownIntro(mixed $intro): ?array {
		$intro = $this->arrayOrNull(value: $intro);
		if ($intro === null || ($intro['enabled'] ?? true) === false) {
			return null;
		}

		return $intro;
	}//end shownIntro()

	/**
	 * A value when it is an array, otherwise null.
	 *
	 * @param mixed $value The value.
	 *
	 * @return array<string, mixed>|null
	 */
	private function arrayOrNull(mixed $value): ?array {
		if (is_array($value) === true) {
			return $value;
		}

		return null;
	}//end arrayOrNull()
}//end class
