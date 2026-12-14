// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The portal's own words around the title of a page in the own area
// (`pageHeads`): an eyebrow above the h1 and a lede under it, as the client
// portal boards draw every page (conduction/PtDocuments "Je contract, de SLA,
// de verwerkersovereenkomst en elke factuur. Altijd de laatste versie.").
// The app's page stays generic. Plain functions without Vue, so node tests them.

/**
 * The portal's head for a page: keyed by the entry's special section
 * (`inbox`, `details`) or its `app:page` key, in the page language
 * (`translations[locale]`, or its language, wins per word).
 *
 * @param {object|null} heads The portal's `pageHeads`.
 * @param {{key?: string, special?: string}|null} entry The page's navigation entry.
 * @param {string} locale The page language.
 * @return {{eyebrow: string, lede: string}|null} The words, or null when the portal gives none.
 */
export function pageHeadFor(heads, entry, locale) {
	if (!heads || typeof heads !== 'object' || !entry) {
		return null
	}
	const head = heads[entry.special || ''] || heads[entry.key || '']
	if (!head || typeof head !== 'object') {
		return null
	}
	const all =
		head.translations && typeof head.translations === 'object'
			? head.translations
			: {}
	const lang = String(locale || '')
	const own = all[lang] || all[lang.split('-')[0]] || {}
	const pick = (key) => String(own[key] || head[key] || '').trim()
	const words = { eyebrow: pick('eyebrow'), lede: pick('lede') }
	return words.eyebrow || words.lede ? words : null
}
