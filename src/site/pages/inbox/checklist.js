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
	const choices = Array.isArray(raw.choices)
		? raw.choices.map((choice) => String(choice))
		: []
	return {
		itemId,
		label: trimmedString(raw.label) || itemId,
		kind: kindOf(raw.kind, choices),
		required: raw.required === true,
		choices,
		helpText: trimmedString(raw.helpText),
	}
}

/**
 * A string trimmed, '' for anything else.
 *
 * @param {unknown} value The value.
 * @return {string} The trimmed string.
 */
function trimmedString(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * The kind an item is asked as: a choice without choices is a text.
 *
 * @param {unknown} kind The kind the task names.
 * @param {Array<string>} choices The item's choices.
 * @return {string} The kind.
 */
function kindOf(kind, choices) {
	const known = CHECKLIST_KINDS.includes(kind) ? kind : 'text'
	return known === 'choice' && choices.length === 0 ? 'text' : known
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
		if (text !== '') {
			out.push(responseOf(item, text))
		}
	}
	return out
}

/**
 * The answer of one item as the app takes it.
 *
 * @param {{itemId: string, kind: string}} item The item.
 * @param {string} text The answer, not empty.
 * @return {object} The response.
 */
function responseOf(item, text) {
	if (item.kind === 'number') {
		const number = Number(text.replace(',', '.'))
		return Number.isFinite(number)
			? { itemId: item.itemId, numericValue: number }
			: { itemId: item.itemId, value: text }
	}
	return item.kind === 'choice'
		? { itemId: item.itemId, choice: text }
		: { itemId: item.itemId, value: text }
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
		const problem = problemOf(item, answerText(answers, item.itemId))
		if (problem) {
			out[item.itemId] = problem
		}
	}
	return out
}

/**
 * What keeps one item from being sent, or '' when nothing does.
 *
 * @param {{kind: string, required: boolean}} item The item.
 * @param {string} text The answer, trimmed.
 * @return {string} The message key.
 */
function problemOf(item, text) {
	if (text === '') {
		return item.required ? 'Answer this item.' : ''
	}
	const notNumber =
		item.kind === 'number' && !Number.isFinite(Number(text.replace(',', '.')))
	return notNumber ? 'Fill in a number.' : ''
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
