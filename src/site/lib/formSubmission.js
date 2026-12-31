/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Submits a landing-page form through Portaliq's EXISTING anonymous
 * contribution-create endpoint (landing-page-provisioning) — no new HTTP
 * route. Reuses `resolveApiBase()` from `contentApi.js` (the same runtime
 * config channel every other public call in this renderer uses) rather than
 * inventing a second way to find the app's root path.
 */

import { compactTouch } from './campaignTracking.js'
import { resolveApiBase } from './contentApi.js'

const REGISTER = 'portaliq'
const SUBMISSION_SCHEMA = 'landingPageSubmission'

/**
 * Derive the portal API root from the content API base.
 *
 * `resolveApiBase()` already strips a trailing `/site` off the configured
 * value, leaving something like `/apps/portaliq/api/content` (inside
 * Nextcloud) or the public-origin fallback `/api/content`. The portal API
 * lives one level up, at `{root}/portal/api/...` — so this strips the
 * trailing `/api/content` segment too, which is `''` for the public-origin
 * fallback (correctly resolving to a root-relative `/portal/api/...`).
 *
 * @return {string} The portal API root, no trailing slash.
 */
function resolvePortalApiRoot() {
	return resolveApiBase().replace(/\/api\/content$/, '')
}

/**
 * The id of the anonymous create action a bound form submits through.
 *
 * @param {string} formId The bound form's id.
 * @return {string} `submit-{formId}`, or '' without a form id.
 *
 * @spec openspec/changes/archive/2026-10-07-create-names-its-action/tasks.md#T3
 */
export function landingPageActionId(formId) {
	return typeof formId === 'string' && formId !== '' ? `submit-${formId}` : ''
}

/**
 * The anonymous create address of a landing-page form.
 *
 * @param {string} formId The bound form's id, which names its create action.
 * @return {string} The address, with the action id when there is one.
 */
function submissionUrl(formId) {
	const url = new URL(
		`${resolvePortalApiRoot()}/portal/api/collections/${REGISTER}/${SUBMISSION_SCHEMA}`,
		window.location.origin,
	)
	const actionId = landingPageActionId(formId)
	if (actionId !== '') {
		url.searchParams.set('actionId', actionId)
	}
	return url.toString()
}

/**
 * The submitted body: the values with only the captured campaign parameters.
 *
 * A touch of nulls fails the store's validation of the nested strings, and
 * the form could not be sent by anyone who arrived without a campaign link.
 *
 * @param {object} values The visitor's field values.
 * @param {object} tracking `{utmFirstTouch, utmLastTouch, referrer}`.
 * @param {string} [honeypot] The honeypot's value; sent only when a bot filled it.
 * @return {object} The body.
 */
function submissionBody(values, tracking, honeypot = '') {
	const body = {
		...values,
		utmFirstTouch: compactTouch(tracking.utmFirstTouch),
		utmLastTouch: compactTouch(tracking.utmLastTouch),
		referrer: tracking.referrer || '',
	}
	// Only a bot fills the honeypot; a person's submit never carries it.
	if (String(honeypot || '') !== '') {
		body._hp = String(honeypot)
	}
	return body
}

/**
 * Submit a landing-page form's values through the anonymous create
 * endpoint. A non-2xx is thrown as an Error carrying `.status`, mirroring
 * `contentApi.js`'s `get()` convention.
 *
 * Every active form is its own anonymous create action at the address
 * `portaliq/landingPageSubmission` (`submit-{formId}`, PortalContributionProvider), so
 * the submission names its form's action: without it the server filed every
 * form's answers under the first form's whitelist and `formId`. The address is
 * only an address: the server creates the object the form's destination names
 * (a lead), in this request, and stores nothing in between (decision 179).
 *
 * @param {object} values The visitor's field values, keyed by the form's own field ids.
 * @param {object} [tracking] `{utmFirstTouch, utmLastTouch, referrer}` captured client-side.
 * @param {string} [formId] The bound form's id, which names its create action.
 * @param {string} [honeypot] The honeypot's value; sent only when a bot filled it.
 * @return {Promise<object>} The destination's answer: `reference`, `id`, `receivedAt`.
 *
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-landing-pages-form-is-submittable-with-no-portal-session
 * @spec openspec/changes/archive/2026-10-07-create-names-its-action/tasks.md#T3
 */
export async function submitLandingPageForm(values, tracking = {}, formId = '', honeypot = '') {
	const response = await fetch(submissionUrl(formId), {
		method: 'POST',
		headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
		body: JSON.stringify(submissionBody(values, tracking, honeypot)),
	})

	if (!response.ok) {
		throw await submissionError(response)
	}

	return createdFrom(await response.json())
}

