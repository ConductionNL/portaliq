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
import { supportBlockOf, supportIn } from '../src/site/lib/supportBlock.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('the support hours and outage line come from the site', () => {
	const block = supportBlockOf(
		{
			hours: ' ma-vr 08:30-17:00 ',
			outage: { text: 'Storing? Bel 085 303 6840', href: 'tel:+31853036840' },
		},
		true,
	)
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
	assert.deepEqual(supportBlockOf({ hours: 'ma-vr' }, true), {
		hours: 'ma-vr',
		outage: null,
	})
	assert.deepEqual(supportBlockOf({ outage: { text: 'Bel ons' } }, true), {
		hours: '',
		outage: { text: 'Bel ons', href: '' },
	})
})

test('the shell draws the block outside the footer and the code holds no hours', () => {
	const app = read('src/site/App.vue')
	assert.match(app, /<SupportBlock/)
	assert.doesNotMatch(
		read('src/site/components/SupportBlock.vue'),
		/\d{1,2}[:.]\d{2}/,
	)
})

test('the block words are in every site language bundle', () => {
	for (const lang of ['en', 'nl', 'de', 'fr']) {
		const bundle = JSON.parse(read(`src/shared/i18n/${lang}.json`))
		assert.ok(bundle['Support hours'], `${lang}: Support hours`)
		assert.ok(bundle.Support, `${lang}: Support`)
	}
})

test('an outage destination nobody can follow is dropped', () => {
	assert.equal(
		supportBlockOf({ outage: { text: 'Bel', href: 'javascript:x' } }, true)
			.outage.href,
		'',
	)
})

test('the support line speaks the page language when the site gives its words', () => {
	const support = {
		hours: 'Werkdagen 8.00 tot 18.00 uur',
		outage: {
			text: 'Storingen: 24 uur per dag',
			href: 'mailto:support@example.nl',
		},
		translations: {
			en: {
				hours: 'Working days 8.00 to 18.00',
				outage: {
					text: 'Outages: 24 hours a day',
					href: 'mailto:support@example.nl',
				},
			},
		},
	}
	assert.deepEqual(supportBlockOf(supportIn(support, 'en-GB'), true), {
		hours: 'Working days 8.00 to 18.00',
		outage: {
			text: 'Outages: 24 hours a day',
			href: 'mailto:support@example.nl',
		},
	})
	assert.equal(
		supportBlockOf(supportIn(support, 'nl'), true).hours,
		'Werkdagen 8.00 tot 18.00 uur',
	)
	assert.equal(
		supportBlockOf(
			supportIn(
				{ ...support, translations: { en: { hours: 'Weekdays' } } },
				'en',
			),
			true,
		).outage.text,
		'Storingen: 24 uur per dag',
	)
})

test('mijn-commonground gives its support line English words', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	assert.equal(
		supportBlockOf(supportIn(site.portal.support, 'en'), true).hours,
		'Working days 8.00 to 18.00',
	)
})
