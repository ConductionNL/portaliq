/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The public site's way into the intake endpoints
 * (portal-intake-form-as-an-object, T09).
 *
 * The four endpoints existed, were tested and had no caller: nothing in the
 * site, the portal SPA or the admin manifest asked for the catalogue, a form,
 * a submission or a status. These helpers are what the three intake blocks
 * call, kept free of Vue so the node tests drive them directly.
 *
 * Every call takes the connection it uses as its first argument:
 * `{base, portal, token, fetchImpl}`, where `portal` and `token` may be left
 * out. The blocks pass no `fetchImpl` and get `window.fetch`; the tests pass
 * a recorder.
 */

import { bearerHeaders } from '../../shared/bearerHeaders.js'
import { intakeUrl } from '../../shared/intakeUrl.js'
import { submissionHeaders } from '../../shared/submissionKey.js'
import { solveChallenge } from './waysIn.js'

/**
 * Request headers, with the bearer when the visitor is signed in.
 *
 * @param {string} token The portal bearer, or ''.
 * @param {boolean} json Whether a JSON body is sent.
 * @return {object} The headers.
 */
const headersFor = (token, json = false) => bearerHeaders(token, json)

/**
 * @typedef {object} IntakeConnection
 * @property {string} base The portal API base, e.g. `/apps/portaliq/portal/api`.
 * @property {string} [portal] The portal slug, or ''.
 * @property {string} [token] The portal bearer, or ''.
 * @property {((url: string, init?: object) => Promise<object>)|null} [fetchImpl] The fetch to use.
 */

export { intakeUrl }

/**
 * The fetch to use: the one passed in, or the browser's.
 *
 * @param {((url: string, init?: object) => Promise<object>)|null} fetchImpl A fetch, or null.
 * @return {(url: string, init?: object) => Promise<object>} The fetch.
 */
function fetcher(fetchImpl) {
	return fetchImpl || ((...args) => window.fetch(...args))
}

/**
 * POST a JSON body to one intake endpoint, with the bearer when there is one.
 *
 * @param {IntakeConnection} conn The connection.
 * @param {{path: string, body: object, idempotencyKey?: string}} request The endpoint path, the body and the submission's key.
 * @return {Promise<object>} The response.
 */
function postIntake(conn, request) {
	// One key per filled-in form: a retry after an answer that got lost
	// creates no second case (REQ-FGV-003).
	const headers = {
		...headersFor(conn.token, true),
		...submissionHeaders({ submissionKey: request.idempotencyKey }),
	}
	return fetcher(conn.fetchImpl)(intakeUrl(conn.base, request.path), {
		method: 'POST',
		headers,
		body: JSON.stringify(request.body),
	})
}

/**
 * A body with the portal slug added last, when there is one.
 *
 * @param {object} body The body.
 * @param {string} [portal] The portal slug, or ''.
 * @return {object} The body, changed in place.
 */
function withPortal(body, portal) {
	if (portal) {
		body.portal = portal
	}
	return body
}

/**
 * An error for an intake answer that is no success, carrying its status.
 *
 * @param {string} what The call, e.g. `intake submit`.
 * @param {object} response The response.
 * @param {string} [code] The error code the server logged the failure under, `OF-xxxx`, or ''.
 * @return {Error} The error, with `status` and `code`.
 */
function intakeError(what, response, code = '') {
	const error = new Error(`${what} ${response.status}`)
	error.status = response.status
	error.code = code
	return error
}

/**
 * The published catalogue, by topic, as it stands right now.
 *
 * Read on every call and never kept: an entry withdrawn from the catalogue is
 * gone the next time the page is opened. An entry without a route cannot start
 * a form, so it is not offered, and a topic left with no entries is dropped.
 *
 * @param {IntakeConnection} conn The connection (`base`, `portal`, `fetchImpl`).
 * @return {Promise<Array<{topic: string, entries: Array<object>}>>} The topics.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
 */
export async function fetchCatalogue(conn) {
	const response = await fetcher(conn.fetchImpl)(
		intakeUrl(conn.base, '/intake/catalogue', { portal: conn.portal }),
		{
			headers: headersFor(''),
		},
	)
	if (!response.ok) {
		throw intakeError('intake catalogue', response)
	}

	const body = await response.json()
	const topics = Array.isArray(body?.topics) ? body.topics : []

	return topics
		.map((topic) => ({
			topic: String(topic?.topic || ''),
			entries: (Array.isArray(topic?.entries) ? topic.entries : []).filter(
				(entry) => typeof entry?.route === 'string' && entry.route !== '',
			),
		}))
		.filter((topic) => topic.entries.length > 0)
}

/**
 * The in-site route of the form page for one catalogue entry.
 *
 * The binding route carries slashes of its own (`aanvragen/verhuizing`), and
 * the site hands a page only ONE trailing segment when a route falls back to
 * its parent. So the binding route is encoded into that one segment.
 *
 * @param {string} formPage The route of the page that holds the form block.
 * @param {string} bindingRoute The entry's binding route.
 * @return {string} The in-site route.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
 */
