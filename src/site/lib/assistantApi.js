/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The public site's way to the assistant route
 * (search-assistant-from-public-content).
 *
 * The call is anonymous by construction: it sends no Authorization header and
 * no cookies, whatever session the visitor holds. Kept free of Vue so the node
 * tests drive it directly.
 */

/**
 * The URL of the assistant route, found from the content API base.
 *
 * @param {string} apiBase The content API base, e.g. `/apps/portaliq/api/content`.
 * @return {string} The route's URL.
 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t05
 */
export function assistantUrl(apiBase) {
	return `${String(apiBase || '').replace(/\/api\/content\/?$/, '')}/api/assistant/ask`
}

/**
 * Ask one question. A non-2xx answer throws, so "the assistant is off" is not
 * shown as "the assistant had nothing to say".
 *
 * @param {string} apiBase The content API base.
 * @param {{portal: string, question: string, locale: string, conversationId: string}} ask What to ask.
 * @param {Function} [fetcher] The fetch to use; `window.fetch` by default.
 * @return {Promise<{status: string, answer: ?string, sources: Array<{title: string, url: string}>, removed: boolean, conversationId: string}>} The reply.
 * @spec openspec/changes/archive/2026-11-29-search-assistant-from-public-content/tasks.md#t05
 */
export async function askAssistant(apiBase, ask, fetcher) {
	const doFetch = fetcher || ((...args) => window.fetch(...args))
	const response = await doFetch(assistantUrl(apiBase), {
		method: 'POST',
		// Never the visitor's session: no bearer, no cookies.
		credentials: 'omit',
		headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
		body: JSON.stringify(askBody(ask)),
	})
	if (!response.ok) {
		throw new Error(`assistant ${response.status}`)
	}
	return assistantReply(await response.json())
}

/**
 * @param {{portal: string, question: string, locale: string, conversationId: string}} ask What to ask.
 * @return {object} The request body, each missing field defaulted.
 */
function askBody(ask) {
	return {
		portal: ask.portal || '',
		question: ask.question,
		locale: ask.locale || 'nl',
		conversationId: ask.conversationId || '',
	}
}

/**
 * Whether the server answered with text and at least one source.
 *
 * @param {object} body The answer's body.
 * @param {Array<object>} sources Its sources.
 * @return {boolean} True for an answer that may be shown.
 */
function isSourcedAnswer(body, sources) {
	return (
		body.status === 'answered'
		&& typeof body.answer === 'string'
		&& sources.length > 0
	)
}

/**
 * The reply the screen shows. An answer without a source is never shown,
 * whatever the server sent.
 *
 * @param {object} body The answer's body.
 * @return {{status: string, answer: ?string, sources: Array<{title: string, url: string}>, removed: boolean, conversationId: string}} The reply.
 */
function assistantReply(body) {
	const sources = Array.isArray(body.sources) ? body.sources : []
	const answered = isSourcedAnswer(body, sources)
	return {
		status: answered ? 'answered' : 'abstained',
		answer: answered ? body.answer : null,
		sources: answered ? sources : [],
		removed: body.removed === true,
		conversationId: stringOf(body.conversationId),
	}
}

/**
 * @param {*} value Any value.
 * @return {string} The value when it is a string, else ''.
 */
function stringOf(value) {
	return typeof value === 'string' ? value : ''
}
