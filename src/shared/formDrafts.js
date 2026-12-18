/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * "Save and continue later" on a bound form (intake-conditional-questions-
 * and-drafts REQ-ICQ-005): save the answers so far, read the signed-in
 * resident's own saved answers, and resume an anonymous visitor's answers by
 * the code they were given. The answers live in an OpenRegister journey run;
 * saving creates no case. The code is shown once and never stored here.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

import { bearerHeaders as headersFor } from './bearerHeaders.js'
import { intakeUrl } from './intakeUrl.js'

/**
 * A saved form's answers and dates.
 *
 * @typedef {object} FormDraft
 * @property {Record<string, unknown>} answers The answers, by field name.
 * @property {string} savedAt When it was last saved (ISO 8601).
 * @property {string|null} keptUntil The last day it is kept (`YYYY-MM-DD`), or null when it is kept.
 */

/**
 * The fetch to use: the connection's, or the browser's.
 *
 * @param {object} conn The connection.
 * @return {(url: string, init?: object) => Promise<object>} The fetch.
 */
function fetcher(conn) {
	return conn.fetchImpl || ((...args) => window.fetch(...args))
}

/**
 * POST a JSON body to a draft route.
 *
 * @param {object} conn The connection (`base`, `portal`, `token`, `fetchImpl`).
 * @param {string} path The path under the portal API.
 * @param {object} body The body.
 * @return {Promise<{status: number, body: object}>} The status and the parsed body.
 */
async function post(conn, path, body) {
	const response = await fetcher(conn)(intakeUrl(conn.base, path), {
		method: 'POST',
		headers: headersFor(conn.token, true),
		body: JSON.stringify(conn.portal ? { ...body, portal: conn.portal } : body),
	})
	return { status: response.status, body: await response.json().catch(() => ({})) }
}

/**
 * @param {*} draft A draft.
 * @return {boolean} Whether it is an object holding an answers object.
 */
function hasAnswers(draft) {
	return Boolean(
		draft
		&& typeof draft === 'object'
		&& typeof draft.answers === 'object'
		&& draft.answers !== null,
	)
}

/**
 * The draft a route answered, or null.
 *
 * @param {object} body The parsed body.
 * @return {FormDraft|null} The draft.
 */
function draftOf(body) {
	const draft = body?.draft
	if (!hasAnswers(draft)) {
		return null
	}
	return {
		answers: draft.answers,
		savedAt: String(draft.savedAt || ''),
		keptUntil: draft.keptUntil ? String(draft.keptUntil) : null,
	}
}

/**
 * The outcome of a saved draft; the code only when the answer carried one.
 *
 * @param {number} status The HTTP status.
 * @param {object} body The parsed answer.
 * @return {object} The outcome.
 */
function savedOutcome(status, body) {
	const outcome = {
		ok: true,
		status,
		savedAt: String(body.savedAt || ''),
		keptUntil: body.keptUntil || null,
	}
	if (typeof body.code === 'string' && body.code !== '') {
		outcome.code = body.code
	}
	return outcome
}

/**
 * Save the answers so far.
 *
 * @param {object} conn The connection.
 * @param {{route: string, answers: object, code?: string}} save The binding route, the answers and an earlier code.
 * @return {Promise<{ok: boolean, status: number, savedAt?: string, keptUntil?: string|null, code?: string}>} The outcome.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export async function saveFormDraft(conn, { route, answers, code = '' }) {
	try {
		const { status, body } = await post(conn, '/intake/drafts', {
			route,
			answers,
			code,
		})
		if (status !== 200 || body?.saved !== true) {
			return { ok: false, status }
		}
		return savedOutcome(status, body)
	} catch {
		return { ok: false, status: 0 }
	}
}

/**
 * The watch of a draft block's `initialCode`: a code resumed after the block
 * mounted becomes its own, so a later save updates that run.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export const followResumedCode = Object.freeze({
	initialCode(code) {
		if (code) {
			this.code = code
		}
	},
})

/**
 * Save a draft block's answers and keep what the save answered on the block:
 * `busy` while it runs, `failed` on a refusal, else `saved` and the `code`
 * a later save reuses.
 *
 * @param {{conn: object, route: string, values: object, code: string, busy: boolean, failed: boolean, saved: object|null}} view The block.
 * @return {Promise<object|null>} The outcome of a save that worked, or null.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export async function saveDraftInto(view) {
	view.busy = true
	view.failed = false
	const outcome = await saveFormDraft(view.conn, {
		route: view.route,
		answers: view.values,
		code: view.code,
	})
	view.busy = false
	if (!outcome.ok) {
		view.failed = true
		return null
	}
	if (outcome.code) {
		view.code = outcome.code
	}
	view.saved = outcome
	return outcome
}

/**
 * The signed-in resident's own saved answers for the form, or null.
 *
 * @param {object} conn The connection; without a token there is nothing to read.
 * @param {string} route The binding route.
 * @return {Promise<FormDraft|null>} The draft.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export async function ownFormDraft(conn, route) {
	if (!conn.token) {
		return null
	}
	try {
		const response = await fetcher(conn)(
			intakeUrl(conn.base, '/intake/drafts', { route, portal: conn.portal }),
			{
				headers: headersFor(conn.token, false),
			},
		)
		if (response.status !== 200) {
			return null
		}
		return draftOf(await response.json().catch(() => ({})))
	} catch {
		return null
	}
}

/**
 * Resume by code: the saved answers, or null for every miss alike.
 *
 * @param {object} conn The connection.
 * @param {{route: string, code: string}} resume The binding route and the code the visitor kept.
 * @return {Promise<FormDraft|null>} The draft.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export async function resumeFormDraft(conn, { route, code }) {
	const kept = String(code || '').trim()
	if (kept === '') {
		return null
	}
	try {
		const { status, body } = await post(conn, '/intake/drafts/resume', {
			route,
			code: kept,
		})
		return status === 200 ? draftOf(body) : null
	} catch {
		return null
	}
}

/**
 * Restored values: the form's own values with the saved answers over them,
 * only for fields the form still has.
 *
 * @param {object} values The form's current values.
 * @param {Record<string, unknown>} answers The saved answers.
 * @return {object} The values.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export function restoredValues(values, answers) {
	const restored = { ...values }
	for (const [name, value] of Object.entries(answers || {})) {
		if (Object.hasOwn(values, name)) {
			restored[name] = value
		}
	}
	return restored
}

/**
 * A `YYYY-MM-DD` or ISO date as the resident reads it, "29 december 2026".
 *
 * @param {string|null} value The date.
 * @return {string} The date in words, or '' when there is none.
 */
export function dayInWords(value) {
	const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value || ''))
	if (!match) {
		return ''
	}
	const months = [
		'januari',
		'februari',
		'maart',
		'april',
		'mei',
		'juni',
		'juli',
		'augustus',
		'september',
		'oktober',
		'november',
		'december',
	]
	return `${Number(match[3])} ${months[Number(match[2]) - 1]} ${match[1]}`
}
