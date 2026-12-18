// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal's own steps and words for the form of an action an app contributes
// (`blockLayout` entry `form` on an `action` block). The app declares what may be
// filled in (`fields`, its options); the portal decides how the form walks
// through it: the steps with their titles, each field's question, help line and
// placeholder, and choice cards with a line under each option (board
// conduction/PtRequest: 'Wat wil je', 'Details', 'Bevestig'). A portal never adds
// a field or an option value: the overlay only shapes what the action declares,
// so the server keeps checking the same answers. Plain functions without Vue, so
// node tests them.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes

/** At most this many steps, fields and options per field. */
const MAX_STEPS = 8
const MAX_FIELDS = 30
const MAX_OPTIONS = 12

/** The field widgets a portal may ask for. */
const WIDGETS = ['choices']

/** A step or field id: letters, digits, `_` and `-`. */
const ID = /^[A-Za-z][A-Za-z0-9_-]{0,63}$/

/**
 * The words of `one` in the page language from `many`, else `one` itself.
 *
 * @param {object} raw The object.
 * @param {string} locale The page language.
 * @param {string} one The plain key.
 * @param {string} many The per-language key.
 * @return {string} The words, trimmed; '' when there are none.
 */
function wordsIn(raw, locale, one, many) {
	const all = raw[many] && typeof raw[many] === 'object' ? raw[many] : {}
	const lang = String(locale || '')
	const own = all[lang] || all[lang.split('-')[0]]
	const words = typeof own === 'string' && own.trim() !== '' ? own : raw[one]
	return typeof words === 'string' ? words.trim() : ''
}

/**
 * One step of the portal's form in the page language, or null when it is not one.
 *
 * @param {unknown} raw The stored step.
 * @param {string} locale The page language.
 * @return {object|null} `{id, title, description?, fields}` or `{id, title, review: true}`.
 */
function stepIn(raw, locale) {
	if (!raw || typeof raw !== 'object' || !ID.test(String(raw.id || ''))) {
		return null
	}
	const title = wordsIn(raw, locale, 'title', 'titles')
	if (title === '') {
		return null
	}
	const step = { id: raw.id, title }
	const description = wordsIn(raw, locale, 'description', 'descriptions')
	if (description !== '') {
		step.description = description
	}
	if (raw.review === true) {
		return { ...step, review: true }
	}
	const fields = (Array.isArray(raw.fields) ? raw.fields : []).filter(
		(field) => typeof field === 'string' && ID.test(field),
	)
	return fields.length === 0 ? null : { ...step, fields }
}

/**
 * One option's words in the page language, or null without a value and label.
 *
 * @param {unknown} raw The stored option.
 * @param {string} locale The page language.
 * @return {{value: string, label: string, description?: string}|null} The option.
 */
function optionIn(raw, locale) {
	if (!raw || typeof raw !== 'object' || typeof raw.value !== 'string') {
		return null
	}
	const label = wordsIn(raw, locale, 'label', 'labels')
	if (raw.value === '' || label === '') {
		return null
	}
	const description = wordsIn(raw, locale, 'text', 'texts')
	return description === ''
		? { value: raw.value, label }
		: { value: raw.value, label, description }
}

/**
 * The words of a raw field in the page language: its label, help and so on.
 *
 * @param {object} raw The raw field.
 * @param {string} locale The page language.
 * @return {object} The words that exist, by name.
 */
function fieldWords(raw, locale) {
	const out = {}
	for (const [one, many] of [
		['label', 'labels'],
		['help', 'helps'],
		['placeholder', 'placeholders'],
		['otherLabel', 'otherLabels'],
	]) {
		const words = wordsIn(raw, locale, one, many)
		if (words !== '') {
			out[one] = words
		}
	}
	return out
}

/**
 * One field's words and widget in the page language.
 *
 * @param {unknown} raw The stored field.
 * @param {string} locale The page language.
 * @return {object|null} `{label?, help?, placeholder?, otherLabel?, widget?, options?}`, or null when empty.
 */
function fieldIn(raw, locale) {
	if (!raw || typeof raw !== 'object') {
		return null
	}
	const out = fieldWords(raw, locale)
	if (WIDGETS.includes(raw.widget)) {
		out.widget = raw.widget
	}
	const options = (Array.isArray(raw.options) ? raw.options : [])
		.slice(0, MAX_OPTIONS)
		.map((option) => optionIn(option, locale))
		.filter(Boolean)
	if (options.length > 0) {
		out.options = options
	}
	return Object.keys(out).length === 0 ? null : out
}

/**
 * The entry's `form` in the page language: its steps (at least one with fields)
 * and its field words. Null when it holds neither.
 *
 * @param {unknown} raw The layout entry's `form`.
 * @param {string} locale The page language.
 * @return {{steps: Array<object>, fields: Record<string, object>}|null} The form.
 */
