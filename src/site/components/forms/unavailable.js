// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// unavailable.js: what a resident reads when a form takes no submissions
// right now (board FormNotAvailable): maintenance, replaced, full, not
// yet open or closed. The server decides the situation; this only words it.

import { formatTag, textLanguage } from '../../../shared/readingLanguage.js'

const ZONE = 'Europe/Amsterdam'

const WORDS = {
	nl: {
		maintenanceTitle: 'Dit formulier is even niet beschikbaar',
		window: '{day} van {from} tot {until} uur',
		windowSpan: 'van {from} tot {until} uur',
		workingOnNamed:
			'Wij werken aan het formulier {form}. Dat doen wij op {window}.',
		workingOn: 'Wij werken aan dit formulier. Dat doen wij op {window}.',
		workingOnSpanNamed:
			'Wij werken aan het formulier {form}. Dat doen wij {window}.',
		workingOnSpan: 'Wij werken aan dit formulier. Dat doen wij {window}.',
		draftKept: 'Was u al bezig? Uw opgeslagen antwoorden blijven bewaard.',
		continueAfter: 'Na {time} uur gaat u verder waar u was.',
		replacedTitle: 'Dit formulier is niet meer beschikbaar',
		replacedLine:
			'Wij gebruiken dit formulier niet meer. Er is een nieuw formulier voor hetzelfde verzoek.',
		replacedLink: 'Naar het nieuwe formulier',
		callOrMail: 'Liever bellen of mailen?',
		fullTitle: 'Er kunnen nu geen aanvragen meer bij',
		fullTotal: 'Alle {count} plekken zijn vergeven.',
		fullTotalNamed: 'Voor {form} zijn alle {count} plekken vergeven.',
		fixedPlaces:
			'Dit kan alleen bij formulieren met een vast aantal plekken, zoals een subsidie of een aanmelding.',
		toArea: 'Naar {area}',
		fullMonth: 'Het maximum van {count} aanvragen voor deze maand is bereikt.',
		fullYear: 'Het maximum van {count} aanvragen voor dit jaar is bereikt.',
		reopens: 'Vanaf {date} kunt u weer een aanvraag doen.',
		notYetOpenTitle: 'Dit formulier is nog niet beschikbaar',
		opensOn: 'Dit formulier opent op {date}.',
		closedTitle: 'Dit formulier is niet meer beschikbaar',
		contact: 'Heeft u een vraag? Neem dan contact met ons op.',
	},
	en: {
		maintenanceTitle: 'This form is briefly unavailable',
		window: '{day} from {from} to {until}',
		windowSpan: 'from {from} to {until}',
		workingOnNamed: 'We are working on the form {form}. We do this on {window}.',
		workingOn: 'We are working on this form. We do this on {window}.',
		workingOnSpanNamed:
			'We are working on the form {form}. We do this {window}.',
		workingOnSpan: 'We are working on this form. We do this {window}.',
		draftKept: 'Had you already started? Your saved answers are kept.',
		continueAfter: 'After {time} you continue where you left off.',
		replacedTitle: 'This form is no longer available',
		replacedLine:
			'We no longer use this form. There is a new form for the same request.',
		replacedLink: 'Go to the new form',
		callOrMail: 'Rather call or e-mail?',
		fullTitle: 'No more applications can be made right now',
		fullTotal: 'All {count} places have been taken.',
		fullTotalNamed: 'All {count} places for {form} have been taken.',
		fixedPlaces:
			'This only happens with forms that have a fixed number of places, such as a grant or a registration.',
		toArea: 'Go to {area}',
		fullMonth:
			'The maximum of {count} applications for this month has been reached.',
		fullYear:
			'The maximum of {count} applications for this year has been reached.',
		reopens: 'From {date} you can apply again.',
		notYetOpenTitle: 'This form is not available yet',
		opensOn: 'This form opens on {date}.',
		closedTitle: 'This form is no longer available',
		contact: 'Do you have a question? Please contact us.',
	},
}

/**
 * Fill `{name}` placeholders.
 *
 * @param {string} text The text.
 * @param {object} vars The values.
 * @return {string}
 */
function fill(text, vars) {
	return Object.keys(vars).reduce(
		(out, key) => out.split(`{${key}}`).join(String(vars[key])),
		text,
	)
}

/**
 * The language code Intl formats in.
 *
 * @param {string} locale `nl` or `en`.
 * @return {string}
 */
function intlLocale(locale) {
	return formatTag(locale)
}

