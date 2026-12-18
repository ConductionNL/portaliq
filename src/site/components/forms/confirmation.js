// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * The decisions behind the introduction page, the statements and the
 * confirmation page of a form, without Vue, so `node --test` asserts them
 * (tests/form-statements.spec.mjs).
 *
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t04
 */

/**
 * A confirmation body with its values filled in. A sentence whose value is
 * empty is left out, so no page reads "U krijgt uiterlijk  een besluit."
 *
 * @param {string} body The body, with `{reference}` and `{deadline}`.
 * @param {{reference: string, deadline: string}} values The values.
 * @return {string} The sentences that can be said, joined.
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t04
 */
export function fillBody(body, values) {
	return String(body || '')
		.split(/(?<=[.!?])\s+/)
		.map((sentence) => {
			let empty = false
			const filled = sentence.replace(
				/\{(reference|deadline)\}/g,
				(match, name) => {
					const value = String(values?.[name] ?? '').trim()
					if (value === '') {
						empty = true
					}
					return value
				},
			)
			return empty ? '' : filled
		})
		.filter((sentence) => sentence.trim() !== '')
		.join(' ')
}

/**
 * What the confirmation page shows.
 *
 * @param {object|null} confirmation The binding's `confirmation`.
 * @param {string} fallbackText The form's `confirmationText`.
 * @param {{reference: string, deadline?: string}} values The reference and the decision date.
 * @param {string} defaultTitle The heading when the binding names none.
 * @return {{title: string, body: string, next: Array<{title: string, text: string}>}} The page.
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t04
 */
export function confirmationView(confirmation, fallbackText, values, defaultTitle) {
	const own = confirmation && typeof confirmation === 'object' ? confirmation : {}
	const title = trimmedOr(own.title, defaultTitle)
	const body = fillBody(trimmedOr(own.body, fallbackText), values)
	return { title, body, next: nextSteps(own.next) }
}

/**
 * A value as trimmed text, or a fallback when that is empty.
 *
 * @param {unknown} value The value.
 * @param {string} fallback The text to use when it is empty.
 * @return {string} The text.
 */
function trimmedOr(value, fallback) {
	return String(value || '').trim() || fallback
}

/**
 * @param {object|null} step A declared next step.
 * @return {boolean} Whether it has a title or a text with words.
 */
function hasWords(step) {
	return (
		Boolean(step)
		&& Boolean(String(step.title || '').trim() || String(step.text || '').trim())
	)
}

/**
 * The next steps the confirmation lists: those with words, as text.
 *
 * @param {unknown} next The binding's `next`.
 * @return {Array<{title: string, text: string}>} The steps.
 */
function nextSteps(next) {
	return (Array.isArray(next) ? next : []).filter(hasWords).map((step) => ({
		title: String(step.title || ''),
		text: String(step.text || ''),
	}))
}

/**
 * The statements still to accept: required ones that are not ticked.
 *
 * @param {Array<{key: string, required: boolean, text: string}>} asked The statements the form asks.
 * @param {string[]} accepted The keys ticked.
 * @return {string[]} The keys of required statements not ticked, or without text.
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t03
 */
export function missingStatements(asked, accepted) {
	const ticked = Array.isArray(accepted) ? accepted : []
	return (Array.isArray(asked) ? asked : [])
		.filter(
			(statement) =>
				statement.required === true
				&& (!statement.text || !ticked.includes(statement.key)),
		)
		.map((statement) => statement.key)
}

/**
 * The introduction page's content, or null when the form opens at step 1:
 * without content, or switched off on the form settings page (`enabled`
 * false).
 *
 * @param {object|null} intro The binding's `intro`.
 * @return {{lead: string, blocks: Array<{title: string, text: string, items: string[]}>}|null} The page.
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t02
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t06
 */
export function introView(intro) {
	if (!isEnabledIntro(intro)) {
		return null
	}
	const blocks = introBlocks(intro.blocks)
	const lead = String(intro.lead || '')
	return lead === '' && blocks.length === 0 ? null : { lead, blocks }
}

/**
 * @param {object|null} intro The binding's `intro`.
 * @return {boolean} True for an intro that is not switched off.
 */