export function actionFormIn(raw, locale) {
	if (!raw || typeof raw !== 'object') {
		return null
	}
	const steps = (Array.isArray(raw.steps) ? raw.steps : [])
		.slice(0, MAX_STEPS)
		.map((step) => stepIn(step, locale))
		.filter(Boolean)
	const fields = {}
	const stored =
		raw.fields && typeof raw.fields === 'object' && !Array.isArray(raw.fields)
			? raw.fields
			: {}
	for (const name of Object.keys(stored).slice(0, MAX_FIELDS)) {
		const field = ID.test(name) ? fieldIn(stored[name], locale) : null
		if (field) {
			fields[name] = field
		}
	}
	const walks = steps.some((step) => step.review !== true)
	if (!walks && Object.keys(fields).length === 0) {
		return null
	}
	return { steps: walks ? steps : [], fields }
}

/**
 * The static options an action offers for one field, or null.
 *
 * @param {object} action The action.
 * @param {string} field The field.
 * @return {Array<object>|null} The options.
 */
function offered(action, field) {
	const provider = ((action && action.optionsProviders) || {})[field]
	return provider && provider.type === 'static' && Array.isArray(provider.options)
		? provider.options
		: null
}

/**
 * The action with the portal's form laid over it: its steps, each naming only
 * fields the action declares, and its field configs with the portal's words.
 * Choice cards relabel and describe only option values the action offers, in
 * the portal's order; the action's other options stay out of the cards. The
 * action itself is not changed; without a form it comes back as it is.
 *
 * @param {object|null} action The contribution's action.
 * @param {{steps: Array<object>, fields: Record<string, object>}|null|undefined} form The block's form.
 * @return {object|null} The action to draw.
 */
export function withActionForm(action, form) {
	if (!action || typeof action !== 'object' || !form) {
		return action
	}
	const declared = (Array.isArray(action.fields) ? action.fields : []).filter(
		(field) => typeof field === 'string',
	)
	const out = { ...action }
	const steps = stepsOf(form, declared)
	if (steps.some((step) => step.review !== true)) {
		out.steps = steps
	}
	const configs = { ...(action.fieldConfigs || {}) }
	const providers = { ...(action.optionsProviders || {}) }
	for (const [field, words] of Object.entries(form.fields || {})) {
		if (declared.includes(field)) {
			wordField(action, field, words, configs, providers)
		}
	}
	out.fieldConfigs = configs
	out.optionsProviders = providers
	return out
}

/**
 * The form's steps cut down to the fields the action declares; review steps stay.
 *
 * @param {{steps?: Array<object>}} form The block's form.
 * @param {Array<string>} declared The fields the action declares.
 * @return {Array<object>} The steps.
 */
function stepsOf(form, declared) {
	return (form.steps || [])
		.map((step) =>
			step.review === true
				? step
				: {
						...step,
						fields: step.fields.filter((f) => declared.includes(f)),
					},
		)
		.filter((step) => step.review === true || step.fields.length > 0)
}

/**
 * Copy the words the editor wrote over a field's config.
 *
 * @param {object} config The field's config, changed in place.
 * @param {object} words The editor's words for the field.
 * @return {object} The same config.
 */
function withWords(config, words) {
	for (const key of ['label', 'help', 'placeholder', 'otherLabel', 'widget']) {
		if (words[key]) {
			config[key] = words[key]
		}
	}
	return config
}

/**
 * Put the form's words for one field into the action's field config and options.
 *
 * @param {object} action The contribution's action.
 * @param {string} field The field.
 * @param {object} words The form's words for the field.
 * @param {object} configs The field configs, changed in place.
 * @param {object} providers The options providers, changed in place.
 * @return {void}
 */
function wordField(action, field, words, configs, providers) {
	const config = withWords({ ...(configs[field] || {}) }, words)
	const known = offered(action, field)
	if (known && Array.isArray(words.options)) {
		const shaped = shapedOptions(known, words.options)
		if (shaped.length > 0) {
			providers[field] = {
				...providers[field],
				options: [
					...shaped.map((s) => ({ ...s })),
					...restOf(known, shaped),
				],
			}
			config.choiceOptions = shaped.map((s) => s.value)
		}
	}
	configs[field] = config
}

/**
 * The form's options that the action offers.
 *
 * @param {Array<object>} known The options the action offers.
 * @param {Array<object>} options The form's options.
 * @return {Array<object>} The options to show, in the form's order.
 */
function shapedOptions(known, options) {
	const values = known.map((option) => String(option && option.value))
	return options.filter((option) => values.includes(option.value))
}

/**
 * The offered options the form did not name.
 *
 * @param {Array<object>} known The options the action offers.
 * @param {Array<object>} shaped The options the form named.
 * @return {Array<object>} The rest.
 */
function restOf(known, shaped) {
	return known.filter(
		(option) => !shaped.some((s) => s.value === String(option && option.value)),
	)
}
