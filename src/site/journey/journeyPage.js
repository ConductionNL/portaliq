/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A portal page that runs a published journey (leges-step-in-the-portal-journey
 * task 4). nextcloud-vue's CnJourney speaks OpenRegister's journey-run API
 * through its run store; a resident holds a portal bearer, not a Nextcloud
 * session, so the store is pointed at the portal's own proxy
 * (`/portal/api/journeys/{id}/runs/answer|save|resume`) and cnFetch carries the
 * bearer while the page is on screen. The browser never calls OpenRegister.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */

import { withPagePortal } from '../../shared/pagePortal.js'

/** A journey id the proxy accepts: a uuid or a slug, one path segment. */
const JOURNEY_ID = /^[A-Za-z0-9_.:-]{1,128}$/

/**
 * The words of the page, in the site's Dutch (as the intake form's words).
 */
export const JOURNEY_PAGE_WORDS = Object.freeze({
	loading: 'De aanvraag wordt geladen…',
	missing: 'Deze aanvraag bestaat niet of is niet meer beschikbaar.',
	signIn: 'Log in om deze aanvraag te doen.',
	failed: 'De aanvraag kan nu niet worden geladen. Probeer het later opnieuw.',
	tryAgain: 'Opnieuw proberen',
	submit: 'Versturen',
	sent: 'Uw aanvraag is verstuurd.',
})

/**
 * The journey a page runs: `page.journey` of the menu entry, or none.
 *
 * @param {object|null} entry The menu entry on screen.
 * @return {string} The journey id; '' when the entry names none plainly.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */
export function journeyIdOf(entry) {
	const id = String(entry?.page?.journey ?? '').trim()
	return JOURNEY_ID.test(id) ? id : ''
}

/**
 * The run API base CnJourney's store is given: the portal's proxy.
 *
 * @param {string} authBase The portal api base (`…/portal/api`).
 * @param {string} journeyId The journey.
 * @return {string} The base; the store appends `/answer`, `/save` and `/resume`.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */
export function journeyRunEndpoint(authBase, journeyId) {
	return `${String(authBase || '').replace(/\/$/, '')}/journeys/${encodeURIComponent(journeyId)}/runs`
}

/**
 * The cnFetch transport while a journey is on screen: the portal's own
 * origin, the portal bearer, no Nextcloud request token.
 *
 * @param {() => (string|null)} readToken Reads the current portal bearer.
 * @return {{host: string, baseUrl: string, credential: () => string}} The transport for `configureCnFetch`.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */
export function portalJourneyTransport(readToken) {
	return {
		host: 'public',
		baseUrl: '',
		credential: () => {
			try {
				return readToken() || ''
			} catch {
				return ''
			}
		},
	}
}

/**
 * Read the published journey through the proxy.
 *
 * Only a 2xx answer with a journey that has steps is a journey; 401 asks the
 * resident to sign in, 403 and 404 say the journey is not there for them, and
 * anything else is a failure the resident can retry.
 *
 * @param {{authBase: string, journeyId: string, token: (string|null)}} request What to read.
 * @param {typeof fetch} [fetchImpl] The fetch to use.
 * @return {Promise<{state: string, journey: (object|null)}>} `state` is `ready`, `signIn`, `missing` or `failed`.
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */
export async function loadJourney(request, fetchImpl = fetch) {
	const { journeyId, token } = request
	const early = answerBeforeFetch(journeyId, token)
	if (early) {
		return early
	}
	const response = await fetchJourney(request, fetchImpl)
	const failed = failureOf(response)
	if (failed) {
		return failed
	}
	return readyAnswer(await bodyOf(response), journeyId)
}

/**
 * @param {string} journeyId The journey id asked for.
 * @param {(string|null)} token The session token.
 * @return {object|null} The answer that needs no fetch, or null.
 */
function answerBeforeFetch(journeyId, token) {
	if (!JOURNEY_ID.test(String(journeyId || ''))) {
		return answerOf('missing')
	}
	return token ? null : answerOf('signIn')
}

/**
 * @param {Response} response The answer.
 * @return {Promise<object|null>} Its JSON body, or null.
 */
function bodyOf(response) {
	return response.json().catch(() => null)
}

/**
 * @param {object|null} body The answer's body.
 * @return {object|null} Its journey, or null.
 */
function journeyIn(body) {
	return body && typeof body.journey === 'object' ? body.journey : null
}

/**
 * The answer for a body: ready when it holds a journey with steps.
 *
 * @param {object|null} body The response body.
 * @param {string} journeyId The journey id.
 * @return {{state: string, journey: (object|null)}} The answer.
 */
function readyAnswer(body, journeyId) {
	const journey = journeyIn(body)
	const steps = journey ? journey.steps : null
	if (!Array.isArray(steps) || steps.length === 0) {
		return answerOf('failed')
	}
	return { state: 'ready', journey: { ...journey, id: journeyId } }
}

/**
 * An answer without a journey.
 *
 * @param {string} state `signIn`, `missing` or `failed`.
 * @return {{state: string, journey: null}} The answer.
 */
function answerOf(state) {
	return { state, journey: null }
}

/**
 * Ask the proxy for the journey; null when the request could not be made.
 *
 * @param {{authBase: string, journeyId: string, token: string}} request What to read.
 * @param {typeof fetch} fetchImpl The fetch to use.
 * @return {Promise<Response|null>} The response.
 */
async function fetchJourney({ authBase, journeyId, token }, fetchImpl) {
	try {
		return await fetchImpl(
			`${String(authBase || '').replace(/\/$/, '')}/journeys/${encodeURIComponent(journeyId)}`,
			{
				headers: withPagePortal({
					Accept: 'application/json',
					Authorization: `Bearer ${token}`,
				}),
			},
		)
	} catch {
		return null
	}
}

/** The states a refused status stands for. */
const FAILURE_STATES = { 401: 'signIn', 403: 'missing', 404: 'missing' }

/**
 * The answer a response that is not a journey stands for, or null for a 2xx.
 *
 * @param {Response|null} response The response.
 * @return {{state: string, journey: null}|null} The answer.
 */
function failureOf(response) {
	if (!response) {
		return answerOf('failed')
	}
	const state = FAILURE_STATES[response.status]
	if (state) {
		return answerOf(state)
	}
	return response.ok ? null : answerOf('failed')
}
