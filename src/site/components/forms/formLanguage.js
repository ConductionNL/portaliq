// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// A published form in the reader's language: the form (and its binding) may
// carry `translations: {<lang>: {...}}` with the words for another language;
// on a page in that language they replace the form's own. Imports nothing, so
// the node specs run it as a plain script.

/**
 * Whether a value is an object.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a non-null object.
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * @param {unknown} value The value.
 * @return {object|null} The value when it is an object, else null.
 */
function objectOrNull(value) {
	return isObject(value) ? value : null
}

/**
 * The translation for a page language: its own entry, else that of its
 * primary subtag (`en` for `en-GB`), else null.
 *
 * @param {object|undefined} translations The render's translations by language.
 * @param {string|undefined} lang The page's language.
 * @return {object|null} The words for that language, or null.
 */
function entryFor(translations, lang) {
	const code = String(lang || '').toLowerCase()
	if (!isObject(translations) || code === '') {
		return null
	}
	return objectOrNull(translations[code] || translations[code.split('-')[0]])
}

/**
 * The words that are text, from `words`, over `base`.
 *
 * @param {object} base The original object.
 * @param {object|undefined} words The translated words.
 * @param {string[]} keys The keys that are plain text.
 * @return {object} A copy with the translated text.
 */
function withText(base, words, keys) {
	const out = { ...base }
	for (const key of keys) {
		if (words && typeof words[key] === 'string' && words[key] !== '') {
			out[key] = words[key]
		}
	}
	return out
}

/**
 * A map of option words, the translated entries over the original ones.
 *
 * @param {object|undefined} base The original map.
 * @param {object|undefined} words The translated map.
 * @return {object|undefined} The merged map.
 */
function withMap(base, words) {
	if (!words || typeof words !== 'object') {
		return base
	}
	return { ...(base || {}), ...words }
}

/**
 * One field in the language: label, description, placeholder and the words
 * of its options.
 *
 * @param {object} field The field.
 * @param {object|undefined} words The field's translated words.
 * @return {object} The field.
 */
function fieldIn(field, words) {
	if (!words || typeof words !== 'object') {
		return field
	}
	const out = withText(field, words, ['label', 'description', 'placeholder'])
	if (words.optionLabels) {
		out.optionLabels = withMap(field.optionLabels, words.optionLabels)
	}
	if (words.optionDescriptions) {
		out.optionDescriptions = withMap(
			field.optionDescriptions,
			words.optionDescriptions,
		)
	}
	return out
}

/**
 * One step in the language: title, description and its note.
 *
 * @param {object} step The step.
 * @param {object|undefined} words The step's translated words.
 * @return {object} The step.
 */
function stepIn(step, words) {
	if (!isObject(words)) {
		return step
	}
	const out = withText(step, words, ['title', 'description'])
	if (isObject(words.note)) {
		out.note = noteIn(step.note, words.note)
	}
	return out
}

/**
 * A step's note in the language: its title and text, and its items.
 *
 * @param {object|undefined} note The step's own note.
 * @param {object} words The note's translated words.
 * @return {object} The note.
 */
function noteIn(note, words) {
	const out = withText(note || {}, words, ['title', 'text'])
	if (Array.isArray(words.items)) {
		out.items = words.items.filter(
			(item) => typeof item === 'string' && item !== '',
		)
	}
	return out
}

/**
 * The confirmation page in the language: title and body, and the next steps
 * when the translation lists them (each step's title and text).
 *
 * @param {object|null|undefined} confirmation The binding's confirmation.
 * @param {object} words The confirmation's translated words.
 * @return {object} The confirmation.
 */
function confirmationIn(confirmation, words) {
	const base = confirmation && typeof confirmation === 'object' ? confirmation : {}
	const out = withText(base, words, ['title', 'body'])
	if (Array.isArray(words.next)) {
		out.next = words.next
			.filter((step) => step && typeof step === 'object')
			.map((step) => withText({}, step, ['title', 'text']))
	}
	return out
}

/**
 * One card beside the form in the language: its title, text, lines and links.
 *
 * @param {object} card The card.
 * @param {object|undefined} words The card's translated words.
 * @return {object} The card.
 */
function cardIn(card, words) {
	if (!isObject(card) || !isObject(words)) {
		return card
	}
	const out = withText(card, words, ['title', 'text'])
	for (const key of ['items', 'links']) {
		if (Array.isArray(words[key])) {
			out[key] = words[key]
		}
	}
	return out
}

