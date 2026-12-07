/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The checklist a task carries for the action that completes it
 * (`metadata.checklist` = `{field, items[]}`): the app describes its items,
 * the portal asks one answer per item and sends them in that one field as a
 * list of `{itemId, value | numericValue | choice}`. dossiq's external
 * inspection task is the first to carry one.
 *
 * Pure: no Vue, no api.
 */

/** The kinds of answer an item asks; any other kind is asked as text. */
export const CHECKLIST_KINDS = ['yes_no_na', 'number', 'choice', 'text']

/** The answers a yes / no / not applicable item offers, in the app's words. */
export const YES_NO_NA = [
	{ value: 'ja', label: 'Yes' },
	{ value: 'nee', label: 'No' },
	{ value: 'nvt', label: 'Not applicable' },
]

/**
 * The checklist of a task, or null when it carries none. An item without an
 * id is left out; one without a label is named by its id.
 *
 * @param {object|null} task The task row.
 * @return {{field: string, items: Array<{itemId: string, label: string, kind: string, required: boolean, choices: Array<string>, helpText: string}>}|null} The checklist.
 * @spec openspec/changes/archive/2026-12-02-a-task-opens-the-app-action-that-completes-it/specs/site-portal-parity/spec.md#requirement-a-task-that-carries-a-checklist-must-ask-one-answer-per-item
 */
export function taskChecklist(task) {
	const raw = task?.metadata?.checklist
	const field = typeof raw?.field === 'string' ? raw.field.trim() : ''
	if (field === '' || !Array.isArray(raw.items)) {
		return null
	}
	const items = raw.items.map(checklistItem).filter(Boolean)
	return items.length > 0 ? { field, items } : null
}

/**
 * @param {unknown} raw One item as the task carries it.
 * @return {object|null} The item, or null without an id.
 */
function checklistItem(raw) {
	const itemId = typeof raw?.itemId === 'string' ? raw.itemId.trim() : ''
	if (itemId === '') {
		return null
	}
	const label = typeof raw.label === 'string' ? raw.label.trim() : ''
	const choices = Array.isArray(raw.choices)
		? raw.choices.map((choice) => String(choice))
		: []
	let kind = CHECKLIST_KINDS.includes(raw.kind) ? raw.kind : 'text'
	if (kind === 'choice' && choices.length === 0) {
		kind = 'text'
	}
	return {
		itemId,
		label: label || itemId,
		kind,
		required: raw.required === true,
		choices,
		helpText: typeof raw.helpText === 'string' ? raw.helpText.trim() : '',
	}
}

/**
 * The action without the field the checklist answers: the checklist asks it
 * item by item, so the form must not ask it again as one text field.
 *
 * @param {object|null} action The action that completes the task.
 * @param {{field: string}|null} checklist The task's checklist.
 * @return {object|null} The action as the form shows it.
 * @spec openspec/changes/archive/2026-12-02-a-task-opens-the-app-action-that-completes-it/specs/site-portal-parity/spec.md#requirement-a-task-that-carries-a-checklist-must-ask-one-answer-per-item
 */
export function withoutChecklistField(action, checklist) {
	if (!action || !checklist) {
		return action
	}
	const drop = (list) =>
		Array.isArray(list) ? list.filter((f) => f !== checklist.field) : list
	return {
		...action,
		fields: drop(action.fields),
		requiredFields: drop(action.requiredFields),
	}
}

/**
 * The answers as the app takes them: one entry per answered item, a number
 * as `numericValue`, a choice as `choice`, anything else as `value`.
 *
 * @param {{items: Array<object>}} checklist The task's checklist.
 * @param {Record<string, string>} answers The answer per item id, as typed.
 * @return {Array<object>} The answers to send.
 * @spec openspec/changes/archive/2026-12-02-a-task-opens-the-app-action-that-completes-it/specs/site-portal-parity/spec.md#requirement-a-task-that-carries-a-checklist-must-ask-one-answer-per-item
 */
export function checklistResponses(checklist, answers) {
	const out = []
	for (const item of checklist?.items || []) {
		const text = answerText(answers, item.itemId)
		if (text === '') {
			continue
		}
		if (item.kind === 'number') {
			const number = Number(text.replace(',', '.'))
			out.push(
				Number.isFinite(number)
					? { itemId: item.itemId, numericValue: number }
					: { itemId: item.itemId, value: text },
			)
		} else if (item.kind === 'choice') {
			out.push({ itemId: item.itemId, choice: text })
		} else {
			out.push({ itemId: item.itemId, value: text })
		}
	}
	return out
}

/**
 * What keeps the checklist from being sent, per item id: a required item
 * left open, or a number item answered with no number.
 *
 * @param {{items: Array<object>}} checklist The task's checklist.
 * @param {Record<string, string>} answers The answer per item id.
 * @return {Record<string, string>} The message key per item id; empty when it may be sent.
 * @spec openspec/changes/archive/2026-12-02-a-task-opens-the-app-action-that-completes-it/specs/site-portal-parity/spec.md#requirement-a-task-that-carries-a-checklist-must-ask-one-answer-per-item
 */
export function checklistProblems(checklist, answers) {
	const out = {}
	for (const item of checklist?.items || []) {
		const text = answerText(answers, item.itemId)
		if (text === '') {
			if (item.required) {
				out[item.itemId] = 'Answer this item.'
			}
			continue
		}
		if (
			item.kind === 'number'
			&& !Number.isFinite(Number(text.replace(',', '.')))
		) {
			out[item.itemId] = 'Fill in a number.'
		}
	}
	return out
}

/**
 * @param {Record<string, string>} answers The answers.
 * @param {string} itemId The item.
 * @return {string} The answer trimmed, or ''.
 */
function answerText(answers, itemId) {
	const value = (answers || {})[itemId]
	return value === undefined || value === null ? '' : String(value).trim()
}
