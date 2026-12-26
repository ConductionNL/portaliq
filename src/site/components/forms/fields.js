// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * The decisions behind the site's shared form field layer, without Vue, so
 * `node --test` asserts them on their own (tests/site-form-fields.spec.mjs).
 *
 * A date answer travels as one string per field: '' when nothing is typed,
 * `yyyy-mm-dd` when the three parts make a real date, and the typed parts as
 * `d-m-y` otherwise. The last shape never reaches a server: every renderer
 * checks it with `dateProblem()` before it sends.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-date-field-must-be-asked-as-day-month-and-year-req-smf-003
 */

import { readsEnglish } from '../../../shared/readingLanguage.js'
import { formatProblem } from './formats.js'

const ISO_DATE = /^(\d{4})-(\d{2})-(\d{2})$/

/**
 * Whether a number lies between two limits, both included.
 *
 * @param {number} n The number.
 * @param {[number, number]} limits The lowest and the highest allowed.
 * @return {boolean} True when it does.
 */
function isInRange(n, limits) {
	return n >= limits[0] && n <= limits[1]
}

/**
 * Whether three numbers make a real calendar date.
 *
 * @param {{day: number, month: number, year: number}} parts The day, the month (1 to 12) and the year (four digits).
 * @return {boolean} True for a date that exists.
 */
function realDate(parts) {
	const { day, month, year } = parts
	if (!isInRange(year, [1000, 9999]) || !isInRange(month, [1, 12]) || day < 1) {
		return false
	}
	const date = new Date(Date.UTC(year, month - 1, day))
	return isSameDay(date, { day, month, year })
}

/**
 * Whether a UTC date is the day, month and year given (no roll-over).
 *
 * @param {Date} date The date.
 * @param {{day: number, month: number, year: number}} wanted The day, the month (1 to 12) and the year.
 * @return {boolean} True when it is.
 */
function isSameDay(date, { day, month, year }) {
	return (
		date.getUTCFullYear() === year
		&& date.getUTCMonth() === month - 1
		&& date.getUTCDate() === day
	)
}

/**
 * The value one date group sends for its three typed parts.
 *
 * @param {string} day What is in the Dag box.
 * @param {string} month What is in the Maand box.
 * @param {string} year What is in the Jaar box.
 * @return {string} '' when all three are empty, `yyyy-mm-dd` for a real date, else `d-m-y` as typed.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-date-field-must-be-asked-as-day-month-and-year-req-smf-003
 */
export function dateValue(day, month, year) {
	const parts = [day, month, year].map((part) => String(part ?? '').trim())
	if (parts.every((part) => part === '')) {
		return ''
	}
	const [d, m, y] = parts
	if ([d, m, y].every((part) => /^\d+$/.test(part)) && y.length === 4) {
		const [dn, mn, yn] = [Number(d), Number(m), Number(y)]
		if (realDate({ day: dn, month: mn, year: yn })) {
			return `${y}-${String(mn).padStart(2, '0')}-${String(dn).padStart(2, '0')}`
		}
	}
	return `${d}-${m}-${y}`
}

/**
 * A whole date typed or pasted into one box, split into day, month and year;
 * null when the text is not a whole date. Reads `d-m-yyyy` with `-`, `/`, `.`
 * or a space between the parts, `yyyy-mm-dd`, and `ddmmyyyy`.
 *
 * @param {string} text What the box received.
 * @return {{day: string, month: string, year: string}|null} The parts, or null.
 *
 * @spec openspec/changes/archive/2026-11-29-resident-pages-live-round-3/specs/site-forms/spec.md#requirement-a-date-typed-or-pasted-whole-fills-day-month-and-year-req-rr3-001
 */
export function typedDate(text) {
	const value = String(text ?? '').trim()
	const dutch = /^(\d{1,2})[-/.\s]+(\d{1,2})[-/.\s]+(\d{4})$/.exec(value)
	if (dutch) {
		return { day: dutch[1], month: dutch[2], year: dutch[3] }
	}
	const iso = /^(\d{4})-(\d{1,2})-(\d{1,2})$/.exec(value)
	if (iso) {
		return { day: iso[3], month: iso[2], year: iso[1] }
	}
	const digits = /^(\d{2})(\d{2})(\d{4})$/.exec(value)
	if (digits) {
		return { day: digits[1], month: digits[2], year: digits[3] }
	}
	return null
}

