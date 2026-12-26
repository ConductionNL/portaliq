/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A PORTAL'S OWN WORDS FOR THE SITE'S STRINGS.
 *
 * The site's strings are worded once for every portal. A portal may give
 * some of them its own words, per language (`texts`, by language code and
 * then by the English source string): a portal that speaks to its visitors
 * with "je" words the strings the site words with "u". Imports nothing, so
 * a node test runs it as is.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
 */

/**
 * The portal's strings for a language: the full code first (`nl-be`), then
 * its base (`nl`).
 *
 * @param {object|null|undefined} texts The portal's `texts`.
 * @param {string} locale The page language.
 * @return {Record<string, string>} The strings, possibly empty.
 */
export function portalTextsFor(texts, locale) {
	if (!texts || typeof texts !== 'object') {
		return {}
	}
	const code = String(locale || '').toLowerCase()
	const base = code.split('-')[0]
	return { ...(texts[base] || {}), ...(code !== base ? texts[code] || {} : {}) }
}

/**
 * A translator that shows the portal's own words where it gives them, with
 * the same `{placeholder}` filling, and the site's otherwise.
 *
 * @param {(key: string, vars?: object) => string} t The site's translator.
 * @param {object|null|undefined} texts The portal's `texts`.
 * @param {string} locale The page language.
 * @return {(key: string, vars?: object) => string} The translator to use.
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
 */
export function withPortalTexts(t, texts, locale) {
	const own = portalTextsFor(texts, locale)
	if (Object.keys(own).length === 0) {
		return t
	}
	const translate = (key, vars) => {
		if (typeof own[key] !== 'string' || own[key] === '') {
			return t(key, vars)
		}
		let text = own[key]
		for (const [name, value] of Object.entries(vars || {})) {
			text = text.split(`{${name}}`).join(String(value))
		}
		return text
	}
	// The words it carries, so a page that keeps its own words for a text
	// can still let the portal's win (portalWordFor below).
	translate.portalWords = own
	return translate
}

/**
 * The portal's own words for one text, when the translator carries them: a
 * page with its own words for a text asks this first, so a je-portal's
 * wording wins there too.
 *
 * @param {((key: string, vars?: object) => string)|null|undefined} t A translator.
 * @param {string} key The English source string.
 * @return {boolean} Whether the portal words this text itself.
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
 */
export function portalWords(t, key) {
	const words = typeof t === 'function' ? t.portalWords : null
	return !!words && typeof words[key] === 'string' && words[key] !== ''
}

/** The words of a contributed block a portal may word in its own way. */
const BLOCK_WORDS = ['label', 'groupHeading', 'groupLead']

/**
 * A contributed page with the portal's own words for what the app wrote on
 * it: a block's `label`, `groupHeading` and `groupLead` whose text, exactly
 * as the app sent it in the page language, is a key of the portal's
 * `texts` for that language. The app words its blocks itself ("Wat u nog
 * moet doen"), so a je-portal keys them by that text. The page is not
 * changed; without own words it is returned as is.
 *
 * @param {object|null|undefined} page The contribution page.
 * @param {object|null|undefined} texts The portal's `texts`.
 * @param {string} locale The page language.
 * @return {object|null|undefined} The page with the portal's words.
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portals-own-words-reach-what-an-app-writes-on-its-pages-req-ptx-002
 */
export function withOwnBlockWords(page, texts, locale) {
	const own = portalTextsFor(texts, locale)
	if (!page || !Array.isArray(page.blocks) || Object.keys(own).length === 0) {
		return page
	}
	const word = (value) => {
		const mine = typeof value === 'string' ? own[value] : undefined
		return typeof mine === 'string' && mine !== '' ? mine : value
	}
	return {
		...page,
		blocks: page.blocks.map((block) => {
			if (!block || typeof block !== 'object') {
				return block
			}
			const changed = { ...block }
			for (const name of BLOCK_WORDS) {
				if (typeof block[name] === 'string') {
					changed[name] = word(block[name])
				}
			}
			return changed
		}),
	}
}

/**
 * Map the values of a `valueLabels` object through `word`.
 *
 * @param {object} labels The value labels, by stored value.
 * @param {(value: string) => string} word The portal's words.
 * @return {object} The labels with the portal's words.
 */
function wordedValueLabels(labels, word) {
	const out = {}
	for (const [value, text] of Object.entries(labels)) {
		out[value] = word(text)
	}
	return out
}

