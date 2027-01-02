#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// support-block.spec.mjs: client-support-contract REQ-CSP-005. A signed-in
// client sees the support hours and the outage line the site configures, and
// without configuration no support block is drawn.
//
// Usage:
//   node --test tests/support-block.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { supportBlockOf, supportInLanguage } from '../src/site/lib/supportBlock.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('the support hours and outage line come from the site', () => {
	const block = supportBlockOf({
		hours: ' ma-vr 08:30-17:00 ',
		outage: { text: 'Storing? Bel 085 303 6840', href: 'tel:+31853036840' },
	}, true)
	assert.deepEqual(block, {
		hours: 'ma-vr 08:30-17:00',
		outage: { text: 'Storing? Bel 085 303 6840', href: 'tel:+31853036840' },
	})
})

test('without configuration nothing is shown', () => {
	assert.equal(supportBlockOf(undefined, true), null)
	assert.equal(supportBlockOf({}, true), null)
	assert.equal(supportBlockOf({ hours: '  ', outage: { text: '' } }, true), null)
})

test('a signed-out visitor sees no support block', () => {
	assert.equal(supportBlockOf({ hours: 'ma-vr 08:30-17:00' }, false), null)
})

test('only the hours, or only the outage line, still draws the block', () => {
	assert.deepEqual(supportBlockOf({ hours: 'ma-vr' }, true), { hours: 'ma-vr', outage: null })
	assert.deepEqual(supportBlockOf({ outage: { text: 'Bel ons' } }, true), { hours: '', outage: { text: 'Bel ons', href: '' } })
})

test('the shell draws the block outside the footer and the code holds no hours', () => {
	const app = read('src/site/App.vue')
	assert.match(app, /<SupportBlock/)
	assert.doesNotMatch(read('src/site/components/SupportBlock.vue'), /\d{1,2}[:.]\d{2}/)
})

test('the block words are in every site language bundle', () => {
	for (const lang of ['en', 'nl', 'de', 'fr']) {
		const bundle = JSON.parse(read(`src/shared/i18n/${lang}.json`))
		assert.ok(bundle['Support hours'], `${lang}: Support hours`)
		assert.ok(bundle.Support, `${lang}: Support`)
	}
})

test('an outage destination nobody can follow is dropped', () => {
	assert.equal(supportBlockOf({ outage: { text: 'Bel', href: 'javascript:x' } }, true).outage.href, '')
})

test('the hours and the outage line go through the translator, so a portal words them per language', () => {
	const view = read('src/site/components/SupportBlock.vue')
	assert.match(view, /\{\{ t\(block\.hours\) \}\}/)
	assert.equal((view.match(/t\(block\.outage\.text\)/g) || []).length, 2)
})

test('the site words the hours and the outage line per language', () => {
	const support = {
		hours: 'Werkdagen 8.00 tot 18.00 uur',
		outage: { text: 'Storingen: 24 uur per dag', href: 'mailto:a@b.nl' },
		translations: { en: { hours: 'Working days 8:00 to 18:00', outage: { text: 'Outages: 24 hours a day' } } },
	}
	assert.deepEqual(supportBlockOf(supportInLanguage(support, 'en'), true), {
		hours: 'Working days 8:00 to 18:00',
		outage: { text: 'Outages: 24 hours a day', href: 'mailto:a@b.nl' },
	})
	assert.deepEqual(supportBlockOf(supportInLanguage(support, 'nl'), true), {
		hours: 'Werkdagen 8.00 tot 18.00 uur',
		outage: { text: 'Storingen: 24 uur per dag', href: 'mailto:a@b.nl' },
	})
	assert.equal(supportBlockOf(supportInLanguage(support), true).hours, 'Werkdagen 8.00 tot 18.00 uur')
})

test('mijn-conduction gives the support strip and the environment card an English form', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const english = supportBlockOf(supportInLanguage(site.portal.support, 'en'), true)
	assert.equal(english.hours, 'Support on weekdays from 8.30 to 17.30')
	assert.equal(english.outage.text, 'Outages, day and night: 085 303 6840')
	assert.equal(english.outage.href, 'tel:+31853036840')
	const dutch = supportBlockOf(supportInLanguage(site.portal.support, 'nl'), true)
	assert.equal(dutch.hours, 'Support op werkdagen van 8.30 tot 17.30 uur')
	assert.equal(dutch.outage.text, 'Storingen dag en nacht: 085 303 6840')
	const card = JSON.stringify(site).match(/"widgetKey": ?"nlOwnApps",\s*"props": ?\{\s*"label": ?"Je omgeving",\s*"labels": ?\{\s*"en": ?"([^"]+)"/)
	assert.equal(card && card[1], 'Your environment')
})

test('mijn-commonground keeps its support line in the footer, with English words and the outage address', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	// The support line sits only in the footer, as the PtStart board draws it (ef4ae273).
	assert.equal(site.portal.support, undefined)
	const lines = site.portal.footer.translations.en.contact.lines
	assert.deepEqual(lines.map((line) => line.text), ['support@commonground.nu', 'Working days 8.00 to 18.00', 'Outages: 24 hours a day'])
	assert.equal(lines[0].href, 'mailto:support@commonground.nu')
})