export function formRouteFor(formPage, bindingRoute) {
	const page = `/${String(formPage || '').replace(/^\/+|\/+$/g, '')}`
	return `${page === '/' ? '' : page}/${encodeURIComponent(bindingRoute)}`
}

/**
 * The binding route a form block renders.
 *
 * A route the author placed on the block wins, so a form given its own page
 * cannot be swapped for another one through the URL. Otherwise it is the
 * segment the catalogue link carried. A segment that does not decode is no
 * route at all.
 *
 * @param {string} routeParam The trailing segment the site handed the page.
 * @param {string} fixedRoute The route the author placed on the block, or ''.
 * @return {string} The binding route, or ''.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
 */
export function bindingRouteFrom(routeParam, fixedRoute) {
	if (fixedRoute) {
		return String(fixedRoute)
	}

	try {
		return decodeURIComponent(String(routeParam || ''))
	} catch {
		return ''
	}
}

/**
 * The form a binding route resolves to, and what the page should show.
 *
 * States: `form` (render it), `external` (a start card naming the
 * destination), `noForm` (the binding resolves to no published form),
 * `unavailable` (closed, replaced, in maintenance or full: `render.unavailable`
 * says which), `signIn` (the form asks for a sign-in level the visitor does not have) and
 * `notFound` (no binding on that route).
 *
 * @param {IntakeConnection} conn The connection.
 * @param {string} route The binding route.
 * @return {Promise<{state: string, render: object}>} The view.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-applicant-block-is-prefilled-from-the-signed-in-identity-only-req-pifo-003
 */
export async function loadForm(conn, route) {
	const response = await fetcher(conn.fetchImpl)(
		intakeUrl(conn.base, '/intake/form', { route, portal: conn.portal }),
		{
			headers: headersFor(conn.token),
		},
	)
	const body = await response.json().catch(() => ({}))

	return refusedView(response, body) || answeredView(body)
}

/**
 * The view for a form request the server refused, or null when it answered.
 *
 * @param {Response} response The form request's response.
 * @param {object} body Its parsed body.
 * @return {{state: string, render: object}|null} `signIn`, `notFound`, or null.
 */
function refusedView(response, body) {
	if (response.status === 401 || response.status === 403) {
		return { state: 'signIn', render: body || {} }
	}
	if (!response.ok) {
		return { state: 'notFound', render: {} }
	}
	return null
}

/**
 * The view for an answered form request: an external form, a form that is
 * not available, a route with no form, or the form itself.
 *
 * @param {object} body The answer's body.
 * @return {{state: string, render: object}} The view.
 */
function answeredView(body) {
	return { state: answeredState(body), render: body || {} }
}

/**
 * The state of an answered form request.
 *
 * @param {object|null} body The answer's body.
 * @return {string} `external`, `unavailable`, `noForm` or `form`.
 */
function answeredState(body) {
	if (body?.resolvesToNoForm === true) {
		// Closed, replaced, in maintenance or full (REQ-FGV-001).
		return body.unavailable ? 'unavailable' : 'noForm'
	}
	return body?.kind === 'external' ? 'external' : 'form'
}

/**
 * The values a form starts with.
 *
 * The visitor's own details from the signed-in identity come first, then the
 * form's preset, then empty. An anonymous visitor gets no prefill from the
 * endpoint, so only presets remain.
 *
 * @param {Array<object>} fields The rendered fields.
 * @param {object} prefill The prefill the endpoint answered.
 * @return {object} Values keyed by field name.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-applicant-block-is-prefilled-from-the-signed-in-identity-only-req-pifo-003
 */
export function initialValues(fields, prefill) {
	const values = {}
	for (const field of Array.isArray(fields) ? fields : []) {
		const name = String(field?.name || '')
		if (name !== '') {
			values[name] = startValue(field, ownValue(prefill, name))
		}
	}

	return values
}

/**
 * The empty value of the field types that do not hold text, by type; each
 * call makes a new one, so no two fields share it.
 */
const TYPED_START_VALUES = {
	checkbox: () => false,
	familyMembers: () => [],
	group: () => [],
	addressNL: () => ({
		postcode: '',
		number: '',
		letter: '',
		addition: '',
		street: '',
		town: '',
	}),
}

/**
 * The visitor's own detail for one field, when the prefill holds one.
 *
 * @param {object|null} prefill The prefill the endpoint answered.
 * @param {string} name The field's name.
 * @return {string|number|boolean|object|null|undefined} The detail, or undefined.
 */
function ownValue(prefill, name) {
	return prefill && Object.hasOwn(prefill, name) ? prefill[name] : undefined
}