/**
 * @param {Response} response The refused answer.
 * @return {Promise<Error>} An Error carrying `.status` and the parsed `.body`.
 */
async function submissionError(response) {
	const error = new Error(`landing page form submission ${response.status}`)
	error.status = response.status
	error.body = await response.json().catch(() => null)
	return error
}

/**
 * @param {object} parsed The destination's answer.
 * @return {object} The created object, with the upload token when the answer carried one.
 */
function createdFrom(parsed) {
	const created = parsed.object || parsed
	if (typeof parsed.uploadToken === 'string' && parsed.uploadToken !== '') {
		// The one-time token the form's files are sent with afterwards
		// (anonymous-form-file-upload); only a form with file fields gets one.
		return { ...created, uploadToken: parsed.uploadToken }
	}
	return created
}

/** The header the one-time upload token travels in. */
export const UPLOAD_TOKEN_HEADER = 'X-Portaliq-Upload-Token'

/**
 * Send a submitted form's files, one request per file, with the one-time
 * token its create answer carried. A file the server refuses does not stop
 * the others.
 *
 * @param {string} token The upload token.
 * @param {Array<{field: string, file: File}>} uploads The files, per field.
 * @param {(url: string, init: object) => Promise<{ok: boolean}>} [send] The fetch to use.
 * @return {Promise<{sent: Array<string>, failed: Array<string>}>} The names sent and not sent.
 * @spec openspec/changes/archive/2026-11-28-anonymous-form-file-upload/specs/landing-page-provisioning/spec.md
 */
export async function uploadFormFiles(token, uploads, send = fetch) {
	const outcome = { sent: [], failed: [] }
	for (const upload of uploads) {
		const body = new FormData()
		body.append('file', upload.file, upload.file.name)
		const ok = await send(
			new URL(
				`${resolvePortalApiRoot()}/portal/api/form-upload/${encodeURIComponent(upload.field)}`,
				window.location.origin,
			).toString(),
			{
				method: 'POST',
				headers: {
					[UPLOAD_TOKEN_HEADER]: token,
					Accept: 'application/json',
				},
				body,
			},
		).then(
			(response) => response.ok,
			() => false,
		)
		outcome[ok ? 'sent' : 'failed'].push(upload.file.name)
	}
	return outcome
}

/**
 * The refusal a failed submit carries for the visitor, or null when it carries none.
 *
 * A 400, 409 or 422 with a body is the destination's own answer: its
 * `errors` per form field become field messages, its `_form` error or
 * `message` the message above the form. Any other failure (429, 5xx, no
 * answer) is null, so the form keeps its "try again later" refusal.
 *
 * @param {Error & {status?: number, body?: object}} failure The thrown submit error.
 * @param {Array<string>} fieldIds The form's own field ids.
 * @return {{fields: object, message: string}|null} The refusal.
 *
 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-the-endpoints-answer-is-the-visitors-answer-req-lfe-002
 */
export function refusalOf(failure, fieldIds) {
	const body = refusalBody(failure)
	if (body === null) {
		return null
	}

	const errors = isObject(body.errors) ? body.errors : {}
	const fields = fieldMessages(errors, fieldIds)
	const message = formMessage(errors, body)
	if (message === '' && Object.keys(fields).length === 0) {
		return null
	}

	return { fields, message }
}

/**
 * The body of a destination refusal (400, 409, 422 with an object body), else null.
 *
 * @param {Error & {status?: number, body?: object}} failure The thrown submit error.
 * @return {object|null} The body.
 */
function refusalBody(failure) {
	if (![400, 409, 422].includes(failure?.status)) {
		return null
	}
	return failure.body !== null && typeof failure.body === 'object'
		? failure.body
		: null
}

/**
 * @param {*} value Any value.
 * @return {boolean} Whether it is a non-null object.
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * The non-empty messages of the form's own fields.
 *
 * @param {object} errors The refusal's errors.
 * @param {Array<string>} fieldIds The form's own field ids.
 * @return {object} Message per field id.
 */
function fieldMessages(errors, fieldIds) {
	const fields = {}
	for (const id of fieldIds) {
		if (typeof errors[id] === 'string' && errors[id] !== '') {
			fields[id] = errors[id]
		}
	}
	return fields
}

/**
 * The message above the form: the `_form` error, else the body's `message`.
 *
 * @param {object} errors The refusal's errors.
 * @param {object} body The refusal body.
 * @return {string} The message, '' when there is none.
 */
function formMessage(errors, body) {
	if (typeof errors._form === 'string') {
		return errors._form
	}
	return typeof body.message === 'string' ? body.message : ''
}
