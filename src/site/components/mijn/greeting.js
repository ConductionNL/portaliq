// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The words a greeting says (site-school-blocks): by the hour, with the
// first name from the session when there is a real one. A name that is a
// number or the subject reference is no name. Imports nothing, so node tests
// it.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
import { filledFrom } from '../../pages/e/recordDetails.js'
import { isClosedCase } from './closedCase.js'

/**
 * The first name the session gives, or ''.
 *
 * @param {object|null} session The session.
 * @return {string} The first name.
 */
export function firstNameOf(session) {
	const name = fullNameOf(session)
	const first = name.split(/\s+/)[0] || ''
	return isName(first) && name !== session?.subjectRef ? first : ''
}

/**
 * @param {object|null} session The session.
 * @return {string} Its display name, else its name, '' without either.
 */
function fullNameOf(session) {
	return String(session?.displayName || session?.name || '').trim()
}

/**
 * @param {string} word A word of a name.
 * @return {boolean} Whether it is a word and not a number.
 */
function isName(word) {
	return word !== '' && !/^\d+$/.test(word)
}

/**
 * @param {object|null} session The session.
 * @param {{salutation?: boolean, locale?: string}} options How the portal words it.
 * @return {string} The session's salutation when the portal greets by it, else ''.
 */
function optionSalutation(session, options) {
	return options.salutation === true ? salutationOf(session, options.locale) : ''
}

/**
 * @param {number} hour The hour of the day.
 * @return {string} The greeting for that hour.
 */
function salutationKey(hour) {
	if (hour < 12) {
		return 'Good morning'
	}
	return hour < 18 ? 'Good afternoon' : 'Good evening'
}

/**
 * "Good morning, Fatima" before noon, afternoon until six, evening after.
 *
 * @param {object|null} session The session.
 * @param {Date} now The moment.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {object} [options] How the portal words it.
 * @param {boolean} [options.comma] A comma between the salutation and the name (default true); false says "Goedemorgen Fenna".
 * @param {boolean} [options.salutation] Greet by the session's salutation ("Welkom, mevrouw Van Dam") when it has one (default false).
 * @param {string} [options.locale] The page language, for the salutation.
 * @return {string} The greeting.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-greet-by-salutation-and-name-the-previous-sign-in
 * @spec openspec/changes/archive/2026-12-06-greeting-punctuation-and-date-case/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-greeting-without-a-comma-and-the-date-in-lower-case
 */
export function greetingFor(session, now, tr, options = {}) {
	const salutation = optionSalutation(session, options)
	if (salutation) {
		return tr('Welcome, {name}', { name: salutation })
	}
	const name = firstNameOf(session)
	const key = salutationKey(now.getHours())
	if (!name) {
		return tr(key)
	}
	return options.comma === false
		? `${tr(key)} ${name}`
		: tr(`${key}, {name}`, { name })
}

/**
 * The salutation the session gives in the page language ("mevrouw Van Dam",
 * "Ms Van Dam"), or ''. `salutations[locale]`, else of its language, else
 * `salutation`. A number or the subject reference is no salutation.
 *
 * @param {object|null} session The session.
 * @param {string} [locale] The page language.
 * @return {string} The salutation.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-greet-by-salutation-and-name-the-previous-sign-in
 */
export function salutationOf(session, locale = '') {
	const value = portalTextIn(session?.salutation, session?.salutations, locale)
	return value === '' || /^\d+$/.test(value) || value === session?.subjectRef
		? ''
		: value
}

/**
 * @param {object|null} session The session.
 * @return {Date|null} The previous sign-in, null without one or when it is no date.
 */
function previousLogin(session) {
	const raw = String(session?.previousLoginAt || '').trim()
	const at = raw === '' ? null : new Date(raw)
	return at === null || Number.isNaN(at.getTime()) ? null : at
}

/**
 * The line over the greeting that names the previous sign-in: "Laatst
 * ingelogd op 28 november 2026 om 19:12", from the session's
 * `previousLoginAt`. '' without one, or when it is no date.
 *
 * @param {object|null} session The session.
 * @param {string} tag The language tag dates are written in, such as `nl-NL`.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} [timeZone] The time zone, for a test; the reader's own when unset.
 * @return {string} The line, or ''.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-greet-by-salutation-and-name-the-previous-sign-in
 */