/**
 * One field's start value: the visitor's own detail, else the empty value
 * its type needs, else its preset, else ''.
 *
 * @param {object} field The rendered field.
 * @param {string|number|boolean|object|null|undefined} own The visitor's own detail.
 * @return {string|Array|object} The value.
 */
function startValue(field, own) {
	if (own !== undefined && own !== null && own !== '') {
		return String(own)
	}
	return emptyOrPreset(field)
}

/**
 * The value a field starts with without the visitor's own detail: the empty
 * value its type needs, else its preset, else ''.
 *
 * @param {object} field The rendered field.
 * @return {string|Array|object} The value.
 */
function emptyOrPreset(field) {
	if (Object.hasOwn(TYPED_START_VALUES, field.type)) {
		return TYPED_START_VALUES[field.type]()
	}
	if (field.preset !== undefined && field.preset !== null) {
		return String(field.preset)
	}
	return ''
}

/**
 * Submit the answers for a reference.
 *
 * A 400 carries the per-field errors and is an answer, not a fault. Anything
 * else that is not a success is thrown, so the block can say the request was
 * not sent rather than pretend it was.
 *
 * @param {IntakeConnection} conn The connection.
 * @param {object} submission What is sent.
 * @param {string} submission.route The binding route.
 * @param {object} submission.answers The answers, keyed by field name.
 * @param {string[]} [submission.statements] The keys of the statements ticked.
 * @param {Record<string, string>} [submission.verifiedEmails] The proof of each verified e-mail address, by address.
 * @param {{nonce: string, solution: string, expiresAt: number, signature: string}|null} [submission.proof] The solved challenge, when the form carries one.
 * @param {string} [submission.idempotencyKey] The key of this filled-in form, the same on every retry.
 * @return {Promise<{reference: string, confirmationText: string, errors: object, moments?: object, unavailable?: object}>} The outcome.
 * @throws {Error} With `status` and `code` (the `OF-xxxx` the failure was logged under) when it was not sent.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-case-is-created-in-the-request-and-the-citizen-gets-its-reference-at-once-req-pifo-005
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-the-case-is-created-in-the-request-and-the-citizen-gets-its-reference-at-once-req-pifo-005
 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-a-failed-submit-is-reported-and-can-be-sent-again-req-fgv-003
 */
export async function submitIntake(conn, submission) {
	const response = await postIntake(conn, {
		path: '/intake/submit',
		body: submissionBody(submission, conn.portal),
		idempotencyKey: submission.idempotencyKey,
	})
	const parsed = await response.json().catch(() => ({}))

	return declinedOutcome(response, parsed) || acceptedOutcome(response, parsed)
}

/**
 * The outcome of a submit the portal declined as an answer, or null.
 *
 * @param {Response} response The answer.
 * @param {object|null} parsed The answer's body.
 * @return {object|null} The outcome, or null when the portal did not decline it.
 */
function declinedOutcome(response, parsed) {
	// 400: the portal's own checks. 422: the destination refused an answer
	// (decision 179); nothing was stored and the answers stay in the form.
	if (response.status === 400 || response.status === 422) {
		return { reference: '', confirmationText: '', errors: parsed?.errors || {} }
	}

	return response.status === 409 ? unavailableOutcome(parsed) : null
}

/**
 * The outcome of a submit the form closed on, or null.
 *
 * @param {object|null} parsed The answer's body.
 * @return {object|null} The outcome, or null when the form is still open.
 */
function unavailableOutcome(parsed) {
	// 409: the form closed, filled up or went into maintenance after it was
	// opened (REQ-FGV-001); nothing was stored and the answers stay.
	if (!parsed?.unavailable) {
		return null
	}
	return {
		reference: '',
		confirmationText: '',
		errors: {},
		unavailable: parsed.unavailable,
	}
}

/**
 * The outcome of a submit the portal accepted, or the failure thrown.
 *
 * @param {Response} response The answer.
 * @param {object|null} parsed The answer's body.
 * @return {object} The outcome.
 * @throws {Error} When it was not sent.
 */
function acceptedOutcome(response, parsed) {
	if (!response.ok || !parsed?.reference) {
		throw intakeError(
			'intake submit',
			response,
			typeof parsed?.code === 'string' ? parsed.code : '',
		)
	}
	return submittedOutcome(parsed)
}

/**
 * The body of a submission: the route and answers, and the verified e-mail
 * addresses and ticked statements when there are any.
 *
 * @param {{route: string, answers: object, statements?: string[], verifiedEmails?: Record<string, string>, proof?: {nonce: string, solution: string, expiresAt: number, signature: string}|null}} submission What is sent.
 * @param {string} [portal] The portal slug, or ''.
 * @return {object} The body.
 */
function submissionBody(submission, portal) {
	const { route, answers, statements = [] } = submission
	const body = { route, answers: answers || {} }
	// The solved challenge the form was issued with, checked by the submit route.
	if (isSolvedProof(submission.proof)) {
		Object.assign(body, submission.proof)
	}
	withVerifiedEmails(body, submission.verifiedEmails)
	// The applicant a desk employee fills the form in for (resident-identity-in-forms T06).
	withApplicant(body, submission.onBehalf)
	withPortal(body, portal)
	return withStatements(body, statements)
}

