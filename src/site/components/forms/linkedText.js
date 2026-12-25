// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.

/**
 * A sentence with some of its words as links and the applicant's name in
 * bold, as the cards beside a form and its statements draw them (board
 * rijkshuisstijl/PtForm: "Zoek eerst op open.overheid.nl", "Ik heb de
 * privacyverklaring gelezen", "Ik dien het verzoek in als Esther van Dam").
 *
 * The configuration names the words: `links: [{text, href}]` turns the first
 * occurrence of each `text` into a link; `{name}` stands for the name. No
 * markup is read from the configuration, so nothing in it can become HTML.
 */

/**
 * The text with `{name}` filled in. Without a name the word before it goes
 * too ("als {name}" / "as {name}"), so the sentence still reads.
 *
 * @param {string} text The sentence.
 * @param {string} name The name, or ''.
 * @return {string} The sentence.
 */
function withoutNameHole(text, name) {
	if (name) {
		return text
	}
	return text.replace(/\s*\S+\s+\{name\}/u, '').replace(/\{name\}/gu, '')
}

/**
 * The address a configured link opens: a site route (`/mijn/access`) becomes
 * that page's address on this site, anything else stays as it is.
 *
 * @param {string} href The configured address.
 * @param {(route: string) => string} [siteHref] Turns a route into this site's address.
 * @return {string} The address.
 */
export function linkAddress(href, siteHref) {
	if (typeof siteHref === 'function' && /^\/(?!\/)/u.test(href)) {
		try {
			return siteHref(href) || href
		} catch {
			return href
		}
	}
	return href
}

/**
 * The links a configuration lists, cleaned: a text and an address each, the
 * address relative to the site or http(s).
 *
 * @param {unknown} links The configured links.
 * @return {Array<{text: string, href: string}>} The links.
 */
export function cleanLinks(links) {
	if (!Array.isArray(links)) {
		return []
	}
	return links
		.filter((link) => link && typeof link === 'object')
		.map((link) => ({
			text: String(link.text || '').trim(),
			href: String(link.href || '').trim(),
		}))
		.filter(
			(link) => link.text !== '' && /^(\/|https?:\/\/|#|\?)/u.test(link.href),
		)
}

/**
 * The parts of a sentence: plain text, links and the name.
 *
 * @param {string} text The sentence.
 * @param {unknown} links The words to link: `[{text, href}]`.
 * @param {string} [name] The applicant's name for `{name}`.
 * @return {Array<{text: string, href?: string, strong?: boolean}>} The parts, in order.
 */
export function linkedParts(text, links, name = '') {
	const full = withoutNameHole(String(text || ''), String(name || '').trim())
	let parts = [{ text: full }]
	for (const link of cleanLinks(links)) {
		parts = parts.flatMap((part) =>
			splitOnce(part, link.text, { href: link.href }),
		)
	}
	return withName(parts, name).filter((part) => part.text !== '')
}

/**
 * The parts with each `{name}` made strong, when there is a name.
 *
 * @param {Array<object>} parts The parts.
 * @param {string} name The applicant's name.
 * @return {Array<object>} The parts.
 */
function withName(parts, name) {
	if (!name) {
		return parts
	}
	return parts.flatMap((part) =>
		splitAll(part, '{name}', { text: String(name).trim(), strong: true }),
	)
}

/**
 * Split a plain part on the first occurrence of `needle`, which becomes `extra`.
 *
 * @param {object} part The part.
 * @param {string} needle The words.
 * @param {object} extra What the words become.
 * @return {Array<object>} The parts.
 */
function splitOnce(part, needle, extra) {
	if (part.href || part.strong) {
		return [part]
	}
	const at = part.text.indexOf(needle)
	if (at < 0) {
		return [part]
	}
	return [
		{ text: part.text.slice(0, at) },
		{ text: needle, ...extra },
		{ text: part.text.slice(at + needle.length) },
	]
}

/**
 * Split a plain part on every occurrence of `needle`, each replaced by `instead`.
 *
 * @param {object} part The part.
 * @param {string} needle The placeholder.
 * @param {object} instead What it becomes.
 * @return {Array<object>} The parts.
 */
function splitAll(part, needle, instead) {
	if (part.href || part.strong || !part.text.includes(needle)) {
		return [part]
	}
	const pieces = part.text.split(needle)
	return pieces.flatMap((piece, index) =>
		index === 0 ? [{ text: piece }] : [{ ...instead }, { text: piece }],
	)
}

/**
 * The cards beside a form (binding setting `aside`), cleaned: each with a
 * title, a text, its lines (numbered when `ordered`), a tone and its links.
 *
 * @param {unknown} aside The binding's `aside`.
 * @return {Array<{title: string, text: string, items: string[], ordered: boolean, tone: string, links: Array<{text: string, href: string}>}>} The cards.
 */
export function asideCards(aside) {
	if (!Array.isArray(aside)) {
		return []
	}
	return aside
		.filter((card) => card && typeof card === 'object')
		.map((card) => ({
			title: String(card.title || '').trim(),
			text: String(card.text || '').trim(),
			items: Array.isArray(card.items)
				? card.items.filter(
						(item) => typeof item === 'string' && item.trim() !== '',
					)
				: [],
			ordered: card.ordered === true,
			tone: card.tone === 'tint' ? 'tint' : 'plain',
			links: cleanLinks(card.links),
		}))
		.filter(
			(card) => card.title !== '' || card.text !== '' || card.items.length > 0,
		)
}

/**
 * The statements asked on this screen: on a step, those the binding puts on
 * that step; on the review (or a form without steps), the rest, including
 * one whose step the form does not have, so a required statement is never
 * out of reach.
 *
 * @param {Array<object>} statements The statements the form asks.
 * @param {string|null} stepId The current step's id; null on the review or a one-page form.
 * @param {string[]} [stepIds] The ids of the form's steps.
 * @return {Array<object>} The statements to show here.
 */
export function statementsHere(statements, stepId, stepIds = []) {
	if (!Array.isArray(statements)) {
		return []
	}
	if (stepId === null) {
		return statements.filter(
			(statement) => !statement.step || !stepIds.includes(statement.step),
		)
	}
	return statements.filter((statement) => statement.step === stepId)
}
