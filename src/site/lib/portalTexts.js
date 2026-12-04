/**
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