/**
 * The body with the applicant a desk employee names, when there is one.
 *
 * @param {object} body The body.
 * @param {{kind: string, value: string}|null|undefined} onBehalf What the employee entered.
 */
function withApplicant(body, onBehalf) {
	const applicant = applicantOf(onBehalf ?? null)
	if (applicant !== null) {
		body.onBehalf = applicant
	}
}

/**
 * The body with the verified e-mail addresses, when there are any.
 *
 * @param {object} body The body.
 * @param {Record<string, string>|undefined} verifiedEmails The proof of each address.
 */
function withVerifiedEmails(body, verifiedEmails) {
	if (verifiedEmails && Object.keys(verifiedEmails).length > 0) {
		body.verifiedEmails = verifiedEmails
	}
}

/**
 * The body with the ticked statements, when there are any.
 *
 * @param {object} body The body.
 * @param {string[]} statements The keys of the statements ticked.
 * @return {object} The same body.
 */
function withStatements(body, statements) {
	if (Array.isArray(statements) && statements.length > 0) {
		body.statements = statements
	}
	return body
}

/**
 * Whether a challenge proof is one the form was issued and solved.
 *
 * @param {object|null} proof The proof, or null.
 * @return {boolean} True when it carries a nonce.
 */
function isSolvedProof(proof) {
	return Boolean(proof) && typeof proof.nonce === 'string' && proof.nonce !== ''
}

/**
 * The applicant a desk employee names, as the submit route reads it, or null.
 *
 * @param {{kind: string, value: string}|null} onBehalf What the employee entered.
 * @return {{kind: string, value: string}|null} The applicant, or null for none.
 */
function applicantOf(onBehalf) {
	if (
		!onBehalf
		|| typeof onBehalf.kind !== 'string'
		|| typeof onBehalf.value !== 'string'
	) {
		return null
	}
	return { kind: onBehalf.kind, value: onBehalf.value }
}

/**
 * The case a submission became, `{app, collection, id}`, or null when the
 * answer names none in full.
 *
 * @param {object|null} link The answer's `caseLink`.
 * @return {{app: string, collection: string, id: string}|null}
 * @spec openspec/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-opens-the-case-the-submission-became-req-fci-004
 */
export function caseLinkOf(link) {
	const parts = ['app', 'collection', 'id'].map((key) =>
		typeof link?.[key] === 'string' ? link[key].trim() : '',
	)
	if (parts.includes('')) {
		return null
	}
	const [app, collection, id] = parts
	return { app, collection, id }
}

/**
 * The outcome of an accepted submission.
 *
 * @param {object} parsed The answer's body.
 * @return {{reference: string, confirmationText: string, confirmation: object|null, mailedTo: string, caseLink: object|null, waiting: string, moments: object, errors: object}} The outcome.
 */
function submittedOutcome(parsed) {
	return {
		reference: String(parsed.reference),
		confirmationText: String(parsed.confirmationText || ''),
		confirmation: parsed.confirmation || null,
		mailedTo: String(parsed.mailedTo || ''),
		// The case it became, in the resident's own collections (REQ-FCI-006).
		caseLink: caseLinkOf(parsed.caseLink),
		// A request that waits for its co-signer (resident-identity-in-forms REQ-RIF-003).
		waiting: cosignWaiting(parsed),
		moments: momentsOf(parsed),
		errors: {},
	}
}

/**
 * The moments an accepted submission reports.
 *
 * @param {object} parsed The answer's body.
 * @return {{receivedAt: string, termStartsAt: string, deadline: string, receivedOutsideWorkingHours: boolean}} The moments.
 */
function momentsOf(parsed) {
	return {
		receivedAt: String(parsed.receivedAt || ''),
		termStartsAt: String(parsed.termStartsAt || ''),
		deadline: String(parsed.deadline || ''),
		// Stamped on the case at create; the confirmation explains a later start from it.
		receivedOutsideWorkingHours: parsed.receivedOutsideWorkingHours === true,
	}
}

/**
 * The state behind a reference, or null when there is none.
 *
 * The resident's bearer goes along when the connection carries one: the
 * status route answers only to a session, and reads the payment of the
 * resident's own request (intake-pay-on-submit REQ-IPS-005).
 *
 * @param {IntakeConnection} conn The connection (`base`, `portal`, `token`, `fetchImpl`).
 * @param {string} reference The reference the visitor was given.
 * @return {Promise<object|null>} The status, or null.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-case-is-created-in-the-request-and-the-citizen-gets-its-reference-at-once-req-pifo-005
 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t05
 */