/**
 * A `YYYY-MM-DD` calendar day written out with its weekday, e.g.
 * "dinsdag 5 januari 2027". The weekday is worked out from the date.
 *
 * @param {string} day The day.
 * @param {string} [locale] `nl` or `en`.
 * @return {string} The written day, or '' for anything that is not a day.
 */
export function longDay(day, locale = 'nl') {
	const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(day || ''))
	if (!match) {
		return ''
	}
	// Noon UTC lands on the same calendar day in Amsterdam all year.
	const moment = new Date(
		Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3]), 12),
	)
	return new Intl.DateTimeFormat(intlLocale(locale), {
		weekday: 'long',
		day: 'numeric',
		month: 'long',
		year: 'numeric',
		timeZone: ZONE,
	}).format(moment)
}

/**
 * A local `YYYY-MM-DDTHH:MM` moment split into its day and time.
 *
 * @param {string} value The moment.
 * @return {{day: string, time: string}|null}
 */
function localMoment(value) {
	const match = /^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2})/.exec(String(value || ''))
	return match ? { day: match[1], time: match[2] } : null
}

/**
 * The maintenance sentence: which form is worked on and when, on one day
 * with two times or across two days (board FormNotAvailable 1).
 *
 * @param {object} unavailable The situation.
 * @param {{words: object, locale: string}} reading The words and the locale.
 * @return {string} The sentence, or '' when the window cannot be read.
 */
function maintenanceLine(unavailable, { words, locale }) {
	const from = localMoment(unavailable.from)
	const until = localMoment(unavailable.until)
	if (!from || !until) {
		return ''
	}
	const form = formNameOf(unavailable)
	const sameDay = from.day === until.day
	const window = windowText({ from, until }, { words, locale })
	return fill(sentenceOf(words, { sameDay, named: Boolean(form) }), {
		form,
		window,
	})
}

/**
 * The window the form is out of reach, on one day or across days.
 *
 * @param {{from: object, until: object}} span The two moments.
 * @param {{words: object, locale: string}} page The words and the page language.
 * @return {string} The window in words.
 */
function windowText(span, page) {
	const { words, locale } = page
	const sameDay = span.from.day === span.until.day
	return fill(
		sameDay ? words.window : words.windowSpan,
		windowParts(span, { sameDay, locale }),
	)
}

/**
 * The words of the working-on sentence that fit the window.
 *
 * @param {object} words The words.
 * @param {{sameDay: boolean, named: boolean}} shape Whether the window sits on one day and whether the form has a name.
 * @return {string} The sentence template.
 */
function sentenceOf(words, shape) {
	const { sameDay, named } = shape
	if (sameDay) {
		return named ? words.workingOnNamed : words.workingOn
	}
	return named ? words.workingOnSpanNamed : words.workingOnSpan
}

/**
 * The values of the window text: one day with two times, or two days.
 *
 * @param {{from: {day: string, time: string}, until: {day: string, time: string}}} span The start and the end.
 * @param {{sameDay: boolean, locale: string}} shape Whether both sit on one day, and the page language.
 * @return {object} The values to fill in.
 */
function windowParts(span, shape) {
	const { from, until } = span
	const { sameDay, locale } = shape
	if (sameDay) {
		return { day: longDay(from.day, locale), from: from.time, until: until.time }
	}
	return {
		from: `${longDay(from.day, locale)} ${from.time}`,
		until: `${longDay(until.day, locale)} ${until.time}`,
	}
}

/**
 * The note under a maintenance window: the saved answers stay, and from
 * when the resident continues.
 *
 * @param {object} unavailable The situation.
 * @param {object} words The words.
 * @return {string}
 */
function maintenanceNote(unavailable, words) {
	const until = localMoment(unavailable.until)
	return until
		? `${words.draftKept} ${fill(words.continueAfter, { time: until.time })}`
		: words.draftKept
}

/**
 * The form's name the server sent with the situation, or ''.
 *
 * @param {object} unavailable The situation.
 * @return {string}
 */
function formNameOf(unavailable) {
	return String(unavailable.formName || '').trim()
}

/**
 * A route on this portal, or '' for anything that leaves it.
 *
 * @param {string} route The route.
 * @return {string}
 */
function inSiteRoute(route) {
	const value = String(route || '').trim()
	return value.startsWith('/') && !value.startsWith('//') && !value.includes('\\')
		? value
		: ''
}

/**
 * The line saying how many places a full form had.
 *
 * @param {object} unavailable The situation.
 * @param {object} words The words.
 * @return {string}
 */
