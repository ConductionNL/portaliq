/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A link list drawn as an index (board frankendesk/PtCatalogue, "Alle
 * diensten"): the links stand as cards in groups under their own heading,
 * a search field narrows them by what the visitor types, and topic buttons
 * narrow them to one topic. Everything shown was authored on the page, so
 * the narrowing happens here, in the visitor's browser; nothing is sent.
 */

/** A grid has two to four columns; three when the page names none. */
export const DEFAULT_COLUMNS = 3

/**
 * The number of columns a grid display draws.
 *
 * @param {unknown} columns The authored number.
 * @return {number} 2, 3 or 4.
 */
export function gridColumns(columns) {
	const number = Number(columns)
	return [2, 3, 4].includes(number) ? number : DEFAULT_COLUMNS
}

/**
 * A text without case or accents, so "Rijbewijs" finds "rijbewijs" and
 * "deménagement" finds "déménagement".
 *
 * @param {unknown} value Any text.
 * @return {string} The text, lower case, without diacritics, trimmed.
 */
export function folded(value) {
	return String(value ?? '')
		.normalize('NFD')
		.replace(/[̀-ͯ]/g, '')
		.toLowerCase()
		.trim()
}

/**
 * The topics the buttons offer: each `{id, label}` with both filled in,
 * every id once.
 *
 * @param {unknown} topics The authored topics.
 * @return {Array<{id: string, label: string}>} The topics.
 */
export function topicList(topics) {
	if (!Array.isArray(topics)) {
		return []
	}
	const seen = new Set()
	return topics
		.map((topic) => ({
			id: String(topic?.id ?? '').trim(),
			label: String(topic?.label ?? '').trim(),
		}))
		.filter((topic) => {
			if (topic.id === '' || topic.label === '' || seen.has(topic.id)) {
				return false
			}
			seen.add(topic.id)
			return true
		})
}

/**
 * The topic ids a link belongs to.
 *
 * @param {unknown} topics The link's authored topics.
 * @return {Array<string>} The ids, trimmed, without empty ones.
 */
export function linkTopics(topics) {
	if (!Array.isArray(topics)) {
		return []
	}
	return topics.map((id) => String(id ?? '').trim()).filter((id) => id !== '')
}

/**
 * Whether a link stays in view: it carries the chosen topic (no topic
 * chosen keeps every link), and every word typed occurs in its label,
 * description or facts.
 *
 * @param {{label: string, description: string, facts: Array<string>, topics: Array<string>}} link The link.
 * @param {string} query What the visitor typed.
 * @param {string} topic The chosen topic id, or '' for all.
 * @return {boolean} Whether it is shown.
 */
export function linkMatches(link, query, topic) {
	if (topic !== '' && !(link.topics || []).includes(topic)) {
		return false
	}
	const words = folded(query)
		.split(/\s+/)
		.filter((word) => word !== '')
	if (words.length === 0) {
		return true
	}
	const text = folded(
		[link.label, link.description, ...(link.facts || [])].join(' '),
	)
	return words.every((word) => text.includes(word))
}

/**
 * The groups with only the links in view; a group left without links is
 * left out, so no heading stands above nothing.
 *
 * @param {Array<{heading: string, links: Array<object>}>} groups The groups.
 * @param {string} query What the visitor typed.
 * @param {string} topic The chosen topic id, or ''.
 * @return {Array<{heading: string, links: Array<object>}>} The groups in view.
 */
export function groupsInView(groups, query, topic) {
	return groups
		.map((group) => ({
			...group,
			links: group.links.filter((link) => linkMatches(link, query, topic)),
		}))
		.filter((group) => group.links.length > 0)
}
