// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtAccount, "Taal en weergave": each language card says how
// dates read in that language ("Datums als 22 december 2026", "Dates as 22
// December 2026"), on Mijn Conduction's Dutch and English account page alike.
// Portaliq#5229.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const SITE = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		'utf8',
	),
)

/**
 * The language cards' lines on the account page in one locale.
 *
 * @param {string} locale The page's locale.
 * @return {object} The lines per language.
 */
function languageLines(locale) {
	const page = SITE.pages.find(
		(p) => p.route === '/account' && p.locale === locale,
	)
	assert.ok(page, `mijn-conduction has an ${locale} account page`)
	const nav = page.body.widgets.find((w) => w.widgetKey === 'nlLanguageNav')
	assert.ok(nav, `the ${locale} account page has the language cards`)
	assert.equal(nav.props.cards, true)
	return nav.props.descriptions
}

test('the Dutch account page reads the dates as the board draws them', () => {
	assert.deepEqual(languageLines('nl'), {
		nl: 'Datums als 22 december 2026',
		en: 'Dates as 22 December 2026',
	})
})

test('the English account page reads the dates in English', () => {
	assert.deepEqual(languageLines('en'), {
		nl: 'Dates as 22 december 2026',
		en: 'Dates as 22 December 2026',
	})
})