export async function lookUpStatus(conn, reference) {
	const trimmed = String(reference || '').trim()
	if (trimmed === '') {
		return null
	}

	const response = await fetcher(conn.fetchImpl)(
		intakeUrl(conn.base, '/intake/status', {
			reference: trimmed,
			portal: conn.portal,
		}),
		{
			headers: headersFor(conn.token || ''),
		},
	)
	if (!response.ok) {
		return null
	}

	return response.json()
}

/**
 * A due date as a Dutch reader writes it, or '' when it is not a date.
 *
 * @param {string|undefined} value An ISO 8601 moment.
 * @return {string} Such as "2 november 2026".
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-woo-request-form-submits-into-the-dossiq-woo-case
 */
function readableDate(value) {
	const moment = new Date(String(value || ''))
	if (!value || Number.isNaN(moment.getTime())) {
		return ''
	}

	return new Intl.DateTimeFormat('nl-NL', {
		day: 'numeric',
		month: 'long',
		year: 'numeric',
		timeZone: 'Europe/Amsterdam',
	}).format(moment)
}

/**
 * The view of a Woo request whose statutory term runs: registered, with the
 * receiving app's reference and the date it armed; null otherwise, and
 * never without that date.
 *
 * @param {object} status The status.
 * @param {string} reference The request's reference.
 * @return {{tone: string, sentence: string}|null} The view, or null.
 */
function termView(status, reference) {
	const dueDate = status.state === 'registered' ? readableDate(status.dueAt) : ''
	if (!dueDate || !status.externalReference) {
		return null
	}
	return {
		tone: 'success',
		sentence: `Uw verzoek ${reference} is ontvangen onder kenmerk ${status.externalReference}. U krijgt uiterlijk ${dueDate} een besluit.`,
	}
}

/**
 * The view of a request by its state; any other state reads as queued.
 */
const STATE_VIEWS = {
	registered: (reference) => ({
		tone: 'success',
		sentence: `Uw aanvraag ${reference} is geregistreerd. U vindt de zaak terug in uw eigen omgeving.`,
	}),
	failed: (reference) => ({
		tone: 'error',
		sentence: `Uw aanvraag ${reference} is nog niet geregistreerd. Neem contact met ons op en noem uw kenmerk ${reference}.`,
	}),
	'awaiting-cosign': (reference, status) => ({
		tone: 'info',
		sentence: `Uw aanvraag ${reference} is ontvangen. ${cosignWaiting(status)}`,
	}),
	'not-cosigned': (reference) => ({
		tone: 'error',
		sentence: `Uw aanvraag ${reference} is niet mede-ondertekend en daarom niet verstuurd.`,
	}),
	queued: (reference) => ({
		tone: 'info',
		sentence: `Uw aanvraag ${reference} is ontvangen en wordt verwerkt. Kijk later nog eens met hetzelfde kenmerk.`,
	}),
}

/**
 * The sentence a status reads as, and its tone.
 *
 * A queued request never claims a case: the case does not exist yet. A failed
 * create says so and names what to do, because a silent failure is the one
 * thing the reference page exists to prevent.
 *
 * @param {object|null} status The status, or null when none was found.
 * @return {{tone: string, sentence: string}} The view.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-case-is-created-in-the-request-and-the-citizen-gets-its-reference-at-once-req-pifo-005
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-woo-request-form-submits-into-the-dossiq-woo-case
 */
export function statusView(status) {
	if (!status) {
		return {
			tone: 'error',
			sentence:
				'We kunnen geen aanvraag vinden met dit kenmerk. Controleer het kenmerk en probeer het opnieuw.',
		}
	}

	const reference = String(status.reference || '')
	const term = termView(status, reference)
	if (term !== null) {
		return term
	}

	const view = Object.hasOwn(STATE_VIEWS, status.state)
		? STATE_VIEWS[status.state]
		: STATE_VIEWS.queued
	return view(reference, status)
}

/**
 * Street and town for a postcode and house number, from the portal's address
 * route. A miss, a refusal and a network failure all answer null, so the form
 * falls back to typing (data-lookups-and-checks-in-forms REQ-DIF-001).
 *
 * The resident's bearer goes along when there is one: the route sits behind
 * the portal session gate, so a lookup without it is refused with 401 and the
 * form never fills in the street and town.
 *
 * @param {IntakeConnection} conn The connection (`base`, `token`, `fetchImpl`).
 * @param {object} block The address block (`postcode`, `number`, `letter`, `addition`).
 * @return {Promise<{street: string, town: string}|null>} The address, or null.
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t01
 */
export async function lookupAddress(conn, block) {
	try {
		const response = await fetcher(conn.fetchImpl)(addressUrl(conn, block), {
			headers: headersFor(conn.token || ''),
		})
		if (!response.ok) {
			return null
		}
		return foundAddress(await response.json())
	} catch {
		return null
	}
}

/**
 * The address route's address for one address block.
 *
 * @param {IntakeConnection} conn The connection (`base`).
 * @param {object} block The address block (`postcode`, `number`, `letter`, `addition`).
 * @return {string} The address.
 */
