// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A form in parts shown as a task list beside the form (board
// frankendesk/PtForm): every part with its state as a tag (Klaar, Bezig,
// Nog doen) and the review step last as "Daarna". Pure, so a node test pins it.
//
// @spec openspec/changes/archive/2026-12-05-form-task-list/specs/portal-intake-form/spec.md#requirement-a-form-in-parts-may-show-its-parts-as-a-task-list-beside-the-form

/**
 * The parts of a flow with their state.
 *
 * @param {Array<{id?: string, title?: string, review?: boolean}>} flow The steps.
 * @param {number} current The current step's index.
 * @param {number} [furthest] The furthest step reached; a part before it stays done when the resident goes back.
 * @return {{tasks: Array<{index: number, number: number|null, title: string, state: string}>, done: number, total: number}}
 *   `state` is done, now, todo or after (the review step while not on it);
 *   `number` counts the parts only, the review step has none.
 */
export function taskList(flow, current, furthest = current) {
	const reached = Math.max(Number(furthest) || 0, current)
	const steps = Array.isArray(flow) ? flow : []
	let number = 0
	const tasks = steps.map((step, index) => {
		const review = step && step.review === true
		if (!review) {
			number += 1
		}
		return {
			index,
			number: review ? null : number,
			title: String((step && step.title) || ''),
			state: stateOf(index, current, reached, review),
		}
	})
	const parts = tasks.filter((task) => task.number !== null)
	return {
		tasks,
		done: parts.filter((task) => task.state === 'done').length,
		total: parts.length,
	}
}

/**
 * One step's state.
 *
 * @param {number} index The step's index.
 * @param {number} current The current step's index.
 * @param {number} reached The furthest step reached.
 * @param {boolean} review Whether it is the review step.
 * @return {string} done, now, todo or after.
 */
function stateOf(index, current, reached, review) {
	if (index === current) {
		return 'now'
	}
	if (review) {
		return 'after'
	}
	return index < reached ? 'done' : 'todo'
}

/**
 * "2 van 4 onderdelen klaar" from a pattern with `{n}` and `{m}`.
 *
 * @param {string} pattern The pattern.
 * @param {number} n The first number.
 * @param {number} m The second number.
 * @return {string} The line.
 */
export function numbersLine(pattern, n, m) {
	return String(pattern || '')
		.split('{n}')
		.join(String(n))
		.split('{m}')
		.join(String(m))
}