/**
 * The three parts a date group shows for a value: an ISO date split into day,
 * month and year without leading zeros, or the `d-m-y` it typed earlier.
 *
 * @param {string} value The field's value.
 * @return {{day: string, month: string, year: string}} The parts.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-date-field-must-be-asked-as-day-month-and-year-req-smf-003
 */
export function dateParts(value) {
	const text = trimmedText(value)
	const iso = ISO_DATE.exec(text.slice(0, 10))
	return iso ? isoParts(iso) : typedParts(text)
}

/**
 * The parts of a matched ISO date, without leading zeros.
 *
 * @param {string[]} iso The `ISO_DATE` match: whole, year, month, day.
 * @return {{day: string, month: string, year: string}} The parts.
 */
function isoParts(iso) {
	const [, year, month, day] = iso
	return { day: String(Number(day)), month: String(Number(month)), year }
}

/**
 * A value as trimmed text; nothing becomes the empty text.
 *
 * @param {unknown} value The value.
 * @return {string} The trimmed text.
 */
function trimmedText(value) {
	return value === null || value === undefined ? '' : String(value).trim()
}

/**
 * The parts of a date typed earlier as `d-m-y`; anything after the second
 * dash belongs to the year.
 *
 * @param {string} text The value, trimmed.
 * @return {{day: string, month: string, year: string}} The parts.
 */
function typedParts(text) {
	const typed = text === '' ? [] : text.split('-')
	return {
		day: typed[0] || '',
		month: typed[1] || '',
		year: typed.slice(2).join('-'),
	}
}

/**
 * Whether a date field's value can be sent: empty, or a real `yyyy-mm-dd`.
 *
 * @param {string} value The field's value.
 * @return {boolean} True when the value is not a date the server can read.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-date-field-must-be-asked-as-day-month-and-year-req-smf-003
 */
export function dateProblem(value) {
	const text = String(value ?? '').trim()
	if (text === '') {
		return false
	}
	const iso = ISO_DATE.exec(text)
	if (!iso) {
		return true
	}
	return !realDate({
		day: Number(iso[3]),
		month: Number(iso[2]),
		year: Number(iso[1]),
	})
}

/**
 * Whether a form needs the sentence that explains "(niet verplicht)": only
 * when it mixes required and optional fields.
 *
 * @param {boolean[]} requiredFlags One flag per visible field.
 * @return {boolean} True when some fields are required and some are not.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-site-form-must-mark-the-fields-that-are-not-required-req-smf-001
 */
export function explainsOptional(requiredFlags) {
	const flags = Array.isArray(requiredFlags) ? requiredFlags : []
	return flags.some((flag) => flag === true) && flags.some((flag) => flag !== true)
}

/**
 * The entries of an error summary: one per field with a message, in the
 * order the fields stand on the form. A message for a field the form does
 * not show is listed last, without a target, so it is never lost.
 *
 * @param {string[]} order The field names in form order.
 * @param {Record<string, string>} errors The message per field.
 * @param {(field: string) => string} targetOf The element id a link focuses.
 * @return {Array<{field: string, target: string, message: string}>} The entries.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
 */
export function summaryEntries(order, errors, targetOf) {
	const messages = errors || {}
	const known = (Array.isArray(order) ? order : []).filter(
		(field) => typeof messages[field] === 'string' && messages[field] !== '',
	)
	const loose = Object.keys(messages).filter(
		(field) =>
			!known.includes(field)
			&& typeof messages[field] === 'string'
			&& messages[field] !== '',
	)
	return [
		...known.map((field) => ({
			field,
			target: targetOf(field),
			message: messages[field],
		})),
		...loose.map((field) => ({ field, target: '', message: messages[field] })),
	]
}

/**
 * The layer's words for the blocks that speak Dutch only (the published
 * intake form and the landing page form carry Dutch defaults, not a
 * translator). The action forms translate the English keys in
 * src/shared/i18n instead.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-site-form-must-mark-the-fields-that-are-not-required-req-smf-001
 */