export function lastLoginLineOf(session, tag, tr, timeZone = undefined) {
	const at = previousLogin(session)
	if (at === null) {
		return ''
	}
	const zone = timeZone ? { timeZone } : {}
	const date = new Intl.DateTimeFormat(tag, {
		day: 'numeric',
		month: 'long',
		year: 'numeric',
		...zone,
	}).format(at)
	const time = new Intl.DateTimeFormat(tag, {
		hour: '2-digit',
		minute: '2-digit',
		hourCycle: 'h23',
		...zone,
	}).format(at)
	return tr('Last signed in on {date} at {time}', { date, time })
}

/**
 * The date over the greeting: "Maandag 5 oktober 2026", or as the language
 * writes it ("maandag 5 oktober 2026") when the portal turns capitals off.
 *
 * @param {string} text The formatted date.
 * @param {boolean} capitalised Whether the first letter is a capital (default true).
 * @return {string} The date line.
 * @spec openspec/changes/archive/2026-12-06-greeting-punctuation-and-date-case/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-greeting-without-a-comma-and-the-date-in-lower-case
 */
export function dateLineOf(text, capitalised = true) {
	const value = String(text ?? '')
	return capitalised === false
		? value
		: value.charAt(0).toUpperCase() + value.slice(1)
}

/**
 * A portal text in the page language: `texts[locale]`, else `texts` of its
 * language (`en` for `en-GB`), else `text`, the portal's own language.
 *
 * @param {string} text The portal's text, such as `greetingLine`.
 * @param {object|null} texts The text per language, such as `greetingLines`.
 * @param {string} locale The page language.
 * @return {string} The text, or ''.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-greeting-line-and-the-menu-card-follow-the-page-language-req-gl-003
 */
export function portalTextIn(text, texts, locale) {
	const own = ownText(textMap(texts), String(locale || ''))
	return own !== '' ? own : String(text ?? '').trim()
}

/**
 * @param {unknown} texts The text per language.
 * @return {object} The texts when they are an object that is not an array, else {}.
 */
function textMap(texts) {
	return texts && typeof texts === 'object' && !Array.isArray(texts) ? texts : {}
}

/**
 * @param {object} map The text per language.
 * @param {string} lang The page language.
 * @return {string} The text for the language, else its region-less language, '' when none.
 */
