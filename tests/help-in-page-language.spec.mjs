// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The help details read in the page language: the portal's own words replace
// the texts it words, the rest stays (help-texts-and-form-help).
//
// @spec openspec/changes/archive/2026-11-25-help-texts-and-form-help/specs/site-help-texts/spec.md#requirement-a-form-offers-help-without-losing-the-answers-req-htf-001

import assert from 'node:assert/strict'
import { readFile } from 'node:fs/promises'
import { test } from 'node:test'
import { helpInLanguage, mergeHelp } from '../src/site/lib/help.js'

const HOURS = 'Support op werkdagen van 8.30 tot 17.30 uur. Storingen dag en nacht.'

test('the portal words replace the help details it words, the rest stays', () => {
	const merged = mergeHelp({ intro: 'Hulp nodig?', hours: HOURS, phone: '085 303 6840' }, null)
	const english = helpInLanguage(merged, { [HOURS]: 'Support on working days from 8.30 to 17.30. Outages day and night.' })
	assert.equal(english.hours, 'Support on working days from 8.30 to 17.30. Outages day and night.')
	assert.equal(english.intro, 'Hulp nodig?')
	assert.equal(english.phone, '085 303 6840')
})

test('no words for the language leaves the details as written', () => {
	const merged = mergeHelp({ hours: HOURS }, null)
	assert.deepEqual(helpInLanguage(merged, {}), merged)
	assert.deepEqual(helpInLanguage(merged, undefined), merged)
})

test('mijn-conduction words its help in English', async () => {
	const file = new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url)
	const site = JSON.parse(await readFile(file, 'utf8'))
	const found = JSON.stringify(site)
	assert.ok(found.includes(HOURS))
	const english = JSON.stringify(site).match(/"texts":\{"en":\{[^}]*\}/)?.[0] ?? ''
	assert.ok(english.includes(`"${HOURS}":"Support on working days`), 'the hours have an English text')
	assert.ok(english.includes('"Hulp nodig?":"Need help?"'), 'the intro has an English text')
})
