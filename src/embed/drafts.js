// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The embed frame's half of "Save and continue later" that only the drafts
// chunk needs (EmbedDrafts.vue), kept out of the frame's entry.

/**
 * The answers after a resume: the saved answer of each field the form still
 * has, as text (the frame's fields are text inputs); the others stay.
 *
 * @param {Array<object>} fields The form's fields.
 * @param {object} current The answers so far.
 * @param {object} saved The saved answers.
 * @return {object} Field name to value.
 *
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export function restoredAnswers(fields, current, saved) {
	const answers = { ...current }
	for (const field of Array.isArray(fields) ? fields : []) {
		const value = field?.name ? saved?.[field.name] : undefined
		if (value !== undefined && value !== null) {
			answers[field.name] = String(value)
		}
	}

	return answers
}