export const DUTCH = Object.freeze({
	optional: '(niet verplicht)',
	optionalNote: 'Een veld zonder "niet verplicht" moet u invullen.',
	summaryHeading: 'Er ontbreekt nog iets',
	oneError: 'Er is 1 fout',
	manyErrors: 'Er zijn {count} fouten',
	summaryIntro: 'Vul dit aan. Daarna kunt u verder.',
	titlePrefix: 'Fout: ',
	required: '{field} is verplicht.',
	date: '{field}: vul een geldige datum in, bijvoorbeeld 1 3 2026.',
	dateHint: 'Bijvoorbeeld 1 3 2026',
	timeHint: 'Uur en minuten, bijvoorbeeld 14:30.',
	addressHint:
		'U vult uw postcode en huisnummer in. Wij zoeken de straat en plaats erbij.',
	progress: 'Voortgang',
	stepOf: 'Stap {n} van {m}',
	stepHeading: 'Stap {n} van {m}: {title}',
	showSteps: 'Toon alle stappen',
	hideSteps: 'Verberg de stappen',
	stepDone: 'Klaar',
	stepCurrent: 'Huidige stap',
	stepTodo: 'Nog te doen',
	tasksLabel: 'Onderdelen van de aanvraag',
	tasksDone: '{n} van {m} onderdelen klaar',
	taskNow: 'Bezig',
	taskTodo: 'Nog doen',
	taskAfter: 'Daarna',
	partOf: 'Onderdeel {n} van {m}',
	previousStep: 'Vorige stap',
	nextStep: 'Volgende stap',
	checkAndSend: 'Controleren en versturen',
	otherQuestions: 'Overige vragen',
	change: 'Wijzigen',
	changeStep: 'Stap {n} wijzigen',
	notAnswered: 'Niet ingevuld',
	mailedTo:
		'Wij hebben een bevestiging gestuurd naar {email}, met een samenvatting van uw aanvraag. Geen mail gezien? Kijk ook bij uw ongewenste e-mail.',
	whatNow: 'Wat gebeurt er nu?',
	statusTitle: 'Status van uw aanvraag',
	statusNote: 'Deze regels ziet u alleen als ze voor uw aanvraag gelden.',
	print: 'Deze pagina printen',
	myCases: 'Naar mijn zaken',
	yourCase: 'Naar uw zaak',
	overview: 'Naar het overzicht',
	doneHelp:
		'Een vraag over uw verzoek? Noem uw kenmerk als u ons belt op {phone}, of stuur een bericht via Mijn zaken.',
	doneHelpCall:
		'Een vraag over uw verzoek? Noem uw kenmerk als u ons belt op {phone}.',
	statementRequired: 'Vink deze verklaring aan voordat u verstuurt.',
	stepStatementRequired: 'Vink deze verklaring aan om verder te gaan.',
	cardsLabel: 'Meer over dit formulier',
	decisionDown: 'Er is een storing bij een koppeling. Uw antwoorden zijn bewaard.',
	retry: 'Opnieuw proberen',
	sendFailed:
		'Het versturen is niet gelukt. Uw antwoorden staan nog in dit formulier.',
	errorCode: 'Foutcode: {code}. Noem deze code als u ons belt.',
	fetchDownTitle: 'Er is een storing',
	fetchDown:
		'Wij kunnen uw gegevens nu niet ophalen bij een ander systeem. Daardoor kunt u dit formulier nu niet afmaken. Probeer het later opnieuw.',
	draftKept: 'Uw concept blijft bewaard',
	toArea: 'Naar {area}',
	notCalculated: 'Nog niet te berekenen',
	feeLine: 'Deze aanvraag kost {amount}.',
	payNow: 'Betaal {amount} nu',
	paid: 'Betaald',
	unpaid: 'Nog niet betaald',
	paymentFailed: 'De betaling is mislukt',
	paymentUnknown: 'Wij kunnen de betaling nu nog niet tonen',
	payUnavailable: 'U kunt nu niet betalen. Probeer het later opnieuw.',
	signInFee: 'Voor deze aanvraag betaalt u {amount} leges.',
	signInFirst: 'Log eerst in.',
	receivedOn: 'Ontvangen op {date}.',
	termStartsOn: 'De termijn begint op {date}.',
	firstWorkingDay:
		'Uw aanvraag kwam binnen buiten onze openingstijden, daarom start de termijn op de eerstvolgende werkdag.',
	decisionBy: 'U krijgt uiterlijk {date} een besluit.',
	dateLocale: 'nl-NL',
})

/**
 * The same words in English, for a form on a page whose language is English
 * (zuidwaard-quote-form follow-up: the form in the reader's language). Keys
 * match DUTCH one for one.
 *
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-published-form-reads-in-the-pages-language
 */
