// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The words a greeting says (site-school-blocks): by the hour, with the
// first name from the session when there is a real one. A name that is a
// number or the subject reference is no name. Imports nothing, so node tests
// it.
//
// @spec openspec/changes/site-school-blocks/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview

/**
 * The first name the session gives, or ''.
 *
 * @param {object|null} session The session.
 * @return {string} The first name.
 */
export function firstNameOf(session) {
	const name = String(session?.displayName || session?.name || '').trim()
	const first = name.split(/\s+/)[0] || ''
	return first === '' || /^\d+$/.test(first) || name === session?.subjectRef
		? ''
		: first
}

/**
 * "Good morning, Fatima" before noon, afternoon until six, evening after.
 *
 * @param {object|null} session The session.
 * @param {Date} now The moment.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string} The greeting.
 */
export function greetingFor(session, now, tr) {
	const hour = now.getHours()
	const part = hour < 12 ? 'morning' : hour < 18 ? 'afternoon' : 'evening'
	const name = firstNameOf(session)
	const key = {
		morning: 'Good morning',
		afternoon: 'Good afternoon',
		evening: 'Good evening',
	}[part]
	return name ? tr(`${key}, {name}`, { name }) : tr(key)
}

/**
 * The line a portal words under the greeting, such as "Je bent ingelogd voor
 * {organisationName}, KVK-nummer {kvkNumber}.", filled from what the session
 * says about the company (`organisationFacts`, then `organisationName`).
 * '' without a line, or when a placeholder has no value: a half line never
 * shows.
 *
 * @param {string} template The portal's `greetingLine`.
 * @param {object|null} session The session.
 * @return {string} The line, or ''.
 * @spec openspec/changes/greeting-line-names-the-account/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
 */
export function greetingLineFor(template, session) {
	const text = typeof template === 'string' ? template.trim() : ''
	if (text === '') {
		return ''
	}
	const facts = {
		...(session?.organisationName
			? { organisationName: String(session.organisationName) }
			: {}),
		...(session?.organisationFacts
		&& typeof session.organisationFacts === 'object'
			? session.organisationFacts
			: {}),
	}
	let missing = false
	const line = text.replace(/\{([A-Za-z][A-Za-z0-9_]*)\}/g, (match, name) => {
		const value = Object.hasOwn(facts, name)
			? String(facts[name] ?? '').trim()
			: ''
		if (value === '') {
			missing = true
		}
		return value
	})
	return missing ? '' : line
}

/**
 * The buttons a portal places beside the greeting, in the page language:
 * `[{label, route, primary}]`, at most two, the first the primary one. A
 * label in `labels[locale]` (or its language, `en` for `en-GB`) wins over
 * `label`; an entry without a label or an in-site route is left out.
 *
 * @param {Array<object>|null} actions The portal's `greetingActions`.
 * @param {string} locale The page language.
 * @return {Array<{label: string, route: string, primary: boolean}>} The buttons.
 * @spec openspec/changes/greeting-actions-from-the-portal/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
 */
export function greetingActionsFor(actions, locale) {
	if (!Array.isArray(actions)) {
		return []
	}
	const lang = String(locale || '')
	const base = lang.split('-')[0]
	return actions
		.map((action) => {
			const labels =
				action?.labels && typeof action.labels === 'object'
					? action.labels
					: {}
			const label = String(
				labels[lang] || labels[base] || action?.label || '',
			).trim()
			const route = String(action?.route || '').trim()
			return { label, route }
		})
		.filter(({ label, route }) => label !== '' && /^\/(?!\/)\S*$/.test(route))
		.slice(0, 2)
		.map((action, index) => ({ ...action, primary: index === 0 }))
}