/**
 * One step's button words in the language: `next`, and the `back` link's label.
 *
 * @param {object} own The step's button words.
 * @param {object|undefined} words Their translation.
 * @return {object} The button words.
 */
function mergedButtons(own, words) {
	if (!isObject(own) || !isObject(words)) {
		return own
	}
	const out = withText(own, words, ['next'])
	if (isObject(own.back) && isObject(words.back)) {
		out.back = withText(own.back, words.back, ['label', 'href'])
	}
	return out
}

/**
 * The form's render in the page's language. Without a translation for that
 * language the render comes back as it is.
 *
 * @param {object} render The form's render as the server answered it.
 * @param {string|undefined} lang The page's language.
 * @return {object} The render, its words in that language where it has them.
 *
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-published-form-reads-in-the-pages-language
 */
export function inLanguage(render, lang) {
	const words = entryFor(render && render.translations, lang)
	if (!render || !words) {
		return render
	}
	const out = withText(render, words, ['formName'])
	out.fields = listOf(render.fields).map((field) =>
		fieldIn(field, wordsFor(words.fields, field?.name)),
	)
	out.steps = listOf(render.steps).map((step) =>
		stepIn(step, wordsFor(words.steps, step?.id)),
	)
	out.settings = settingsIn(render, words)
	return out
}

/**
 * @param {Record<string, object>|undefined} map The translated words by key.
 * @param {string|undefined} key A field name or step id.
 * @return {object|undefined} The words for the key.
 */
function wordsFor(map, key) {
	return (map || {})[key]
}

/**
 * @param {unknown} value The value.
 * @return {Array} The value when it is a list, else an empty one.
 */
function listOf(value) {
	return Array.isArray(value) ? value : []
}

/**
 * Each translated part of the settings, answering its fields or null when the
 * translation does not carry it: the intro, the cards beside the form and each
 * step's button words (board rijkshuisstijl/PtForm), and the confirmation.
 */
const SETTINGS_IN = [introIn, asideIn, stepButtonsIn, confirmationOf]

/**
 * The intro in a language, over the form's own.
 *
 * @param {{own: object, words: object}} part The form's own settings and the translation.
 * @return {{intro: object}|null} The field.
 */
function introIn({ own, words }) {
	return words.intro && typeof words.intro === 'object' && own.intro
		? { intro: { ...own.intro, ...words.intro } }
		: null
}

/**
 * The form's settings in a language: the confirmation text, intro, the cards
 * beside the form, each step's button words and the confirmation.
 *
 * @param {object} render The form's render data.
 * @param {object} words The translation for the language.
 * @return {object} The settings, translated.
 */
function settingsIn(render, words) {
	const settings = withText(render.settings || {}, words, ['confirmationText'])
	const part = { settings, own: render.settings || {}, words }
	for (const rule of SETTINGS_IN) {
		Object.assign(settings, rule(part))
	}
	return settings
}

/**
 * The cards beside the form in a language. A translation carries words only:
 * each card keeps its own numbering and tone.
 *
 * @param {{own: object, words: object}} part The form's own settings and the translation.
 * @return {{aside: Array<object>}|null} The field.
 */
function asideIn({ own, words }) {
	if (!Array.isArray(words.aside) || words.aside.length === 0) {
		return null
	}
	return Array.isArray(own.aside)
		? { aside: own.aside.map((card, index) => cardIn(card, words.aside[index])) }
		: null
}

/**
 * Each step's button words in a language.
 *
 * @param {{own: object, words: object}} part The form's own settings and the translation.
 * @return {{stepButtons: object}|null} The field.
 */
function stepButtonsIn({ own, words }) {
	if (
		!words.stepButtons
		|| typeof words.stepButtons !== 'object'
		|| !own.stepButtons
	) {
		return null
	}
	return {
		stepButtons: Object.fromEntries(
			Object.entries(own.stepButtons).map(([id, buttons]) => [
				id,
				mergedButtons(buttons, words.stepButtons[id]),
			]),
		),
	}
}

/**
 * The confirmation in a language.
 *
 * @param {{settings: object, words: object}} part The settings so far and the translation.
 * @return {{confirmation: object}|null} The field.
 */
function confirmationOf({ settings, words }) {
	return words.confirmation && typeof words.confirmation === 'object'
		? { confirmation: confirmationIn(settings.confirmation, words.confirmation) }
		: null
}