export const ENGLISH = Object.freeze({
	optional: '(optional)',
	optionalNote: 'Fill in every field that does not say "optional".',
	summaryHeading: 'Something is still missing',
	oneError: 'There is 1 error',
	manyErrors: 'There are {count} errors',
	summaryIntro: 'Complete this. Then you can go on.',
	titlePrefix: 'Error: ',
	required: '{field} is required.',
	date: '{field}: enter a valid date, for example 1 3 2026.',
	dateHint: 'For example 1 3 2026',
	timeHint: 'Hours and minutes, for example 14:30.',
	addressHint:
		'Enter your postcode and house number. We look up the street and town.',
	progress: 'Progress',
	stepOf: 'Step {n} of {m}',
	stepHeading: 'Step {n} of {m}: {title}',
	showSteps: 'Show all steps',
	hideSteps: 'Hide the steps',
	stepDone: 'Done',
	stepCurrent: 'Current step',
	stepTodo: 'To do',
	tasksLabel: 'Parts of the application',
	tasksDone: '{n} of {m} parts done',
	taskNow: 'In progress',
	taskTodo: 'To do',
	taskAfter: 'After that',
	partOf: 'Part {n} of {m}',
	previousStep: 'Previous step',
	nextStep: 'Next step',
	checkAndSend: 'Check and send',
	otherQuestions: 'Other questions',
	change: 'Change',
	changeStep: 'Change step {n}',
	notAnswered: 'Not filled in',
	mailedTo:
		'We sent a confirmation to {email}, with a summary of your request. No mail? Look in your junk mail too.',
	whatNow: 'What happens now?',
	statusTitle: 'Status of your request',
	statusNote: 'You only see these lines when they apply to your request.',
	print: 'Print this page',
	myCases: 'To my cases',
	yourCase: 'Go to your case',
	overview: 'Go to the overview',
	doneHelp:
		'A question about your request? Mention your reference when you call us on {phone}, or send a message from My cases.',
	doneHelpCall:
		'A question about your request? Mention your reference when you call us on {phone}.',
	statementRequired: 'Tick this statement before you send.',
	stepStatementRequired: 'Tick this statement to go on.',
	cardsLabel: 'More about this form',
	decisionDown: 'A connection has a fault. Your answers are kept.',
	retry: 'Try again',
	sendFailed: 'Sending did not work. Your answers are still in this form.',
	errorCode: 'Error code: {code}. Mention this code when you call us.',
	fetchDownTitle: 'There is a fault',
	fetchDown:
		'We cannot fetch your details from another system right now, so you cannot finish this form now. Please try again later.',
	draftKept: 'Your draft is kept',
	toArea: 'To {area}',
	notCalculated: 'Cannot be calculated yet',
	feeLine: 'This request costs {amount}.',
	payNow: 'Pay {amount} now',
	paid: 'Paid',
	unpaid: 'Not paid yet',
	paymentFailed: 'The payment failed',
	paymentUnknown: 'We cannot show the payment yet',
	payUnavailable: 'You cannot pay right now. Please try again later.',
	signInFee: 'This request costs a fee of {amount}.',
	signInFirst: 'Log in first.',
	receivedOn: 'Received on {date}.',
	termStartsOn: 'The term starts on {date}.',
	firstWorkingDay:
		'Your request came in outside our opening hours, so the term starts on the next working day.',
	decisionBy: 'You get a decision by {date} at the latest.',
	dateLocale: 'en-GB',
})

/**
 * The form layer's words for a page language: Dutch for `nl` (and an empty
 * language), else English, so a French or German page never reads Dutch.
 *
 * @param {string|undefined} lang The page's language, such as `en`, `nl` or `fr`.
 * @return {object} DUTCH or ENGLISH.
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-published-form-reads-in-the-pages-language
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-language-a-site-module-does-not-carry-reads-english-req-sfg-001
 */
export function formWords(lang) {
	return readsEnglish(lang) ? ENGLISH : DUTCH
}

/**
 * The error summary's heading: a failed step counts its errors ("Er is 1
 * fout", "Er zijn 3 fouten"), a failed send reads "Er ontbreekt nog iets".
 *
 * @param {{count: number, step: boolean}} failed How many errors, and whether a step failed rather than the send.
 * @param {{summaryHeading: string, oneError: string, manyErrors: string}} text The form's words.
 * @return {string} The heading.
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
 */
export function summaryHeadingOf(failed, text) {
	if (!failed.step) {
		return text.summaryHeading
	}
	if (failed.count === 1) {
		return text.oneError
	}
	return text.manyErrors.split('{count}').join(String(failed.count))
}

