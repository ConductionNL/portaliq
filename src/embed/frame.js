// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The embed frame's boot data and its one request (site-reaches-portal-parity
// REQ-SRP-047). Framework-free, so tests/embed-frame.spec.mjs runs it in node.
//
// templates/embed.php owns its whole document (RENDER_AS_BLANK, like
// site.php) and writes the boot data into a JSON block. It used to hand the
// payload over through Nextcloud's initial-state channel, which only a
// Nextcloud LAYOUT prints, and RENDER_AS_BLANK has none: the frame served a
// bare <div> with no script and no data at all.

export const CONFIG_ID = 'portaliq-embed-config'
export const MOUNT_ID = 'portaliq-embed'

/**
 * Read the frame's boot data from the page.
 *
 * Never throws: a missing or broken block gives a frame that says the form
 * cannot be shown, rather than a blank rectangle on somebody's website.
 *
 * @param {Document|null} doc The document.
 * @return {{payload: object, submitUrl: string, draftsUrl: string, locale: string}} The boot data.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-embed-frame-must-render-its-form-from-a-small-entry-req-srp-047
 */
export function readEmbedConfig(doc) {
	const parsed = parsedConfig(doc)
	if (!hasPayload(parsed)) {
		return {
			payload: { refused: 'form_not_found' },
			submitUrl: '',
			draftsUrl: '',
			locale: 'nl',
		}
	}

	return {
		payload: parsed.payload,
		submitUrl: typeof parsed.submitUrl === 'string' ? parsed.submitUrl : '',
		draftsUrl: typeof parsed.draftsUrl === 'string' ? parsed.draftsUrl : '',
		locale: configLocale(parsed.locale),
	}
}

/**
 * The connection "Save and continue later" uses in the frame, or null when
 * the form keeps no drafts. The frame reads no session, so a save is always
 * anonymous: the visitor gets a code. The portal resolves from the host, as
 * for the frame's own submit.
 *
 * @param {object} payload The boot payload.
 * @param {string} draftsUrl The draft route (`…/portal/api/intake/drafts`).
 * @return {{base: string, portal: string, token: string}|null} The connection.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export function draftConnectionOf(payload, draftsUrl) {
	const url = String(draftsUrl || '')
	if (
		payload?.settings?.savesDrafts !== true
		|| !/\/intake\/drafts\/?$/.test(url)
	) {
		return null
	}
	return { base: url.replace(/\/intake\/drafts\/?$/, ''), portal: '', token: '' }
}

/**
 * The config block's JSON, or null when it is missing or broken.
 *
 * @param {Document|null} doc The document.
 * @return {object|string|number|boolean|null} The parsed block, or null.
 */
function parsedConfig(doc) {
	try {
		return JSON.parse(doc?.getElementById(CONFIG_ID)?.textContent || 'null')
	} catch {
		return null
	}
}

/**
 * Whether the parsed block is an object with an object payload.
 *
 * @param {object|string|number|boolean|null} parsed The parsed block.
 * @return {boolean} True when it can be used.
 */
function hasPayload(parsed) {
	return (
		parsed !== null
		&& typeof parsed === 'object'
		&& typeof parsed.payload === 'object'
		&& parsed.payload !== null
	)
}

/**
 * The frame's language: the block's, else Dutch.
 *
 * @param {string|number|boolean|object|null|undefined} locale The block's locale.
 * @return {string} The language tag.
 */
function configLocale(locale) {
	return typeof locale === 'string' && locale !== '' ? locale : 'nl'
}

/**
 * The answers a form starts with: each field's preset, so a preset the
 * visitor leaves alone is still sent.
 *
 * @param {Array<object>} fields The form's fields.
 * @return {object} Field name to value.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-embed-frame-must-render-its-form-from-a-small-entry-req-srp-047
 */
export function initialAnswers(fields) {
	const answers = {}
	for (const field of Array.isArray(fields) ? fields : []) {
		if (field?.name && hasPreset(field)) {
			answers[field.name] = String(field.preset)
		}
	}

	return answers
}

/**
 * Whether a field carries a preset: anything but undefined, null or ''.
 *
 * @param {object} field The field.
 * @return {boolean} True with a preset.
 */
function hasPreset(field) {
	return field.preset !== undefined && field.preset !== null && field.preset !== ''
}

/**
 * Send the answers to the frame's submit route.
 *
 * @param {object} args Arguments.
 * @param {string} args.submitUrl The submit route.
 * @param {string} args.route The form page being answered.
 * @param {object} args.answers The answers.
 * @param {string} [args.honeypot] The honeypot's value; sent only when a bot filled it.
 * @param {Function} [args.fetchImpl] fetch (test seam).
 * @return {Promise<object>} The server's answer: `{reference, …}` or `{errors}`.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-embed-frame-must-render-its-form-from-a-small-entry-req-srp-047
 */
export async function submitAnswers({
	submitUrl,
	route,
	answers,
	honeypot = '',
	fetchImpl = globalThis.fetch,
}) {
	const body = { route, answers }
	if (honeypot !== '') {
		body._hp = honeypot
	}
	const response = await fetchImpl(submitUrl, {
		method: 'POST',
		headers: { 'Content-Type': 'application/json' },
		body: JSON.stringify(body),
	})

	return await response.json()
}

/**
 * The errors in a refused submission, per field and as one list.
 *
 * The server answers `{errors: {field: message}}` (PortalFormValidator), and
 * the React frame mapped over that object as if it were a list, so a refused
 * submission threw instead of saying why. A list is accepted as well.
 *
 * @param {object} result The server's answer.
 * @return {{fields: object, messages: Array<string>}} Per field, and all of them.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-embed-frame-must-render-its-form-from-a-small-entry-req-srp-047
 */
export function submissionErrors(result) {
	const raw = result?.errors
	if (Array.isArray(raw)) {
		return { fields: {}, messages: raw.map(String) }
	}
	const fields = {}
	const messages = []
	if (raw !== null && typeof raw === 'object') {
		for (const [name, message] of Object.entries(raw)) {
			fields[name] = String(message)
			messages.push(String(message))
		}
	}

	return { fields, messages }
}