function addressUrl(conn, block) {
	return intakeUrl(conn.base, '/intake/address', {
		postcode: block.postcode,
		number: block.number,
		letter: block.letter,
		addition: block.addition,
	})
}

/**
 * The street and town an address answer names, or null without both.
 *
 * @param {object|null} body The answer.
 * @return {{street: string, town: string}|null} The address.
 */
function foundAddress(body) {
	return body && body.street && body.town
		? { street: String(body.street), town: String(body.town) }
		: null
}

/**
 * The resident's partner and children from the BRP, with the bearer. `null`
 * when nothing can be offered (no DigiD session, or the register is down), so
 * the form says so and does not pretend there is nobody.
 *
 * @param {IntakeConnection} conn The connection (`base`, `token`, `fetchImpl`).
 * @param {boolean} sameAddressOnly Keep only people at the resident's address.
 * @return {Promise<Array<{ref: string, name: string, relation: string, birthYear: string}>|null>} The people, or null.
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
 */
export async function fetchFamily(conn, sameAddressOnly) {
	const answer = await fetchFamilyAnswer(conn, sameAddressOnly)
	return answer === null ? null : answer.members
}

/**
 * The family answer whole: the people and, when the list is the people at
 * the resident's address, that address's street and number ("Lindelaan 14",
 * '' when the register cannot say) for the line FormFamilyMembers draws
 * above the cards. `null` exactly when {@link fetchFamily} answers null.
 *
 * @param {IntakeConnection} conn The connection (`base`, `token`, `fetchImpl`).
 * @param {boolean} sameAddressOnly Keep only people at the resident's address.
 * @return {Promise<{members: Array<{ref: string, name: string, relation: string, birthYear: string}>, address: string}|null>} The answer, or null.
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
 */
export async function fetchFamilyAnswer(conn, sameAddressOnly) {
	try {
		const response = await fetcher(conn.fetchImpl)(
			intakeUrl(conn.base, '/intake/family', {
				sameAddressOnly: sameAddressOnly ? '1' : '0',
			}),
			{ headers: headersFor(conn.token) },
		)
		if (!response.ok) {
			return null
		}
		return familyOf(await response.json())
	} catch {
		return null
	}
}

/**
 * The family answer in a response body.
 *
 * @param {object|null} body The parsed response.
 * @return {{members: Array<object>, address: string}|null} The answer, or null without members.
 */
function familyOf(body) {
	if (!Array.isArray(body?.members)) {
		return null
	}
	return {
		members: body.members,
		address: typeof body.address === 'string' ? body.address.trim() : '',
	}
}

/**
 * Ask the server to decide a step: the rule engine runs there, and the answer
 * is the outcome, the field it fills and the step it opens. A 503 is the engine
 * being down, which the form shows with "Opnieuw proberen" and keeps its answers.
 *
 * @param {IntakeConnection} conn The connection.
 * @param {{route: string, step: string, answers: object}} ask The binding route of the form, the id of the step that decides and the answers so far.
 * @return {Promise<{outcome: string, output: string, nextStep: string}>} The decision.
 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md#t06
 */
export async function decideStep(conn, { route, step, answers }) {
	const response = await postIntake(conn, {
		path: '/intake/decide',
		body: withPortal({ route, step, answers: answers || {} }, conn.portal),
	})
	const parsed = await response.json().catch(() => ({}))
	if (!response.ok) {
		throw intakeError('intake decide', response)
	}

	return decisionOf(parsed)
}

/**
 * Run one fetch a step declares, on the server: integriq asks the connection
 * and the answer is the fields it fills and its check line. A refusal or a
 * connection that is down throws, so the form shows that it cannot fetch now.
 *
 * @param {object} conn The intake connection.
 * @param {object} ask The fetch to run.
 * @param {string} ask.route The form page.
 * @param {string} ask.step The step that declares the fetch.
 * @param {string} ask.fetch The fetch's id.
 * @param {object} ask.answers The answers so far.
 * @return {Promise<{values: object, check: string}>} What the fetch filled in.
 *
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t05
 */
export async function fetchStep(conn, { route, step, fetch, answers }) {
	const response = await postIntake(conn, {
		path: '/intake/fetch',
		body: withPortal(
			{ route, step, fetch, answers: answers || {} },
			conn.portal,
		),
	})
	const parsed = await response.json().catch(() => ({}))
	if (!response.ok) {
		throw intakeError('intake fetch', response)
	}

	return fetchedStep(parsed)
}

/**
 * What a step fetch filled in.
 *
 * @param {object} parsed The fetch answer.
 * @return {{values: object, check: string}} The values and the check line.
 */
function fetchedStep(parsed) {
	return {
		values:
			parsed.values && typeof parsed.values === 'object' ? parsed.values : {},
		check: typeof parsed.check === 'string' ? parsed.check : '',
	}
}