/**
 * The client-side errors of a form of plain field descriptions: a required
 * field left empty, or a date that is not a real date. The server checks the
 * whole submission again; this only spares the resident a round trip.
 *
 * @param {Array<{name: string, label: string, required: boolean, date: boolean}>} fields The visible fields.
 * @param {Record<string, string>} values The values per field name.
 * @param {{required: string, date: string}} [text] The messages, with `{field}`.
 * @return {Record<string, string>} The message per field; empty when all is well.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
 */
export function plainFieldErrors(fields, values, text = DUTCH) {
	const errors = {}
	for (const field of Array.isArray(fields) ? fields : []) {
		const value = trimmedValue(values, field.name)
		const problem = plainFieldProblem(field, { value, text })
		if (problem) {
			errors[field.name] = problem
		}
	}
	return errors
}

/**
 * The typed value of a field, trimmed; '' when it has none.
 *
 * @param {Record<string, string>|null} values The values per field name.
 * @param {string} name The field name.
 * @return {string} The value.
 */
function trimmedValue(values, name) {
	return String((values || {})[name] ?? '').trim()
}

/**
 * What is wrong with one plain field's value: required and empty, not a
 * real date, or not in its format; '' or null when it is fine.
 *
 * @param {{name: string, label: string, required: boolean, date: boolean, format?: string}} field The field.
 * @param {{value: string, text: {required: string, date: string}}} check The trimmed value and the messages.
 * @return {string|null} The message, or '' / null.
 */
function plainFieldProblem(field, check) {
	if (check.value === '') {
		return field.required === true
			? withField(check.text.required, field.label)
			: ''
	}
	if (field.date === true && dateProblem(check.value)) {
		return withField(check.text.date, field.label)
	}
	return formatProblem(field.format, check.value)
}

/**
 * A message with the field's label in every `{field}`.
 *
 * @param {string} message The message.
 * @param {string} label The field's label.
 * @return {string} The message.
 */
function withField(message, label) {
	return message.split('{field}').join(label)
}

/**
 * A local date as `yyyy-mm-dd`, in the resident's own time zone.
 *
 * @param {Date} date The date.
 * @return {string} The ISO date.
 */
function localIso(date) {
	return [
		String(date.getFullYear()),
		String(date.getMonth() + 1).padStart(2, '0'),
		String(date.getDate()).padStart(2, '0'),
	].join('-')
}

/**
 * The named days a `dateChoices` field offers: today, then the next working
 * days (Monday to Friday) until there are `count`. Each day is a name and
 * its date, as the wilgenboom/MobielDetail board draws them: "Vandaag" over
 * "Maandag 5 oktober", "Morgen" over "Dinsdag 6 oktober"; a later day reads
 * its date alone.
 *
 * @param {Date} now The moment the form opened.
 * @param {{count?: number, locale?: string, todayWord?: string, tomorrowWord?: string, wholeDayWords?: string}} [ask] How many days (1 to 5), the site's language, the words for today and tomorrow, and the whole-day words after today's date.
 * @return {Array<{value: string, label: string, description: string}>} The days, today first.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
 * @spec openspec/specs/site-forms/spec.md#requirement-a-choice-card-may-carry-a-second-line
 */
export function namedDays(now, ask = {}) {
	const today = new Date(now.getFullYear(), now.getMonth(), now.getDate())
	return workingDaysFrom(today, dayCount(ask.count)).map((date) =>
		namedDay(date, { today, ask }),
	)
}

/**
 * How many named days a field asks for: 1 to 5, else 2.
 *
 * @param {unknown} count The declared count.
 * @return {number}
 */
function dayCount(count) {
	return Number.isInteger(count) && count >= 1 && count <= 5 ? count : 2
}

/**
 * Today and the next working days (Monday to Friday), `total` in all.
 *
 * @param {Date} today Today at midnight.
 * @param {number} total How many days.
 * @return {Array<Date>}
 */
function workingDaysFrom(today, total) {
	const days = [today]
	const day = new Date(today)
	while (days.length < total) {
		day.setDate(day.getDate() + 1)
		if (day.getDay() % 6 !== 0) {
			days.push(new Date(day))
		}
	}
	return days
}

/**
 * One named day: its name and its date in the site's language. Today's date
 * says it is the whole day ("Maandag 5 oktober, de hele dag").
 *
 * @param {Date} date The day.
 * @param {{today: Date, ask: object}} context Today and the words asked for.
 * @return {{value: string, label: string, description: string}} The day.
 * @spec openspec/specs/site-forms/spec.md#requirement-today-reads-as-the-whole-day
 */