function isEnabledIntro(intro) {
	return Boolean(intro) && typeof intro === 'object' && intro.enabled !== false
}

/**
 * The blocks of the introduction page that say something.
 *
 * @param {unknown} declared The binding's `intro.blocks`.
 * @return {Array<{title: string, text: string, items: string[]}>} The blocks.
 */
function introBlocks(declared) {
	return (Array.isArray(declared) ? declared : [])
		.map((block) => introBlock(block))
		.filter((block) => block.title || block.text || block.items.length > 0)
}

/**
 * One block of the introduction page, as text.
 *
 * @param {object|null} block The declared block.
 * @return {{title: string, text: string, items: string[]}} The block.
 */
function introBlock(block) {
	return {
		title: String(block?.title || ''),
		text: String(block?.text || ''),
		items: (Array.isArray(block?.items) ? block.items : [])
			.map(String)
			.filter(Boolean),
	}
}

/**
 * A date text for the Date constructor: a bare date is a calendar day, not
 * midnight UTC, so it is read as noon and no time zone moves it.
 *
 * @param {string} text The ISO 8601 date or date-time.
 * @return {string} The text to parse.
 */
function calendarText(text) {
	return /^\d{4}-\d{2}-\d{2}$/.test(text) ? `${text}T12:00:00` : text
}

/**
 * A moment as a Dutch reader writes a day, or '' when it is not a date.
 *
 * @param {string|undefined} value An ISO 8601 date or date-time.
 * @param {string} [locale] The reader's locale, Dutch unless the page says otherwise.
 * @return {string} Such as "24 november 2026".
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#2.4
 */
export function readableDay(value, locale = 'nl-NL') {
	const text = String(value || '').trim()
	const moment = new Date(calendarText(text))
	if (text === '' || Number.isNaN(moment.getTime())) {
		return ''
	}

	return new Intl.DateTimeFormat(locale, {
		day: 'numeric',
		month: 'long',
		year: 'numeric',
	}).format(moment)
}

/**
 * The lines the confirmation page adds under the case number: when the
 * request arrived, when its term starts and when a decision is due, for
 * each moment the destination answered (decision 179).
 *
 * When the destination stamped the request as received outside working
 * hours, one sentence follows the term start saying why it is not the
 * moment the citizen pressed send. It is said only then: an explanation on
 * every confirmation teaches people to stop reading them. The flag is the
 * one stored on the case, never derived here, so the screen and the
 * ontvangstbevestiging cannot disagree.
 *
 * @param {{receivedAt?: string, termStartsAt?: string, deadline?: string, receivedOutsideWorkingHours?: boolean}} moments The destination's confirmation.
 * @param {{receivedOn: string, termStartsOn: string, decisionBy: string, firstWorkingDay?: string, dateLocale?: string}} text The sentences, with `{date}`, and the locale the date is written in.
 * @return {string[]} The lines that can be said.
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#2.4
 */
export function momentLines(moments, text) {
	const say = (value, sentence) => {
		const day = readableDay(value, text.dateLocale || 'nl-NL')
		return day === '' ? '' : sentence.split('{date}').join(day)
	}
	const received = say(moments?.receivedAt, text.receivedOn)
	const starts = say(moments?.termStartsAt, text.termStartsOn)
	const explained =
		starts !== ''
		&& moments?.receivedOutsideWorkingHours === true
		&& String(text.firstWorkingDay || '') !== ''
	return [
		received,
		starts,
		explained ? text.firstWorkingDay : '',
		say(moments?.deadline, text.decisionBy),
	].filter((line) => line !== '')
}

/**
 * A help sentence that names the portal's help phone (boards FormStart and
 * WooRequestSent: "Lukt het niet online? Bel ..." and "Een vraag over uw
 * verzoek? ..."), or '' when the portal and the form name no phone, so the
 * sentence is left out rather than drawn with a gap.
 *
 * @param {string} words The sentence with `{phone}`.
 * @param {string} phone The help phone, from the portal's help merged with the form's.
 * @return {string} The sentence, or ''.
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
 */
export function phoneHelpLine(words, phone) {
	const number = typeof phone === 'string' ? phone.trim() : ''
	if (number === '' || typeof words !== 'string') {
		return ''
	}
	return words.replace('{phone}', number)
}