function fullLine(unavailable, words) {
	const count = Number(unavailable.limit) || 0
	if (count < 1) {
		return ''
	}
	const form = formNameOf(unavailable)
	const total = form ? words.fullTotalNamed : words.fullTotal
	const text =
		{ month: words.fullMonth, year: words.fullYear }[unavailable.per] || total
	return fill(text, { count, form })
}

/**
 * The button to the resident's own area, when the portal has one.
 *
 * @param {object} site `accountLabel`, the own area's name.
 * @param {object} words The words.
 * @return {Array<object>}
 */
function areaAction(site, words) {
	const area = String(site?.accountLabel || '').trim()
	return area
		? [{ href: '/mijn', label: fill(words.toArea, { area }), kind: 'secondary' }]
		: []
}

/**
 * The link to the portal's contact page, when it names one.
 *
 * @param {object} site `contactRoute`, the contact page's route.
 * @param {object} words The words.
 * @return {Array<object>}
 */
function contactAction(site, words) {
	const href = inSiteRoute(site?.contactRoute)
	return href ? [{ href, label: words.callOrMail, kind: 'link' }] : []
}

/**
 * The icon per situation, as the board draws it: a wrench on warm for
 * maintenance, a struck circle on grey for a form that is gone, a calendar
 * clock on the primary tint for a form that is full or not open yet.
 */
const ICONS = {
	maintenance: {
		tone: 'warning',
		path: 'M22.61,19L13.53,9.91C14.46,7.57 14,4.81 12.09,2.91C9.79,0.61 6.21,0.4 3.66,2.26L7.5,6.11L6.08,7.5L2.25,3.69C0.39,6.23 0.6,9.82 2.9,12.11C4.76,13.97 7.47,14.46 9.79,13.59L18.9,22.7C19.29,23.09 19.92,23.09 20.31,22.7L22.61,20.4C23,20 23,19.39 22.61,19M19.61,20.59L10.15,11.13C9.54,11.58 8.86,11.85 8.15,11.95C6.79,12.15 5.36,11.74 4.32,10.7C3.37,9.76 2.93,8.5 3,7.26L6.09,10.35L10.33,6.11L7.24,3C8.5,2.95 9.73,3.39 10.68,4.33C11.76,5.41 12.17,6.9 11.92,8.29C11.8,9 11.5,9.66 11.04,10.25L20.5,19.7L19.61,20.59Z',
	},
	replaced: {
		tone: 'neutral',
		path: 'M12 2C17.5 2 22 6.5 22 12S17.5 22 12 22 2 17.5 2 12 6.5 2 12 2M12 4C10.1 4 8.4 4.6 7.1 5.7L18.3 16.9C19.3 15.5 20 13.8 20 12C20 7.6 16.4 4 12 4M16.9 18.3L5.7 7.1C4.6 8.4 4 10.1 4 12C4 16.4 7.6 20 12 20C13.9 20 15.6 19.4 16.9 18.3Z',
	},
	full: {
		tone: 'info',
		path: 'M15,13H16.5V15.82L18.94,17.23L18.19,18.53L15,16.69V13M19,8H5V19H9.67C9.24,18.09 9,17.07 9,16A7,7 0 0,1 16,9C17.07,9 18.09,9.24 19,9.67V8M5,21C3.89,21 3,20.1 3,19V5C3,3.89 3.89,3 5,3H6V1H8V3H16V1H18V3H19A2,2 0 0,1 21,5V11.1C22.24,12.36 23,14.09 23,16A7,7 0 0,1 16,23C14.09,23 12.36,22.24 11.1,21H5M16,11.15A4.85,4.85 0 0,0 11.15,16C11.15,18.68 13.32,20.85 16,20.85A4.85,4.85 0 0,0 20.85,16C20.85,13.32 18.68,11.15 16,11.15Z',
	},
}
ICONS.notYetOpen = ICONS.full
ICONS.closed = ICONS.replaced

/**
 * One situation's view with the parts the board draws: its icon, heading,
 * lines, the grey note and the actions.
 *
 * @param {string} situation The situation.
 * @param {object} parts `title`, `lines`, and optionally `note`, `actions`.
 * @return {object}
 */
function viewOf(situation, parts) {
	const actions = parts.actions || []
	return {
		situation,
		icon: ICONS[situation] || ICONS.closed,
		title: parts.title,
		lines: parts.lines.filter((line) => line !== ''),
		note: parts.note || '',
		actions,
		// The successor, kept for callers that read only the one link.
		link: primaryLink(actions),
	}
}