/**
 * @param {unknown} value A value.
 * @return {boolean} True for a non-null object (an array too).
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * One column or field config with the portal's words for its `label`, its
 * `valueLabels`, its `emptyText` and the columns of a field of lines.
 *
 * @param {object} config The column or field config.
 * @param {(value: string) => string} word The portal's words.
 * @return {object} The config with the portal's words.
 */
function wordedFieldConfig(config, word) {
	if (!isObject(config)) {
		return config
	}
	return { ...config, ...wordedTexts(config, word), ...wordedColumns(config, word) }
}

/**
 * The portal's words for a config's own texts: `label`, `valueLabels` and
 * `emptyText`, each only where the config has it.
 *
 * @param {object} config The column or field config.
 * @param {(value: string) => string} word The portal's words.
 * @return {object} The worded texts.
 */
function wordedTexts(config, word) {
	const changed = {}
	if (typeof config.label === 'string') {
		changed.label = word(config.label)
	}
	if (isObject(config.valueLabels)) {
		changed.valueLabels = wordedValueLabels(config.valueLabels, word)
	}
	if (typeof config.emptyText === 'string') {
		changed.emptyText = word(config.emptyText)
	}
	return changed
}

/**
 * The columns of a field of lines (format: lines), worded the same way.
 *
 * @param {object} config The column or field config.
 * @param {(value: string) => string} word The portal's words.
 * @return {object} `{ columns }`, or nothing when the config has no columns.
 */
function wordedColumns(config, word) {
	if (!Array.isArray(config.columns)) {
		return {}
	}
	return { columns: config.columns.map((column) => wordedFieldConfig(column, word)) }
}

/**
 * A contribution with the portal's own words for what the app wrote on its
 * collections: each collection's `label`, the `label` and `valueLabels` of
 * its columns and of its `fieldConfigs`, whose text, exactly as the app sent
 * it, is a key of the portal's `texts` for the page language. The app words
 * its collections once for every portal ("Verzoeken van uw organisatie",
 * "Wacht op uw reactie"), so a je-portal keys them by that text, the same
 * way as a block's words (withOwnBlockWords). Without own words the
 * contribution is returned as is.
 *
 * @param {object|null|undefined} contribution The contribution.
 * @param {object|null|undefined} texts The portal's `texts`.
 * @param {string} locale The page language.
 * @return {object|null|undefined} The contribution with the portal's words.
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portals-own-words-reach-what-an-app-writes-on-its-pages-req-ptx-002
 */
export function withOwnCollectionWords(contribution, texts, locale) {
	const own = portalTextsFor(texts, locale)
	if (!hasCollectionsAndWords(contribution, own)) {
		return contribution
	}
	const word = (value) => {
		const mine = typeof value === 'string' ? own[value] : undefined
		return typeof mine === 'string' && mine !== '' ? mine : value
	}
	return {
		...contribution,
		collections: contribution.collections.map((collection) =>
			wordedCollection(collection, word),
		),
	}
}

/**
 * Whether a contribution has collections and the portal has words of its own.
 *
 * @param {object|null} contribution The contribution.
 * @param {object} own The portal's own words.
 * @return {boolean} True when there is something to word.
 */
function hasCollectionsAndWords(contribution, own) {
	return (
		Boolean(contribution)
		&& Array.isArray(contribution.collections)
		&& Object.keys(own).length > 0
	)
}

/**
 * One collection with the portal's words for its label, columns and field configs.
 *
 * @param {object} collection The collection.
 * @param {(value: string) => string} word The portal's words.
 * @return {object} The collection with the portal's words.
 */
function wordedCollection(collection, word) {
	if (!isObject(collection)) {
		return collection
	}
	const changed = { ...collection }
	if (typeof collection.label === 'string') {
		changed.label = word(collection.label)
	}
	return wordedMembers(changed, word)
}

/**
 * A collection copy with the portal's words for its columns and field configs.
 *
 * @param {object} changed The collection copy.
 * @param {(value: string) => string} word The portal's words.
 * @return {object} The same copy, worded.
 */
function wordedMembers(changed, word) {
	if (Array.isArray(changed.columns)) {
		changed.columns = changed.columns.map((column) =>
			wordedFieldConfig(column, word),
		)
	}
	if (isObject(changed.fieldConfigs)) {
		changed.fieldConfigs = wordedConfigs(changed.fieldConfigs, word)
	}
	return changed
}

/**
 * @param {object} fieldConfigs The configs by field.
 * @param {(value: string) => string} word The portal's words.
 * @return {object} The configs with the portal's words.
 */
function wordedConfigs(fieldConfigs, word) {
	const configs = {}
	for (const [field, config] of Object.entries(fieldConfigs)) {
		configs[field] = wordedFieldConfig(config, word)
	}
	return configs
}