/**
 * A decision as the form reads it.
 *
 * @param {object} parsed The decide answer.
 * @return {{outcome: string, output: string, nextStep: string}} The decision.
 */
function decisionOf(parsed) {
	return {
		outcome: String(parsed.outcome || ''),
		output: String(parsed.output || ''),
		nextStep: String(parsed.nextStep || ''),
	}
}

/**
 * What the pay route is asked: the reference, and the page to return to when given.
 *
 * @param {string} reference The submission's reference.
 * @param {string} returnRoute The site route of the page the form is on, or ''.
 * @return {{reference: string, returnRoute?: string}} The ask.
 */
function payAsk(reference, returnRoute) {
	const asked = { reference }
	if (typeof returnRoute === 'string' && returnRoute !== '') {
		asked.returnRoute = returnRoute
	}
	return asked
}

/**
 * Ask the portal for the checkout of a submitted request's fee. The amount is
 * the case type's: no amount is sent, only the reference and the site page the
 * resident pays from, so the payment brings them back to that page.
 *
 * @param {IntakeConnection} conn The connection.
 * @param {string} reference The submission's reference.
 * @param {string} returnRoute The site route of the page the form is on, or ''.
 * @return {Promise<{ok: boolean, checkoutUrl: string, status: number}>} The checkout, or why not.
 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t06
 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t02
 */
export async function payIntake(conn, reference, returnRoute = '') {
	const asked = payAsk(reference, returnRoute)
	try {
		const response = await postIntake(conn, {
			path: '/intake/pay',
			body: withPortal(asked, conn.portal),
		})
		return checkoutOf(response, await response.json().catch(() => ({})))
	} catch {
		return { ok: false, checkoutUrl: '', status: 0 }
	}
}

/**
 * The checkout an answer to the pay route names.
 *
 * @param {Response} response The answer.
 * @param {object|null} body The answer's body.
 * @return {{ok: boolean, checkoutUrl: string, status: number}} The checkout.
 */
function checkoutOf(response, body) {
	const url = typeof body?.checkoutUrl === 'string' ? body.checkoutUrl : ''
	return {
		ok: response.ok && url !== '',
		checkoutUrl: url,
		status: response.status,
	}
}

/**
 * Ask for a code to be sent to an address the form wants verified
 * (resident-identity-in-forms). A refusal is an answer: `error` names why.
 *
 * @param {IntakeConnection} conn The connection.
 * @param {{route: string, email: string}} ask The binding route of the form and the address.
 * @return {Promise<{ok: boolean, error: string, resendAfter: number}>} The outcome.
 *
 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#t03
 */
export async function requestEmailCode(conn, { route, email }) {
	try {
		const response = await postIntake(conn, {
			path: '/intake/email-code',
			body: withPortal({ route, email }, conn.portal),
		})
		const parsed = await response.json().catch(() => ({}))
		return codeRequestOutcome(response, parsed)
	} catch {
		return { ok: false, error: 'failed', resendAfter: 60 }
	}
}

/**
 * The waiting line of a request that waits for its co-signer, or '' for any
 * other request: "Wacht op mede-ondertekening door {naam}" and the deadline.
 *
 * @param {{state?: string, cosign?: {name?: string, deadline?: string}}|null} answer The submit or status answer.
 * @return {string} The sentence.
 *
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */
export function cosignWaiting(answer) {
	if (answer?.state !== 'awaiting-cosign') {
		return ''
	}
	const name = String(answer.cosign?.name || '').trim()
	const day = readableDate(answer.cosign?.deadline)
	const waits = name
		? `Wacht op mede-ondertekening door ${name}.`
		: 'Wacht op mede-ondertekening.'
	return day ? `${waits} Dit kan tot ${day}.` : waits
}

/**
 * What a code request answered: sent, or refused with its reason, and when
 * the resident may ask again.
 *
 * @param {{ok: boolean}} response The response.
 * @param {object} parsed Its body, `{}` when it was not JSON.
 * @return {{ok: boolean, error: string, resendAfter: number}} The outcome.
 */
function codeRequestOutcome(response, parsed) {
	return {
		ok: response.ok === true,
		error: response.ok ? '' : String(parsed?.error || 'failed'),
		resendAfter: Number(parsed?.resendAfter) || 60,
	}
}

/**
 * Check the code the resident typed. A right code answers the proof the form
 * sends along with its answers.
 *
 * @param {IntakeConnection} conn The connection.
 * @param {{route: string, email: string, code: string}} ask The binding route of the form, the address and the code.
 * @return {Promise<{ok: boolean, error: string, proof: string}>} The outcome.
 *
 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#t03
 */
export async function checkEmailCode(conn, { route, email, code }) {
	try {
		const response = await postIntake(conn, {
			path: '/intake/email-code/check',
			body: withPortal({ route, email, code }, conn.portal),
		})
		const parsed = await response.json().catch(() => ({}))
		return codeCheckOutcome(response, parsed)
	} catch {
		return { ok: false, error: 'failed', proof: '' }
	}
}