/**
 * @param {Array<{kind: string, href: string, label: string}>} actions The actions.
 * @return {{href: string, label: string}|null} The primary action as a link, or null.
 */
function primaryLink(actions) {
	const link = actions.find((action) => action.kind === 'primary')
	return link ? { href: link.href, label: link.label } : null
}

/**
 * Situation 1: maintenance, with its window, the admin's own text and the note.
 *
 * @param {object} unavailable The situation.
 * @param {{words: object, lang: string, site: object}} page The words, the language and the site.
 * @return {object}
 */
function maintenanceView(unavailable, page) {
	const { words, lang } = page
	return viewOf('maintenance', {
		title: words.maintenanceTitle,
		lines: [
			maintenanceLine(unavailable, { words, locale: lang }),
			String(unavailable.text || '').trim(),
		],
		note: maintenanceNote(unavailable, words),
	})
}

/**
 * Situation 2: replaced, with the successor on this portal as the primary
 * button; without one, the contact line.
 *
 * @param {object} unavailable The situation.
 * @param {{words: object, lang: string, site: object}} page The words, the language and the site's `accountLabel` and `contactRoute`.
 * @return {object}
 */
function replacedView(unavailable, page) {
	const { words, site } = page
	const href = inSiteRoute(unavailable.replacedBy)
	const contact = contactAction(site, words)
	const lines = [href ? words.replacedLine : words.contact]
	const actions = href
		? [{ href, label: words.replacedLink, kind: 'primary' }, ...contact]
		: contact
	return viewOf('replaced', { title: words.replacedTitle, lines, actions })
}

/**
 * Situation 3: full, with the count, the reopening day, the note and the
 * way to the own area.
 *
 * @param {object} unavailable The situation.
 * @param {{words: object, lang: string, site: object}} page The words, the language and the site's `accountLabel` and `contactRoute`.
 * @return {object}
 */
function fullView(unavailable, page) {
	const { words, lang, site } = page
	const reopens = longDay(unavailable.reopensOn, lang)
	return viewOf('full', {
		title: words.fullTitle,
		lines: [
			fullLine(unavailable, words),
			reopens ? fill(words.reopens, { date: reopens }) : '',
		],
		note: words.fixedPlaces,
		actions: areaAction(site, words),
	})
}

/**
 * Not open yet: the opening day.
 *
 * @param {object} unavailable The situation.
 * @param {{words: object, lang: string, site: object}} page The words, the language and the site.
 * @return {object}
 */
function notYetOpenView(unavailable, page) {
	const { words, lang } = page
	const opens = longDay(unavailable.opensOn, lang)
	return viewOf('notYetOpen', {
		title: words.notYetOpenTitle,
		lines: [opens ? fill(words.opensOn, { date: opens }) : ''],
	})
}

/**
 * Closed, and anything the page does not know: the contact line.
 *
 * @param {object} unavailable The situation.
 * @param {{words: object, lang: string, site: object}} page The words, the language and the site's `accountLabel` and `contactRoute`.
 * @return {object}
 */
function closedView(unavailable, page) {
	const { words, site } = page
	return viewOf('closed', {
		title: words.closedTitle,
		lines: [words.contact],
		actions: contactAction(site, words),
	})
}

const VIEWS = {
	maintenance: maintenanceView,
	replaced: replacedView,
	full: fullView,
	notYetOpen: notYetOpenView,
}

/**
 * What the page shows for a form that is not available.
 *
 * @param {object|null} unavailable The server's `unavailable`: `situation`, its details and the optional `formName`.
 * @param {string} [locale] `nl` or `en`.
 * @param {object} [site] The public site record: `accountLabel` and `contactRoute` give the actions.
 * @return {{situation: string, icon: {tone: string, path: string}, title: string, lines: Array<string>, note: string, actions: Array<{href: string, label: string, kind: string}>, link: {href: string, label: string}|null}|null}
 *
 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-a-form-opens-and-closes-on-set-dates-and-after-a-set-number-of-submissions-req-fgv-001
 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/tasks.md#t12
 */
export function unavailableView(unavailable, locale = 'nl', site = {}) {
	if (!unavailable || typeof unavailable !== 'object') {
		return null
	}
	const lang = textLanguage(locale)
	return viewBuilder(unavailable)(unavailable, { words: WORDS[lang], lang, site })
}

/**
 * @param {object} unavailable The server's `unavailable`.
 * @return {Function} The builder for its situation, the closed view for an unknown one.
 */
function viewBuilder(unavailable) {
	return VIEWS[String(unavailable.situation || '')] || closedView
}