function namedDay(date, { today, ask }) {
	const offset = Math.round((date - today) / 86400000)
	const words = dayWords(ask)
	const full = fullDate(date, ask.locale)
	if (!words.names[offset]) {
		return { value: localIso(date), label: full, description: '' }
	}
	const allDay = offset === 0 ? `, ${words.allDay}` : ''
	return {
		value: localIso(date),
		label: words.names[offset],
		description: full + allDay,
	}
}

/**
 * The words of the named days: today and tomorrow, and the whole-day words
 * after today's date; Dutch unless asked otherwise.
 *
 * @param {{todayWord?: string, tomorrowWord?: string, wholeDayWords?: string}} ask The words asked for.
 * @return {{names: Array<string>, allDay: string}}
 * @spec openspec/specs/site-forms/spec.md#requirement-today-reads-as-the-whole-day
 */
function dayWords(ask) {
	return {
		names: [ask.todayWord || 'Vandaag', ask.tomorrowWord || 'Morgen'],
		allDay: ask.wholeDayWords || 'de hele dag',
	}
}

/**
 * @param {unknown} options The field's options.
 * @return {{timed: Array<{option: object, at: Date}>, loose: Array<object>}} The options with a readable start, and those without.
 */
function splitTimed(options) {
	const timed = []
	const loose = []
	for (const option of Array.isArray(options) ? options : []) {
		const at = startOf(option)
		if (at) {
			timed.push({ option, at })
		} else if (option) {
			loose.push(option)
		}
	}
	return { timed, loose }
}

/**
 * @param {object|null} option An option.
 * @return {Date|null} Its start, or null when it has no readable `startsAt`.
 */
function startOf(option) {
	if (typeof option?.startsAt !== 'string') {
		return null
	}
	const at = new Date(option.startsAt)
	return Number.isNaN(at.getTime()) ? null : at
}

/**
 * Timed options in start order, grouped under the day they fall on.
 *
 * @param {Array<{option: object, at: Date}>} timed The options with their start.
 * @param {string} lang The site's language.
 * @return {Array<{key: string, label: string, times: Array<object>}>} The days.
 */
function groupByDay(timed, lang) {
	const days = []
	for (const { option, at } of [...timed].sort((a, b) => a.at - b.at)) {
		const key = localIso(at)
		if (days.length === 0 || days[days.length - 1].key !== key) {
			days.push({ key, label: fullDate(at, lang), times: [] })
		}
		days[days.length - 1].times.push(timeOf(option, clockTime(at, lang)))
	}
	return days
}

/**
 * A field's timed options grouped under the day they fall on, days and times
 * in start order (`widget: timeChoices`). Each day reads as its weekday, day
 * and month ("Dinsdag 13 oktober"), each time as its hour and minute in the
 * site's language ("16:30 uur" in Dutch). An option without a readable
 * `startsAt` goes in a last group without a day.
 *
 * @param {Array<{value: unknown, label: string, startsAt?: string, description?: string}>} options The field's options.
 * @param {string} [locale] The site's language.
 * @return {Array<{key: string, label: string, times: Array<{value: string, label: string, description: string}>}>}
 * @spec openspec/changes/archive/2026-12-04-a-message-carries-its-answer-form/tasks.md#t3
 */
export function timeDays(options, locale) {
	const lang = locale || 'nl'
	const { timed, loose } = splitTimed(options)
	const days = groupByDay(timed, lang)
	if (loose.length > 0) {
		days.push({
			key: '',
			label: '',
			times: loose.map((option) => timeOf(option, String(option.label ?? ''))),
		})
	}
	return days
}

/**
 * The words a button uses for a chosen time: its weekday and its clock time
 * ("Dinsdag 16:30 uur"), as board vaartveld/Berichten's "Dinsdag 16:30 uur
 * vastleggen"; '' when the value is no timed option.
 *
 * @param {Array<{value: unknown, startsAt?: string}>} options The field's options.
 * @param {string} value The chosen value.
 * @param {string} [locale] The site's language.
 * @return {string}
 * @spec openspec/changes/archive/2026-12-04-the-chosen-time-names-the-button/tasks.md#t1
 */
