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
/** At most this many lines in a step's note. */
const MAX_NOTE_ITEMS = 8

/** The field widgets a portal may ask for. */
const WIDGETS = ['choices']

/** A step or field id: letters, digits, `_` and `-`. */
const ID = /^[A-Za-z][A-Za-z0-9_-]{0,63}$/

/**
 * The fields an action declares, by name.
 *
 * @param {object} action The contribution's action.
 * @return {Array<string>} The names.
 */
function declaredFields(action) {
	return listOf(action.fields).filter((field) => typeof field === 'string')
}

/**
 * The words of `one` in the page language from `many`, else `one` itself.
 *
 * @param {object} raw The object.
 * @param {{locale: string, one: string}} ask The page language and the plain key; the per-language key is the plain key and an s.
 * @return {string} The words, trimmed; '' when there are none.
 */
function wordsIn(raw, ask) {
	const one = ask.one
	const many = `${one}s`
	const all = isObj(raw[many]) ? raw[many] : {}
	const own = langWords(all, ask.locale)
	const words = filled(own) ? own : raw[one]
	return typeof words === 'string' ? words.trim() : ''
}

/**
 * Whether a value is a non-null object.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for an object.
 */
function isObj(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * The value as an array, or an empty one.
 *
 * @param {unknown} value The value.
 * @return {Array} The array.
 */
function listOf(value) {
	return Array.isArray(value) ? value : []
}

/**
 * Whether a value is a string with something in it.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a non-blank string.
 */
function filled(value) {
	return typeof value === 'string' && value.trim() !== ''
}

/**
 * Whether a value is a valid id string.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for an id.
 */
function isId(value) {
	return typeof value === 'string' && ID.test(value)
}

/**
 * The words stored for the page language, or its base language.
 *
 * @param {object} all The words by language.
 * @param {string} locale The page language.
 * @return {unknown} The words, if any.
 */
function langWords(all, locale) {
	const lang = String(locale || '')
	return all[lang] || all[lang.split('-')[0]]
}

/**
 * One step of the portal's form in the page language, or null when it is not one.
 *
 * @param {unknown} raw The stored step.
 * @param {string} locale The page language.
 * @return {object|null} `{id, title, description?, fields}` or `{id, title, review: true}`.
 */
function stepIn(raw, locale) {
	const head = stepHead(raw, locale)
	if (!head) {
		return null
	}
	if (raw.review === true) {
		return { ...head, review: true }
	}
	const fields = listOf(raw.fields).filter(isId)
	return fields.length === 0 ? null : { ...head, ...noteOf(raw.note, locale), ...recipientsOf(raw.recipients, locale), fields }
}

/**
 * A step's recipients block, `{title, role, line}` with its own
 * `translations` per language, as `{recipients}`; `{}` without a title or a
 * valid role (board conduction/PtCredentialRotate, "Wie krijgt bericht").
 * The names are never stored here: the portal reads the contacts holding
 * the role when it draws the card.
 *
 * @param {unknown} raw The stored recipients block.
 * @param {string} locale The page language.
 * @return {{recipients?: {title: string, role: string, line?: string}}} The block.
 */
function recipientsOf(raw, locale) {
	if (!isObj(raw) || !ID.test(String(raw.role || ''))) {
		return {}
	}
	const own = langWords(isObj(raw.translations) ? raw.translations : {}, locale)
	const words = isObj(own) ? { ...raw, ...own } : raw
	const title = trimmed(words.title)
	if (title === '') {
		return {}
	}
	const line = trimmed(words.line)
	return { recipients: line === '' ? { title, role: raw.role } : { title, role: raw.role, line } }
}

/**
 * A step's note, `{title, text, items}` with its own `translations` per
 * language, as `{note}`; `{}` when it has no words (board
 * conduction/PtCredentialRotate, "Wat er daarna gebeurt").
 *
 * @param {unknown} raw The stored note.
 * @param {string} locale The page language.
 * @return {{note?: {title: string, text: string, items?: Array<string>}}} The note.
 */
function noteOf(raw, locale) {
	if (!isObj(raw)) {
		return {}
	}
	const note = noteWordsIn(raw, locale)
	return note.title !== '' || note.text !== '' || note.items ? { note } : {}
}

/**
 * The words of a note in the page language: its own words, with the
 * language's `translations` laid over them; the lines at most eight.
 *
 * @param {object} raw The stored note.
 * @param {string} locale The page language.
 * @return {{title: string, text: string, items?: Array<string>}} The words.
 */
function noteWordsIn(raw, locale) {
	const own = langWords(isObj(raw.translations) ? raw.translations : {}, locale)
	const words = isObj(own) ? { ...raw, ...own } : raw
	const items = listOf(words.items).filter(filled).map((item) => item.trim()).slice(0, MAX_NOTE_ITEMS)
	const note = { title: trimmed(words.title), text: trimmed(words.text) }
	return items.length > 0 ? { ...note, items } : note
}

/**
 * A value as trimmed text; '' when it is not a string with something in it.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 */
function trimmed(value) {
	return filled(value) ? value.trim() : ''
}

/**
 * Whether a raw step or field is an object with a valid id.
 *
 * @param {unknown} raw The stored value.
 * @return {boolean} True with a valid id.
 */
function hasId(raw) {
	return isObj(raw) && ID.test(String(raw.id || ''))
}

/**
 * A step's id, title and description, or null without a valid id and title.
 *
 * @param {unknown} raw The stored step.
 * @param {string} locale The page language.
 * @return {object|null} `{id, title, description?}`.
 */
function stepHead(raw, locale) {
	if (!hasId(raw)) {
		return null
	}
	const title = wordsIn(raw, { locale, one: 'title' })
	if (title === '') {
		return null
	}
	const description = wordsIn(raw, { locale, one: 'description' })
	return description === ''
		? { id: raw.id, title }
		: { id: raw.id, title, description }
}

/**
 * One option's words in the page language, or null without a value and label.
 *
 * @param {unknown} raw The stored option.
 * @param {string} locale The page language.
 * @return {{value: string, label: string, description?: string}|null} The option.
 */
function optionIn(raw, locale) {
	if (!isObj(raw) || typeof raw.value !== 'string') {
		return null
	}
	const label = wordsIn(raw, { locale, one: 'label' })
	if (raw.value === '' || label === '') {
		return null
	}
	return withText(
		{ value: raw.value, label },
		wordsIn(raw, { locale, one: 'text' }),
	)
}

/**
 * An option with its description, when it has one.
 *
 * @param {{value: string, label: string}} option The option.
 * @param {string} description The description.
 * @return {object} The option.
 */
function withText(option, description) {
	return description === '' ? option : { ...option, description }
}

/** The words a form field may carry, each also per language under its plural key. */
const FIELD_WORD_KEYS = [
	'label',
	'help',
	'fallbackHelp',
	'placeholder',
	'otherLabel',
]

/**
 * The words of a raw field in the page language: its label, help and so on.
 *
 * @param {object} raw The raw field.
 * @param {string} locale The page language.
 * @return {object} The words that exist, by name.
 */
function fieldWords(raw, locale) {
	const out = {}
	for (const one of FIELD_WORD_KEYS) {
		const words = wordsIn(raw, { locale, one })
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
 * @return {object|null} `{label?, help?, fallbackHelp?, placeholder?, otherLabel?, widget?, options?}`, or null when empty.
 */
function fieldIn(raw, locale) {
	if (!isObj(raw)) {
		return null
	}
	const out = {
		...fieldWords(raw, locale),
		...(WIDGETS.includes(raw.widget) ? { widget: raw.widget } : {}),
	}
	const options = optionsIn(raw.options, locale)
	if (options.length > 0) {
		out.options = options
	}
	return Object.keys(out).length === 0 ? null : out
}

/**
 * The options a field declares, in the page language, capped.
 *
 * @param {unknown} list The declared options.
 * @param {string} locale The page language.
 * @return {Array<object>} The readable options.
 */
function optionsIn(list, locale) {
	return listOf(list)
		.slice(0, MAX_OPTIONS)
		.map((option) => optionIn(option, locale))
		.filter(Boolean)
}

/**
 * The value when it is a plain object, else an empty object.
 *
 * @param {unknown} value The value.
 * @return {object} The object.
 */
function plainObj(value) {
	return isObj(value) && !Array.isArray(value) ? value : {}
}

/**
 * The form's field words in the page language, by field name.
 *
 * @param {object} raw The layout entry's `form`.
 * @param {string} locale The page language.
 * @return {Record<string, object>} The fields that have words.
 */
function fieldsFrom(raw, locale) {
	const stored = plainObj(raw.fields)
	const fields = {}
	for (const name of Object.keys(stored).slice(0, MAX_FIELDS)) {
		const field = ID.test(name) ? fieldIn(stored[name], locale) : null
		if (field) {
			fields[name] = field
		}
	}
	return fields
}

/**
 * The entry's `form` in the page language: its steps (at least one with fields),
 * its field words, and the words of the action's own button (`label`) and of its
 * submit button (`submitLabel`). Null when it holds none of them.
 *
 * @param {unknown} raw The layout entry's `form`.
 * @param {string} locale The page language.
 * @return {{steps: Array<object>, fields: Record<string, object>, label?: string, submitLabel?: string}|null} The form.
 */
export function actionFormIn(raw, locale) {
	if (!isObj(raw)) {
		return null
	}
	const steps = stepsFrom(raw, locale)
	const walks = steps.some((step) => step.review !== true)
	const out = {
		steps: walks ? steps : [],
		fields: fieldsFrom(raw, locale),
		...buttonWordsIn(raw, locale),
	}
	return isEmptyForm(out) ? null : out
}

/**
 * The raw form's steps in the page language, capped.
 *
 * @param {object} raw The layout entry's `form`.
 * @param {string} locale The page language.
 * @return {Array<object>} The readable steps.
 */
function stepsFrom(raw, locale) {
	return listOf(raw.steps)
		.slice(0, MAX_STEPS)
		.map((step) => stepIn(step, locale))
		.filter(Boolean)
}

/**
 * Whether a worded form holds no step, no field word and no button word.
 *
 * @param {{steps: Array<object>, fields: object}} out The worded form.
 * @return {boolean} True when it holds nothing.
 */
function isEmptyForm({ steps, fields, ...buttons }) {
	return (
		steps.length === 0
		&& Object.keys(fields).length === 0
		&& Object.keys(buttons).length === 0
	)
}

/**
 * The words of the action's own button and of its submit button in the page
 * language, each only when the form gives it.
 *
 * @param {object} raw The layout entry's `form`.
 * @param {string} locale The page language.
 * @return {{label?: string, submitLabel?: string}} The words that exist.
 */
function buttonWordsIn(raw, locale) {
	const out = {}
	for (const one of ['label', 'submitLabel']) {
		const words = wordsIn(raw, { locale, one })
		if (words !== '') {
			out[one] = words
		}
	}
	return out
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
 * action keeps its own `label` and `submitLabel` unless the form words them;
 * without a form it comes back as it is.
 *
 * @param {object|null} action The contribution's action.
 * @param {{steps: Array<object>, fields: Record<string, object>, label?: string, submitLabel?: string}|null|undefined} form The block's form.
 * @return {object|null} The action to draw.
 */
export function withActionForm(action, form) {
	if (!isObj(action) || !form) {
		return action
	}
	const steps = stepsOf(form, declaredFields(action))
	const out = {
		...action,
		...(steps.some((step) => step.review !== true) ? { steps } : {}),
		...buttonWordsOf(form),
	}
	return Object.assign(out, wordedFields(action, form))
}

/**
 * The button words a worded form carries, each only when it holds text.
 *
 * @param {{label?: string, submitLabel?: string}} form The block's form.
 * @return {{label?: string, submitLabel?: string}} The words that exist.
 */
function buttonWordsOf(form) {
	const out = {}
	for (const one of ['label', 'submitLabel']) {
		if (typeof form[one] === 'string' && form[one] !== '') {
			out[one] = form[one]
		}
	}
	return out
}

/**
 * The action's field configs and options providers with the form's words in.
 *
 * @param {object} action The contribution's action.
 * @param {{fields?: Record<string, object>}} form The block's form.
 * @return {{fieldConfigs: object, optionsProviders: object}} The copies.
 */
function wordedFields(action, form) {
	const declared = declaredFields(action)
	const configs = { ...(action.fieldConfigs || {}) }
	const providers = { ...(action.optionsProviders || {}) }
	for (const [field, words] of Object.entries(form.fields || {})) {
		if (declared.includes(field)) {
			wordField({ action, field, words }, { configs, providers })
		}
	}
	return { fieldConfigs: configs, optionsProviders: providers }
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
 * @param {{action: object, field: string, words: object}} source The contribution's action, the field and the form's words for it.
 * @param {{configs: object, providers: object}} target The field configs and options providers, changed in place.
 * @return {void}
 */
function wordField(source, target) {
	const { action, field, words } = source
	const { configs, providers } = target
	const config = withWords({ ...(configs[field] || {}) }, words)
	const known = offered(action, field)
	if (known && Array.isArray(words.options)) {
		const shaped = shapedOptions(known, words.options)
		if (shaped.length > 0) {
			providers[field] = offeredProvider(providers[field], { known, shaped })
			config.choiceOptions = shaped.map((s) => s.value)
		}
	}
	configs[field] = config
}

/**
 * A provider with the form's shaped options first, then the rest the action offers.
 *
 * @param {object|undefined} provider The provider so far.
 * @param {{known: Array<object>, shaped: Array<object>}} options What the action offers and the form's shaped options.
 * @return {object} The provider.
 */
function offeredProvider(provider, options) {
	const { known, shaped } = options
	return {
		...provider,
		options: [...shaped.map((s) => ({ ...s })), ...restOf(known, shaped)],
	}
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
