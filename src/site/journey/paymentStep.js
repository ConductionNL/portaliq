/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The `payment` step of an intake journey on the portal site (ADR-085
 * Decision 8, shillinq leges-at-intake 2.2). The resident's browser never
 * calls the provider: the step goes through the portal's own row-action
 * forward for the object an earlier step wrote, which proves the row, checks
 * the action and signs the subject assertion (decision 7 Dec 2026 10:36:31Z,
 * option (b)). The amount is never sent: the provider reads it from the fee
 * schedule.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
 */

import { withPagePortal } from '../../shared/pagePortal.js'
import { feeAmount } from '../components/forms/payment.js'
import { fetchAnswer } from '../lib/residentActions.js'

/** The outcomes a payment step may end in (nextcloud-vue journeyPaymentRenderers). */
export const PAYMENT_OUTCOMES = Object.freeze([
	'noFee',
	'complete',
	'blocked',
	'unpriced',
])

/** The row action a step asks when it names none. */
export const DEFAULT_PAYMENT_ACTION = 'journeyPaymentStep'

/** The providers whose payment steps this bundle renders (its own module, so the entry stays small). */
export { PORTAL_PAYMENT_PROVIDERS } from './paymentProviders.js'

/** Payment states in which the fee counts as paid. */
const PAID_STATES = ['authorized', 'captured', 'paid']

/** A path segment the forward accepts: an id, a slug or a uuid. */
const SEGMENT = /^[A-Za-z0-9_.:-]{1,128}$/

/**
 * The words of the step, in the site's Dutch (as the intake form's words).
 */
export const PAYMENT_STEP_WORDS = Object.freeze({
	lookingUp: 'De kosten worden opgezocht…',
	noFee: 'Voor deze aanvraag betaalt u geen kosten.',
	unpriced:
		'Voor deze aanvraag gelden kosten, maar het bedrag is nog niet bekend. U betaalt nu niets.',
	amount: 'Kosten: {amount}',
	paid: 'De kosten zijn betaald.',
	blocked:
		'Betaal de kosten onder Betalingen in uw omgeving. Kijk daarna hier opnieuw.',
	later: 'U kunt de kosten later betalen. De betaallink krijgt u bij uw ontvangstbevestiging.',
	checkAgain: 'Opnieuw kijken',
	unclear:
		'De kosten kunnen niet worden opgezocht: het is niet duidelijk om welke aanvraag het gaat.',
	failed: 'De kosten konden niet worden opgezocht. Probeer het later opnieuw.',
	tryAgain: 'Opnieuw proberen',
})

/**
 * The row the step asks about and the action it asks, or null when the step
 * or the subject does not name them plainly.
 *
 * @param {object|null} step    The journey step (`provider`, optional `action`, `collection`).
 * @param {object|null} subject The object an earlier step wrote (`id`, `register`, `schema`).
 * @return {{register: string, schema: string, id: string, action: string, collection: string}|null} The target.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
 */
export function paymentStepTarget(step, subject) {
	const target = {
		register: plain(subject?.register),
		schema: plain(subject?.schema),
		id: plain(subject?.id),
		action: textOr(step?.action, DEFAULT_PAYMENT_ACTION),
		collection: textOr(step?.collection, ''),
		// The provider attaches the action to the subject's collection, so the
		// forward finds it as an attached action of that app (REQ-WJE-004).
		actionApp: textOr(step?.provider, ''),
	}
	const segments = [
		target.register,
		target.schema,
		target.id,
		target.action,
		target.actionApp,
	]
	if (!segments.every((segment) => SEGMENT.test(segment))) {
		return null
	}
	if (target.collection !== '' && !SEGMENT.test(target.collection)) {
		return null
	}
	return target
}

/**
 * @param {*} value Any value.
 * @return {string} It as text, '' when null or undefined.
 */
function plain(value) {
	return String(value ?? '')
}

/**
 * @param {*} value Any value.
 * @param {string} fallback Used when the value is falsy.
 * @return {string} The value as text, or the fallback.
 */
function textOr(value, fallback) {
	return String(value || fallback)
}

/**
 * The forward request of a step: its address and its body. The body names the
 * run and the request the run recorded before (so a resumed run reuses it),
 * and nothing else: no amount, no subject reference.
 *
 * @param {string} authBase The portal API base (`.../portal/api`).
 * @param {{register: string, schema: string, id: string, action: string, collection: string}} target The target.
 * @param {{runId?: string|null, previous?: {requestId?: string|null}|null}} run The run.
 * @return {{url: string, body: object}} The request.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
 */