export function chosenTimeWords(options, value, locale) {
	const lang = locale || 'nl'
	const option = (Array.isArray(options) ? options : []).find(
		(o) => o && String(o.value) === String(value),
	)
	const at =
		typeof option?.startsAt === 'string' ? new Date(option.startsAt) : null
	if (!at || Number.isNaN(at.getTime())) {
		return ''
	}
	const day = new Intl.DateTimeFormat(lang, { weekday: 'long' }).format(at)
	return `${day.charAt(0).toUpperCase() + day.slice(1)} ${clockTime(at, lang)}`
}

/**
 * One time card.
 *
 * @param {object} option The option.
 * @param {string} label The card's label.
 * @return {{value: string, label: string, description: string}}
 */
function timeOf(option, label) {
	return {
		value: String(option.value),
		label,
		description:
			typeof option.description === 'string' ? option.description : '',
	}
}

/**
 * A moment's hour and minute; Dutch adds "uur" ("16:30 uur").
 *
 * @param {Date} at The moment.
 * @param {string} locale The site's language.
 * @return {string}
 */
function clockTime(at, locale) {
	const nl = String(locale).toLowerCase().startsWith('nl')
	const text = new Intl.DateTimeFormat(nl ? 'nl' : locale, {
		hour: '2-digit',
		minute: '2-digit',
	}).format(at)
	return nl ? `${text} uur` : text
}

/**
 * A date as its weekday, day and month, with a capital ("Maandag 5 oktober").
 *
 * @param {Date} date The day.
 * @param {string} [locale] The site's language.
 * @return {string}
 */
function fullDate(date, locale) {
	const text = new Intl.DateTimeFormat(locale || 'nl', {
		weekday: 'long',
		day: 'numeric',
		month: 'long',
	}).format(date)
	return text.charAt(0).toUpperCase() + text.slice(1)
}

/**
 * Split a field's options into the cards and the rest. Without a subset
 * every option is a card. With `choiceOptions` the cards are those options
 * in that order (values the field does not offer are skipped), and the rest
 * go behind the "other" card.
 *
 * @param {Array<{value: string, label: string}>} options The field's options.
 * @param {string[]|undefined} choiceOptions The subset to show as cards.
 * @return {{cards: Array<{value: string, label: string}>, rest: Array<{value: string, label: string}>}} The split.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
 */
export function choiceSplit(options, choiceOptions) {
	const list = Array.isArray(options) ? options : []
	const subset = Array.isArray(choiceOptions) ? choiceOptions.map(String) : []
	const cards = subset
		.map((value) => list.find((option) => String(option.value) === value))
		.filter(Boolean)
	if (cards.length === 0) {
		return { cards: list, rest: [] }
	}
	return {
		cards,
		rest: list.filter((option) => !subset.includes(String(option.value))),
	}
}

/**
 * The highest count a stepper allows.
 *
 * @param {number} max The declared highest count.
 * @param {number} low The lowest count.
 * @return {number} The declared one when it is usable, else 99 at least.
 */
function highestCount(max, low) {
	return Number.isInteger(max) && max >= low ? max : Math.max(low, 99)
}

/**
 * The value a count stepper sends: a whole number between `min` and `max`.
 * An empty or unreadable value becomes `min`.
 *
 * @param {string|number} value The typed or stepped value.
 * @param {number} min The lowest count.
 * @param {number} max The highest count.
 * @return {string} The count, as the form sends it.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-a-count-with-a-stepper
 */
export function countValue(value, min, max) {
	const low = Number.isInteger(min) ? min : 1
	const high = highestCount(max, low)
	const n = Number.parseInt(String(value ?? '').trim(), 10)
	if (Number.isNaN(n)) {
		return String(low)
	}
	return String(Math.min(high, Math.max(low, n)))
}

/**
 * The unit in the form that fits a count.
 *
 * @param {{one?: string, other?: string}|null} unit The unit in its two forms.
 * @param {number} n The count.
 * @return {string|undefined} The word.
 */
function unitWord(unit, n) {
	const forms = unit && typeof unit === 'object' ? unit : {}
	return n === 1 ? forms.one : forms.other
}

/**
 * The line under a count stepper: "3 deelnemers", and with a price label
 * "3 deelnemers × [PRIJS]".
 *
 * @param {string|number} value The count.
 * @param {{one?: string, other?: string}} unit The unit in its two forms.
 * @param {string} priceLabel The price per unit as authored text, or ''.
 * @return {string} The line, or '' without a unit.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-a-count-with-a-stepper
 */
export function countLine(value, unit, priceLabel) {
	const n = Number.parseInt(String(value ?? ''), 10)
	const word = unitWord(unit, n)
	if (Number.isNaN(n) || !isFilledText(word)) {
		return ''
	}
	const line = `${n} ${word}`
	return isFilledText(priceLabel) ? `${line} × ${priceLabel}` : line
}

