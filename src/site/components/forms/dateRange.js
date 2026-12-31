// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * One date question that fills a first and a last day (REQ-SDR-001). A
 * `dateChoices` field naming a `rangeEnd` asks both: a named day or another
 * day is a one-day answer, "Meerdere dagen" asks the first and the last day.
 * The end field is not drawn on its own; a one-day answer sends the same day
 * as its end, unless `openEndWhen` holds (an illness that is not over yet),
 * when the end is left out.
 *
 * Pure functions, so `node --test tests/date-range-answer.spec.mjs` asserts
 * them without Vue.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */

/** A whole `yyyy-mm-dd` date, which compares as text. */
const ISO_DAY = /^\d{4}-\d{2}-\d{2}$/

/**
 * @param {object} action The action.
 * @return {Record<string, object>} Its field configs, never null.
 */
function configsOf(action) {
	return (action && action.fieldConfigs) || {}
}

/**
 * The field a named-days field fills as its last day, or ''.
 *
 * @param {object} config The start field's config.
 * @return {string} The end field.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */
export function rangeEndOf(config) {
	return config
		&& config.widget === 'dateChoices'
		&& typeof config.rangeEnd === 'string'
		? config.rangeEnd
		: ''
}

/**
 * The start field of every range, by its end field.
 *
 * @param {object} action The action.
 * @return {Record<string, string>} The start field per end field.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */
export function rangeStarts(action) {
	const starts = {}
	for (const [field, config] of Object.entries(configsOf(action))) {
		const end = rangeEndOf(config)
		if (end !== '' && end !== field) {
			starts[end] = field
		}
	}
	return starts
}

/**
 * Whether a field is the last day of another field's range, and so is not
 * drawn on its own.
 *
 * @param {object} action The action.
 * @param {string} field The field.
 * @return {boolean} True for a range end.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */
export function isRangeEnd(action, field) {
	return Object.hasOwn(rangeStarts(action), field)
}

/**
 * Whether a one-day answer leaves the end empty: the field `openEndWhen`
 * names holds one of its values.
 *
 * @param {object} config The start field's config.
 * @param {Record<string, string>} values The typed values.
 * @return {boolean} True when the end stays open.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */
export function isOpenEnded(config, values) {
	const open = config && config.openEndWhen
	if (!open || typeof open.field !== 'string' || !Array.isArray(open.values)) {
		return false
	}
	return open.values.includes(answerOf(values, open.field))
}

/**
 * The typed answer of a field, '' when it has none.
 *
 * @param {Record<string, string>|null} values The typed values.
 * @param {string} field The field.
 * @return {string} The answer.
 */
function answerOf(values, field) {
	return String((values || {})[field] ?? '')
}

/**
 * The body with every range's end filled: an end left empty gets its start
 * day, unless the end stays open.
 *
 * @param {object} action The action.
 * @param {Record<string, string>} values The typed values.
 * @param {Record<string, unknown>} body The body built so far.
 * @return {Record<string, unknown>} The body.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */
export function withRangeEnds(action, values, body) {
	const filled = { ...body }
	for (const [end, start] of Object.entries(rangeStarts(action))) {
		const config = configsOf(action)[start]
		const hasStart = filled[start] !== undefined
		if (hasStart && filled[end] === undefined && !isOpenEnded(config, values)) {
			filled[end] = filled[start]
		}
	}
	return filled
}

/**
 * The errors with each range's end shown on its question: an end's own error
 * moves to the start field, and a last day before the first day is refused.
 *
 * @param {object} action The action.
 * @param {Record<string, string>} values The typed values.
 * @param {Record<string, string>} errors The errors per field.
 * @param {{translate: (key: string, vars?: object) => string, labelOf: (field: string) => string}} words The translator and the label of a field.
 * @return {Record<string, string>} The errors.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */
export function rangeErrors(action, values, errors, words) {
	const out = { ...errors }
	for (const [end, start] of Object.entries(rangeStarts(action))) {
		const own = out[end]
		delete out[end]
		const error = out[start] ?? own ?? orderError(values, { start, end }, words)
		if (error !== undefined) {
			out[start] = error
		}
	}
	return out
}

/**
 * Whether the last day is a real day before the first day.
 *
 * @param {string} first The first day.
 * @param {string} last The last day.
 * @return {boolean} True when both are days and the last is earlier.
 */
function isBackwards(first, last) {
	return ISO_DAY.test(first) && ISO_DAY.test(last) && last < first
}

/**
 * The refusal of a last day before the first day, or undefined.
 *
 * @param {Record<string, string>} values The typed values.
 * @param {{start: string, end: string}} range The start and the end field.
 * @param {{translate: (key: string, vars?: object) => string, labelOf: (field: string) => string}} words The translator and the label of a field.
 * @return {string|undefined} The message.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */
function orderError(values, { start, end }, { translate, labelOf }) {
	const first = answerOf(values, start)
	const last = answerOf(values, end)
	if (!isBackwards(first, last)) {
		return undefined
	}
	return translate('{field}: the last day cannot be before the first day.', {
		field: labelOf(start),
	})
}

/**
 * A range question's answer as the review reads it: the first day, and
 * "tot en met" the last day when that is another day.
 *
 * @param {object} config The start field's config.
 * @param {Record<string, string>} values The typed values.
 * @param {{first: string, textOf: (field: string) => string, until: string}} words The start field, the text of a field's answer, and the word between the days.
 * @return {string} The answer.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */
export function rangeAnswer(config, values, { first, textOf, until }) {
	const end = rangeEndOf(config)
	const firstText = textOf(first)
	const last = end === '' ? '' : answerOf(values, end)
	if (last === '' || last === answerOf(values, first)) {
		return firstText
	}
	return `${firstText} ${until} ${textOf(end)}`
}

/**
 * A typed day (YYYY-MM-DD) in words in the page language ("3 maart 2027"),
 * or null when the value is not a day.
 *
 * @param {string} value The typed value.
 * @param {string} lang The page language.
 * @return {string|null} The day in words.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-form-with-steps-must-end-with-a-review-and-a-confirmation-req-smf-011
 */
export function dayInWords(value, lang) {
	if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
		return null
	}
	const [year, month, day] = value.split('-').map(Number)
	return new Intl.DateTimeFormat(lang, {
		day: 'numeric',
		month: 'long',
		year: 'numeric',
	}).format(new Date(year, month - 1, day))
}