export function paymentStepRequest(authBase, target, run = {}) {
	const path = [target.register, target.schema, target.id]
		.map(encodeURIComponent)
		.join('/')
	const params = [`actionApp=${encodeURIComponent(target.actionApp)}`]
	if (target.collection) {
		params.push(`collection=${encodeURIComponent(target.collection)}`)
	}
	const query = `?${params.join('&')}`
	const body = {}
	if (run.runId) {
		body.runId = String(run.runId)
	}
	if (run.previous?.requestId) {
		body.requestId = String(run.previous.requestId)
	}
	return {
		url: `${authBase}/collections/${path}/actions/${encodeURIComponent(target.action)}${query}`,
		body,
	}
}

/**
 * The step's outcome from the forward's answer, or null when the answer is no
 * outcome (a refusal, a failure, or an outcome outside the four).
 *
 * @param {{ok: boolean, body: object}} answer The forward's answer.
 * @return {{outcome: string, requestId: string|null}|null} The outcome.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
 */
export function paymentOutcomeOf(answer) {
	const outcome = answer?.body?.outcome
	if (answer?.ok !== true || !PAYMENT_OUTCOMES.includes(outcome)) {
		return null
	}
	const requestId = answer.body.requestId
	return { outcome, requestId: requestId ? String(requestId) : null }
}

/**
 * Ask the portal for the step's outcome. Never throws: a network failure is
 * `{ok: false, status: 0}`.
 *
 * @param {object}       input          The question.
 * @param {string}       input.authBase The portal API base.
 * @param {string}       input.token    The portal bearer.
 * @param {object}       input.target   From `paymentStepTarget`.
 * @param {object}       [input.run]    `{runId, previous}`.
 * @param {typeof fetch} fetchImpl      `fetch`, replaceable in tests.
 * @return {Promise<{ok: boolean, status: number, body: object}>} The answer.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
 */
export async function askPaymentStep(input, fetchImpl = fetch) {
	const { url, body } = paymentStepRequest(
		input.authBase,
		input.target,
		input.run || {},
	)
	const headers = {
		'Content-Type': 'application/json',
		Accept: 'application/json',
	}
	if (input.token) {
		headers.Authorization = `Bearer ${input.token}`
	}
	withPagePortal(headers)
	return fetchAnswer(
		url,
		{ method: 'POST', headers, body: JSON.stringify(body) },
		fetchImpl,
	)
}

/**
 * The fee of a payment request in the reader's notation, empty without one.
 *
 * @param {object|null} request The request the answer names.
 * @param {string} locale The reader's language.
 * @return {string} The amount.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
 */
function requestAmount(request, locale) {
	if (!request) {
		return ''
	}
	return feeAmount(
		{ amount: String(request.amount ?? ''), currency: request.currency },
		locale,
	)
}

const SILENT_OUTCOMES = ['noFee', 'unpriced']

/**
 * What the step shows for an answered outcome: which sentence, the amount,
 * and whether the resident may check again.
 *
 * @param {{outcome: string, request?: object|null}} body The forward's answer body.
 * @param {string} locale The reader's language.
 * @return {{key: string, amount: string, description: string, again: boolean}} The view.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-journeys-payment-step-is-answered-through-the-portals-own-forward-req-ips-008
 */
export function paymentStepView(body, locale = 'nl') {
	const request = body?.request || null
	if (SILENT_OUTCOMES.includes(body?.outcome)) {
		return { key: body.outcome, amount: '', description: '', again: false }
	}
	const { key, again } = stateOf(body?.outcome, request)
	return {
		key,
		amount: requestAmount(request, locale),
		description: descriptionOf(request),
		again,
	}
}

/**
 * @param {string} outcome The forward's outcome.
 * @param {object|null} request The recorded request.
 * @return {{key: string, again: boolean}} Which sentence, and whether to offer a re-check.
 */
function stateOf(outcome, request) {
	if (request && PAID_STATES.includes(request.state)) {
		return { key: 'paid', again: false }
	}
	return outcome === 'blocked'
		? { key: 'blocked', again: true }
		: { key: 'later', again: false }
}

/**
 * @param {object|null} request The recorded request.
 * @return {string} Its description, or ''.
 */
function descriptionOf(request) {
	return request?.description ? String(request.description) : ''
}