function ownText(map, lang) {
	return String(map[lang] || map[lang.split('-')[0]] || '').trim()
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
 */
export function greetingLineFor(template, session) {
	return filledLine(template, { facts: factsOf(session), kept: [] })
}

/**
 * The same line, leaving the placeholders the client's rows fill
 * (`greetingLineFacts`) in it as they are, for the greeting to fill.
 *
 * @param {string} template The portal's `greetingLine`.
 * @param {{session: object|null, rowFacts: Array<string>}} context The session and the row facts' names.
 * @return {string} The line, or ''.
 * @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
 */
export function greetingLineKeeping(template, { session, rowFacts }) {
	return filledLine(template, {
		facts: factsOf(session),
		kept: Array.isArray(rowFacts) ? rowFacts : [],
	})
}

/**
 * @param {string} template A line with {placeholders}.
 * @param {{facts: object, kept: Array<string>}} fill The values, and the names left as they are.
 * @return {string} The filled line, or '' when a value is missing.
 */
function filledLine(template, { facts, kept }) {
	const text = typeof template === 'string' ? template.trim() : ''
	if (text === '') {
		return ''
	}
	let missing = false
	const line = text.replace(/\{([A-Za-z][A-Za-z0-9_]*)\}/g, (match, name) => {
		// A fact from the client's rows is filled by the greeting itself.
		if (kept.includes(name)) {
			return match
		}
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
 * @param {object} action One of the portal's `greetingActions`.
 * @param {string} lang The page language.
 * @return {{label: string, route: string, icon?: string}} The action's label in the language, its route and its icon.
 */
function actionIn(action, lang) {
	const label = languagePicker(lang)(action?.labels, action?.label)
	const icon = typeof action?.icon === 'string' ? action.icon : ''
	return {
		label,
		route: String(action?.route || '').trim(),
		...(icon ? { icon } : {}),
	}
}

/**
 * The buttons a portal places beside the greeting, in the page language:
 * `[{label, route, primary, icon?}]`, at most two; the one marked `primary` is
 * the main one, else the first. A label in `labels[locale]` (or its
 * language, `en` for `en-GB`) wins over `label`; an entry without a label or
 * an in-site route is left out.
 *
 * @param {Array<object>|null} actions The portal's `greetingActions`.
 * @param {string} locale The page language.
 * @return {Array<{label: string, route: string, primary: boolean}>} The buttons.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
 */
export function greetingActionsFor(actions, locale) {
	if (!Array.isArray(actions)) {
		return []
	}
	const lang = String(locale || '')
	const shown = actions.filter((action) => isShownAction(action, lang)).slice(0, 2)
	// The button the portal marks primary is the main one; unmarked, the first.
	const main = Math.max(
		0,
		shown.findIndex((action) => action.primary === true),
	)
	return shown.map((action, index) => ({
		...actionIn(action, lang),
		primary: index === main,
	}))
}

/**
 * Whether a greeting button can stand: an object with a label in the page
 * language and an in-site route.
 *
 * @param {*} action One entry of `greetingActions`.
 * @param {string} lang The page language.
 * @return {boolean} True when it draws.
 */
function isShownAction(action, lang) {
	if (!action || typeof action !== 'object') {
		return false
	}
	const { label, route } = actionIn(action, lang)
	return label !== '' && /^\/(?!\/)\S*$/.test(route)
}

/**
 * The company facts a session carries: its name and its extra facts.
 *
 * @param {object|null} session The session.
 * @return {object} The facts by name.
 */
function factsOf(session) {
	return {
		...(session?.organisationName
			? { organisationName: String(session.organisationName) }
			: {}),
		...(session?.organisationFacts
		&& typeof session.organisationFacts === 'object'
			? session.organisationFacts
			: {}),
	}
}

/**
 * The rows of the company card that have a key, a label and a value.
 *
 * @param {Array<object>} rows The card's rows.
 * @param {{facts: object, inLanguage: (map: object, fallback: string) => string}} context The session's facts and the picker of a text in the page language.
 * @return {Array<{key: string, label: string, value: string}>} The rows to show.
 */
function cardRows(rows, context) {
	const { facts, inLanguage } = context
	return rows
		.map((row) => {
			const fact = String(row?.fact || '')
			const change = linkIn(row?.change, inLanguage)
			return {
				key: fact,
				label: inLanguage(row?.labels, row?.label),
				value: Object.hasOwn(facts, fact)
					? String(facts[fact] ?? '').trim()
					: '',
				...(change ? { change } : {}),
			}
		})
		.filter(
			({ key, label, value }) => key !== '' && label !== '' && value !== '',
		)
}

/**
 * The values of the named facts that are not empty, longest first.
 *
 * @param {object} facts The session's facts.
 * @param {Array<string>|null} names The placeholder names.
 * @return {Array<string>} The values.
 */
function valuesOf(facts, names) {
	return (Array.isArray(names) ? names : [])
		.map((name) =>
			Object.hasOwn(facts, name) ? String(facts[name] ?? '').trim() : '',
		)
		.filter((value) => value !== '')
		.sort((a, b) => b.length - a.length)
}

/**
 * The first place in a text where one of the values occurs.
 *
 * @param {string} rest The text.
 * @param {Array<string>} values The values, longest first.
 * @return {{at: number, hit: string}} Where and which; `at` is -1 for none.
 */
function earliestHit(rest, values) {
	let at = -1
	let hit = ''
	for (const value of values) {
		const index = rest.indexOf(value)
		if (index !== -1 && (at === -1 || index < at)) {
			at = index
			hit = value
		}
	}
	return { at, hit }
}

/**
 * The card about the signed-in company a portal places on the overview
 * (`organisationCard`), in the page language and filled from what the
 * session says about the company: `{title, rows: [{key, label, value}], note}`.
 * A row whose claim has no value is left out; without any row the card is
 * null, so a person who signs in for no company sees no empty card.
 *
 * @param {object|null} card The portal's `organisationCard`.
 * @param {object|null} session The session.
 * @param {string} locale The page language.
 * @return {{title: string, rows: Array<{key: string, label: string, value: string}>, note: string}|null} The card.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-show-the-signed-in-companys-facts-on-the-overview-req-exs-kvk-002
 */
export function organisationCardFor(card, session, locale) {
	if (!isCard(card)) {
		return null
	}
	const lang = String(locale || '')
	const inLanguage = languagePicker(lang)
	const facts = factsOf(session)
	const rows = cardRows(card.rows, { facts, inLanguage })
	const title = inLanguage(card.titles, card.title)
	if (title === '' || rows.length === 0) {
		return null
	}
	// overview-facts-check-and-aside: where the card stands, its line under
	// the heading and its link; each only when the portal sets it.
	return {
		title,
		rows,
		// The note may name a fact: "Ingeschreven op {registeredOn|date}" (board kvk/PtHome).
		note: filledFrom(
			inLanguage(card.notes, card.note),
			facts,
			noteLanguage(lang),
		),
		...cardExtras(card, inLanguage),
	}
}

/**
 * @param {string} lang The page language.
 * @return {string} The language, Dutch when unset.
 */
function noteLanguage(lang) {
	return lang || 'nl'
}

/**
 * @param {unknown} card The portal's `organisationCard`.
 * @return {boolean} Whether it is an object with a list of rows.
 */
function isCard(card) {
	return Boolean(card) && typeof card === 'object' && Array.isArray(card.rows)
}

/**
 * @param {object} card The portal's `organisationCard`.
 * @param {(map: object, fallback: string) => string} inLanguage The text picker.
 * @return {object} The parts the portal sets, each only when it does.
 */
function cardExtras(card, inLanguage) {
	const intro = inLanguage(card.intros, card.intro)
	const link = linkIn(card.link, inLanguage)
	return {
		...(card.placement === 'aside' ? { aside: true } : {}),
		...(intro !== '' ? { intro } : {}),
		...(link ? { link } : {}),
	}
}

/**
 * A link of the portal (`{label, labels?, route}`) in the page language, or
 * null without a label or a route.
 *
 * @param {object} link The link.
 * @param {(map: object, fallback: string) => string} inLanguage The text picker of the caller.
 * @return {{label: string, route: string}|null}
 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
 */
function linkIn(link, inLanguage) {
	if (!link || typeof link !== 'object') {
		return null
	}
	const label = inLanguage(link.labels, link.label)
	const route = String(link.route || '').trim()
	return isLinkTarget(label, route) ? { label, route } : null
}

/**
 * @param {string} label The link's words.
 * @param {string} route The link's route.
 * @return {boolean} Whether there are words and an in-site route.
 */
function isLinkTarget(label, route) {
	return label !== '' && route.startsWith('/')
}

/**
 * The portal's own blocks in the overview's side column (`overviewAside`),
 * in the page language, as BlockNote takes them: `{title, text, label,
 * route, tone, icon}`. `icon` is a Material Design Icons name drawn before
 * the title, or ''. A block without a title or a text is left out.
 *
 * @param {Array<object>} blocks The portal's blocks.
 * @param {string} locale The page language.
 * @return {Array<object>}
 * @spec openspec/changes/overview-facts-check-and-aside/specs/portal-contribution-contract/spec.md
 */
export function overviewAsideFor(blocks, locale) {
	if (!Array.isArray(blocks)) {
		return []
	}
	const inLanguage = languagePicker(String(locale || ''))
	return blocks
		.map((block) => asideBlock(block, inLanguage))
		.filter(({ title, text }) => title !== '' && text !== '')
}

/**
 * @param {object} texts The text per language.
 * @param {{lang: string, base: string}} names The page language and the language without its region.
 * @return {string} The text for the language, else for its region-less language.
 */
function textFor(texts, names) {
	const { lang, base } = names
	return texts[lang] || texts[base]
}

/**
 * @param {string} lang The page language.
 * @return {(map: object, fallback: string) => string} A picker of the text in that language.
 */
function languagePicker(lang) {
	const base = lang.split('-')[0]
	return (map, fallback) => {
		const texts = map && typeof map === 'object' ? map : {}
		return String(textFor(texts, { lang, base }) || fallback || '').trim()
	}
}

/**
 * @param {object} block One of the portal's overview aside blocks.
 * @param {(map: object, fallback: string) => string} inLanguage The text picker.
 * @return {object} The block as BlockNote takes it.
 */
function asideBlock(block, inLanguage) {
	const link = linkIn(block?.link, inLanguage)
	return {
		title: inLanguage(block?.titles, block?.title),
		text: inLanguage(block?.texts, block?.text),
		label: link?.label || '',
		route: link?.route || '',
		tone: block?.tone === 'tint' ? 'tint' : '',
		icon: iconNameOf(block),
	}
}

/**
 * @param {object} block An aside block.
 * @return {string} Its icon name when it is a valid one, else ''.
 */
function iconNameOf(block) {
	return typeof block?.icon === 'string'
		&& /^[A-Z][A-Za-z0-9]{1,48}$/.test(block.icon)
		? block.icon
		: ''
}

/**
 * The greeting line cut into parts, so the values a portal names in
 * `greetingLineStrong` (such as `organisationName`) can be set in bold. Each
 * part is `{text, strong}`; a value that is empty or not in the line leaves
 * the line as one plain part.
 *
 * @param {string} line The filled line, from {@link greetingLineFor}.
 * @param {object|null} session The session, for the values.
 * @param {Array<string>|null} names The placeholder names to set in bold.
 * @return {Array<{text: string, strong: boolean}>} The parts; [] for an empty line.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-set-values-in-the-greeting-line-in-bold
 */
export function greetingLinePartsFor(line, session, names) {
	const text = String(line ?? '')
	if (text === '') {
		return []
	}
	const facts = factsOf(session)
	const values = valuesOf(facts, names)
	const parts = []
	let rest = text
	while (rest !== '') {
		const { at, hit } = earliestHit(rest, values)
		if (at === -1) {
			parts.push({ text: rest, strong: false })
			break
		}
		parts.push(...partsBefore(rest.slice(0, at), hit))
		rest = rest.slice(at + hit.length)
	}
	return parts
}

/**
 * @param {string} plain The plain text before the first value.
 * @param {string} hit The value.
 * @return {Array<{text: string, strong: boolean}>} The plain text before the value, if any, and the value in bold.
 */
function partsBefore(plain, hit) {
	const before = plain !== '' ? [{ text: plain, strong: false }] : []
	return [...before, { text: hit, strong: true }]
}

/**
 * The button under the greeting that names the organisation the account acts
 * for (`greetingOrganisation`), in the page language and filled from the
 * session: `{label, route}`, or null without a label, an in-site route or a
 * value for one of its placeholders.
 *
 * @param {object|null} organisation The portal's `greetingOrganisation`.
 * @param {object|null} session The session.
 * @param {string} locale The page language.
 * @return {{label: string, route: string}|null} The button.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-name-the-organisation-under-the-greeting
 */
export function greetingOrganisationFor(organisation, session, locale) {
	if (!organisation || typeof organisation !== 'object') {
		return null
	}
	const [action] = greetingActionsFor([organisation], locale)
	if (!action) {
		return null
	}
	const label = greetingLineFor(action.label, session)
	return label === '' ? null : { label, route: action.route }
}

/**
 * The counted sentence a portal adds after the greeting line
 * (`greetingCounts`, board kvk/PtHome: "Je inschrijving is vandaag afgerond
 * en één zaak wacht op jou."), counted over the overview's cases: per clause
 * `closedToday` (closed cases whose end date is today), `yourTurn` (open
 * cases whose turn value is one of the cases block's `yourTurn`) or `unread`
 * (the person's unread messages, the count the inbox menu item shows; board
 * rijkshuisstijl/PtOverview: "U heeft 2 nieuwe berichten en 1 zaak die op u
 * wacht."). A clause
 * whose count is zero is left out; the rest are joined as the page language
 * joins a list, with a capital first and a full stop. '' without a clause.
 *
 * @param {Array<object>|null} clauses The portal's `greetingCounts`.
 * @param {object} cases What is counted.
 * @param {Array<object>} cases.rows The overview's case rows.
 * @param {object|null} cases.collection Their collection (`turnField`, `closedField`).
 * @param {Array<string>} cases.yourTurn The turn values at which the person must act.
 * @param {Date} cases.today Today.
 * @param {number} cases.unread The person's unread messages.
 * @param {string} locale The page language.
 * @return {string} The sentence, or ''.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-add-a-counted-sentence-to-the-greeting-line
 */
export function greetingCountsFor(clauses, cases, locale) {
	if (!Array.isArray(clauses) || clauses.length === 0) {
		return ''
	}
	const counters = greetingCounters(cases)
	const lang = String(locale || 'nl')
	const base = lang.split('-')[0]
	const parts = clauses
		.map((clause) => clauseText(clause, { counters, lang, base }))
		.filter((text) => text !== '')
	return sentenceOf(parts, base || 'nl')
}

/**
 * The clauses as one capitalised, closed sentence.
 *
 * @param {Array<string>} parts The clauses.
 * @param {string} locale The language.
 * @return {string} The sentence.
 */
export function sentenceOf(parts, locale) {
	if (parts.length === 0) {
		return ''
	}
	const joined = listOf(parts, locale)
	const sentence = joined.charAt(0).toLocaleUpperCase(locale) + joined.slice(1)
	return /[.!?]$/.test(sentence) ? sentence : `${sentence}.`
}

/**
 * The counters a greeting clause may name, each returning its number.
 *
 * @param {object} cases What is counted (see `greetingCountsFor`).
 * @return {Object<string, function(): number>} The counters by `count` name.
 */
function greetingCounters(cases) {
	const { rows, collection, yourTurn, today, unread } = {
		rows: [],
		collection: null,
		yourTurn: [],
		today: new Date(),
		unread: 0,
		...cases,
	}
	const all = (Array.isArray(rows) ? rows : []).filter(Boolean)
	return {
		closedToday: () =>
			all.filter(
				(row) =>
					isClosedCase(row, collection)
					&& sameDay(row?.endDate ?? row?.closedAt, today),
			).length,
		yourTurn: () =>
			all.filter(
				(row) =>
					!isClosedCase(row, collection)
					&& waitsOn(row, { collection, yourTurn }),
			).length,
		unread: () => Math.max(0, Math.floor(Number(unread) || 0)),
	}
}

/**
 * One clause of the counted sentence, or '' when its count is zero.
 *
 * @param {object} clause The clause (`count`, `labels`).
 * @param {{counters: Object<string, function(): number>, lang: string, base: string}} context The counters, the page language and the language without its region.
 * @return {string} The clause text.
 */
function clauseText(clause, context) {
	const { counters, lang, base } = context
	const named = clause || {}
	const counter = counters[named.count]
	const count = counter ? counter() : 0
	if (count === 0) {
		return ''
	}
	return countedWording(wordingOf(named, { lang, base }), count)
}

/**
 * @param {object} wording The wording (`one`, `other`).
 * @param {number} count The count, not zero.
 * @return {string} The form for the count, with `{count}` filled.
 */
function countedWording(wording, count) {
	const form = count === 1 ? wording.one : wording.other
	return String(form || wording.one || '')
		.trim()
		.replace(/\{count\}/g, String(count))
}

/**
 * The wording of a clause in the page language, else its region-less
 * language, else the clause itself.
 *
 * @param {object} clause The clause (`labels`).
 * @param {{lang: string, base: string}} names The page language and the language without its region.
 * @return {object} The wording (`one`, `other`).
 */
function wordingOf(clause, names) {
	const { lang, base } = names
	const labels =
		clause.labels && typeof clause.labels === 'object' ? clause.labels : {}
	return labels[lang] || labels[base] || clause
}

/**
 * Clauses joined as the language joins a list ("a en b", "a, b and c").
 *
 * @param {Array<string>} parts The clauses.
 * @param {string} locale The language.
 * @return {string}
 */
function listOf(parts, locale) {
	try {
		return new Intl.ListFormat(locale, {
			style: 'long',
			type: 'conjunction',
		}).format(parts)
	} catch {
		return parts.join(', ')
	}
}

/**
 * Whether a case waits on the person: its turn value is one of `yourTurn`.
 *
 * @param {object} row The case row.
 * @param {{collection: object|null, yourTurn: Array<string>}} turn The collection (`turnField`) and the turn values.
 * @return {boolean}
 */
function waitsOn(row, turn) {
	const { collection, yourTurn } = turn
	const value = collection?.turnField ? row?.[collection.turnField] : undefined
	return (
		Array.isArray(yourTurn)
		&& value !== undefined
		&& value !== null
		&& yourTurn.map(String).includes(String(value))
	)
}

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is a non-empty string.
 */
function isDayText(value) {
	return typeof value === 'string' && value.trim() !== ''
}

/**
 * Whether a date ("2026-12-03" or a moment) falls on today's calendar day.
 *
 * @param {unknown} value The date.
 * @param {Date} today Today.
 * @return {boolean}
 */
function sameDay(value, today) {
	if (!isDayText(value) || !(today instanceof Date)) {
		return false
	}
	const pad = (number) => String(number).padStart(2, '0')
	const day = (date) =>
		`${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
	const text = value.trim()
	if (/^\d{4}-\d{2}-\d{2}$/.test(text)) {
		return text === day(today)
	}
	const moment = new Date(text)
	return !Number.isNaN(moment.getTime()) && day(moment) === day(today)
}