/**
 * Whether a value is a string with something in it.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a non-empty string.
 */
function isFilledText(value) {
	return typeof value === 'string' && value !== ''
}

/**
 * The words a visitor sees for a select option: the field's `optionLabels`
 * entry, or the option itself. The option is what the form sends.
 *
 * @param {object} field One declared form field.
 * @param {string} option One of its options.
 * @return {string} The words to show.
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-select-field-shows-words-for-its-stored-values
 */
export function optionLabel(field, option) {
	const labels = field && field.optionLabels
	return labels && typeof labels[option] === 'string' && labels[option] !== ''
		? labels[option]
		: option
}

/**
 * Whether a choice field draws its options as radio cards rather than a
 * select: it says `display: 'cards'` and offers options. A card carries the
 * option's explanation on a second line (board rijkshuisstijl/PtForm).
 *
 * @param {object} field One declared form field.
 * @return {boolean} True when the field shows cards.
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-choice-field-may-show-its-options-as-cards
 */
export function showsChoiceCards(field) {
	return (
		Boolean(field)
		&& field.display === 'cards'
		&& Array.isArray(field.options)
		&& field.options.length > 0
	)
}

/**
 * The options of a choice field as cards. An option may be a plain value,
 * shown with its `optionLabels` words and its `optionDescriptions` line, or
 * an object `{value, label, description}`. The value is what the form sends.
 *
 * @param {object} field One declared form field.
 * @return {Array<{value: string, label: string, description: string}>} The cards.
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-choice-field-may-show-its-options-as-cards
 */
export function choiceCardOptions(field) {
	const options = field && Array.isArray(field.options) ? field.options : []
	return options.map((option) => choiceCard(field, option))
}

/**
 * One option of a choice field as a card.
 *
 * @param {object} field One declared form field.
 * @param {unknown} option A plain value or an object `{value, label, description}`.
 * @return {{value: string, label: string, description: string}} The card.
 */
function choiceCard(field, option) {
	const lines = (field && field.optionDescriptions) || {}
	if (option !== null && typeof option === 'object') {
		return objectCard(option, lines)
	}
	const value = String(option)
	return {
		value,
		label: optionLabel(field, value),
		description: typeof lines[value] === 'string' ? lines[value] : '',
	}
}

/**
 * An option given as an object `{value, label, description}` as a card.
 *
 * @param {object} option The option.
 * @param {Record<string, string>} lines The field's `optionDescriptions`.
 * @return {object} The card.
 */
function objectCard(option, lines) {
	const value = String(option.value ?? '')
	return {
		...option,
		value,
		label: String(option.label ?? value),
		description: String(option.description ?? lines[value] ?? ''),
	}
}

/**
 * Whether a choice field draws its options as a plain list of radio buttons
 * under its question: it says `display: 'radios'` and offers options (board
 * zuidwaard/PtQuote, "Hoe verwarm je nu?"). The options read as
 * `choiceCardOptions` gives them; a description is not drawn.
 *
 * @param {object} field One declared form field.
 * @return {boolean} True when the field shows radio buttons.
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-choice-field-may-show-its-options-as-a-radio-list
 */
export function showsRadios(field) {
	return (
		Boolean(field)
		&& field.display === 'radios'
		&& Array.isArray(field.options)
		&& field.options.length > 0
	)
}

/**
 * Whether a field is one tick: `type: 'checkbox'`, its label the sentence
 * beside the box, its answer true or false (board zuidwaard/PtQuote).
 *
 * @param {object} field One declared form field.
 * @return {boolean} True for a tick.
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-field-may-be-one-tick
 */
export function isTick(field) {
	return Boolean(field) && field.type === 'checkbox'
}

/**
 * The fields a form asks: the shown fields, less those the page already
 * gave (`preset`). A one-page form and every step of a stepped form ask the
 * same way, so a preset field is filled in and never drawn as an input.
 *
 * @param {string[]} fields The fields of the form or of its current step.
 * @param {(field: string) => boolean} isShown Whether the action shows the field.
 * @param {object} preset The values the page gives, by field.
 * @return {string[]} The fields to draw.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */
export function askedFields(fields, isShown, preset) {
	const given = preset && typeof preset === 'object' ? preset : {}
	return (fields || []).filter((field) => isShown(field) && !(field in given))
}
