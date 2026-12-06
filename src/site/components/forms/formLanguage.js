// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// A published form in the reader's language: the form (and its binding) may
// carry `translations: {<lang>: {...}}` with the words for another language;
// on a page in that language they replace the form's own. Imports nothing, so
// the node specs run it as a plain script.

/**
 * The translation for a page language: its own entry, else that of its
 * primary subtag (`en` for `en-GB`), else null.
 *
 * @param {object|undefined} translations The render's translations by language.
 * @param {string|undefined} lang The page's language.
 * @return {object|null} The words for that language, or null.
 */
function entryFor(translations, lang) {
	if (!translations || typeof translations !== 'object') {
		return null
	}
	const code = String(lang || '').toLowerCase()
	if (code === '') {
		return null
	}
	const own = translations[code] || translations[code.split('-')[0]]
	return own && typeof own === 'object' ? own : null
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
		out.optionDescriptions = withMap(field.optionDescriptions, words.optionDescriptions)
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
	if (!words || typeof words !== 'object') {
		return step
	}
	const out = withText(step, words, ['title', 'description'])
	if (words.note && typeof words.note === 'object') {
		out.note = withText(step.note || {}, words.note, ['title', 'text'])
		if (Array.isArray(words.note.items)) {
			out.note.items = words.note.items.filter((item) => typeof item === 'string' && item !== '')
		}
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
	const fields = words.fields || {}
	const steps = words.steps || {}
	const out = withText(render, words, ['formName'])
	out.fields = (Array.isArray(render.fields) ? render.fields : []).map(
		(field) => fieldIn(field, fields[field && field.name]),
	)
	out.steps = (Array.isArray(render.steps) ? render.steps : []).map(
		(step) => stepIn(step, steps[step && step.id]),
	)
	const settings = withText(render.settings || {}, words, ['confirmationText'])
	if (words.intro && typeof words.intro === 'object' && render.settings && render.settings.intro) {
		settings.intro = { ...render.settings.intro, ...words.intro }
	}
	if (words.confirmation && typeof words.confirmation === 'object') {
		settings.confirmation = confirmationIn(settings.confirmation, words.confirmation)
	}
	out.settings = settings
	return out
}