/**
 * What a code check answered: the proof for a right code, else why not.
 *
 * @param {{ok: boolean}} response The response.
 * @param {object} parsed Its body, `{}` when it was not JSON.
 * @return {{ok: boolean, error: string, proof: string}} The outcome.
 */
function codeCheckOutcome(response, parsed) {
	if (carriesProof(response, parsed)) {
		return { ok: true, error: '', proof: parsed.proof }
	}
	return { ok: false, error: String(parsed?.error || 'failed'), proof: '' }
}

/**
 * Whether a code check answered a proof: an ok answer with a non-empty one.
 *
 * @param {{ok: boolean}} response The response.
 * @param {object} parsed Its body.
 * @return {boolean}
 */
function carriesProof(response, parsed) {
	return (
		Boolean(response.ok)
		&& typeof parsed?.proof === 'string'
		&& parsed.proof !== ''
	)
}

/**
 * The outcome of an applicant look-up.
 *
 * @param {Response} response The answer.
 * @param {object|null} parsed The answer's body.
 * @return {{ok: boolean, error: string, applicant: object|null, available: boolean, prefill: object, reason: string}} The outcome.
 */
function applicantOutcome(response, parsed) {
	const ok = response.ok === true
	return {
		ok,
		error: ok ? '' : String(parsed?.error || 'failed'),
		applicant: ok ? parsed?.applicant || null : null,
		...applicantExtras(parsed),
	}
}

/**
 * What an applicant look-up answers besides the applicant.
 *
 * @param {object|null} parsed The answer's body.
 * @return {{available: boolean, prefill: object, reason: string}} The extras.
 */
function applicantExtras(parsed) {
	return {
		available: parsed?.available === true,
		prefill: objectOrEmpty(parsed?.prefill),
		reason: String(parsed?.reason || ''),
	}
}

/**
 * A value when it is an object, else an empty one.
 *
 * @param {unknown} value The value.
 * @return {object} The object.
 */
function objectOrEmpty(value) {
	return value && typeof value === 'object' ? value : {}
}

/**
 * Look up the applicant a desk employee fills the form in for: the BRP for a
 * BSN, the KvK for a KvK number, nothing for a name. The server writes the
 * audit line.
 *
 * @param {IntakeConnection} conn The connection, with the desk session's bearer.
 * @param {{route: string, kind: string, value: string}} ask The form, the kind and the number or name.
 * @return {Promise<{ok: boolean, error: string, applicant: object|null, available: boolean, prefill: object, reason: string}>} The outcome.
 *
 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T06
 */
export async function lookUpApplicant(conn, { route, kind, value }) {
	try {
		const response = await postIntake(conn, {
			path: '/intake/on-behalf',
			body: withPortal({ route, kind, value }, conn.portal),
		})
		return applicantOutcome(response, await response.json().catch(() => ({})))
	} catch {
		return {
			ok: false,
			error: 'failed',
			applicant: null,
			available: false,
			prefill: {},
			reason: '',
		}
	}
}

/**
 * Where "Inloggen met werkaccount" starts: the desk sign-in for this form,
 * coming back to the page the employee is on.
 *
 * @param {string} base The portal API base.
 * @param {{portal: string, route: string, returnTo: string}} where The portal, the form and the page to come back to.
 * @return {string} The address.
 *
 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T06
 */
export function deskSignInUrl(base, { portal, route, returnTo }) {
	return intakeUrl(base, '/session/desk', { portal, route, returnTo })
}

/**
 * Solve the challenge a form was issued with, as the submit route checks it
 * (PortalChallengeService::accepts()): the nonce, its expiry and signature
 * travel back unchanged with the solution.
 *
 * @param {{nonce: string, difficulty: number, expiresAt: number, signature: string}|null|undefined} challenge The issued challenge.
 * @param {SubtleCrypto} [subtle] The browser's digest.
 * @return {Promise<{nonce: string, solution: string, expiresAt: number, signature: string}|null>} The proof, or null without a challenge.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-bound-form-can-be-filled-in-on-a-site-page-req-icq-004
 */
export async function challengeProof(challenge, subtle = globalThis.crypto?.subtle) {
	if (!challenge?.nonce) {
		return null
	}

	return {
		nonce: String(challenge.nonce),
		solution: await solveChallenge(
			String(challenge.nonce),
			Number(challenge.difficulty) || 0,
			subtle,
		),
		...signedPart(challenge),
	}
}

/**
 * The expiry and signature of an issued challenge, as sent back.
 *
 * @param {{expiresAt: number, signature: string}} challenge The issued challenge.
 * @return {{expiresAt: number, signature: string}} The two.
 */
function signedPart(challenge) {
	return {
		expiresAt: Number(challenge.expiresAt) || 0,
		signature: String(challenge.signature || ''),
	}
}
