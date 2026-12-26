// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The prepaid-hours block (board conduction/PtStripCards): one card per strip
// card with the hours left of the hours bought, the share used, the term and
// a state in words.
//
// @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-strip-cards-folder-shows-each-strip-card-with-the-hours-left-req-cdo-010

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import strings from '../src/site/components/mijn/strings.js'
import { mijnTranslator } from '../src/site/components/mijn/translator.js'
import {
	hoursText,
	poolState,
	prepaidCards,
} from '../src/site/widgets/nlOwnPrepaidHours/prepaidHours.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const NOW = new Date(2026, 11, 23, 12)
const nl = mijnTranslator(null, 'nl')
const en = mijnTranslator(null, 'en')

const running = {
	id: 'p1',
	poolId: 'SK-2026-014',
	description: 'Strippenkaart 40 uur',
	purchasedHours: 40,
	remainingHours: 14.5,
	periodStart: '2026-09-01',
	periodEnd: '2027-09-01',
}

test('a strip card reads its hours left of the hours bought and the term, in Dutch', () => {
	const [card] = prepaidCards([running], { tr: nl, locale: 'nl', now: NOW })
	assert.equal(card.title, 'Strippenkaart 40 uur')
	assert.equal(card.number, 'SK-2026-014')
	assert.equal(card.figure, '14,5 uur over van 40')
	assert.deepEqual(card.badge, { text: 'Loopt', tone: 'success' })
	assert.equal(card.usedShare, 25.5 / 40)
	assert.equal(card.usedText, '25,5 uur gebruikt')
	assert.equal(
		card.term,
		'Gekocht op 1 september 2026. Geldig tot 1 september 2027.',
	)
})

test('the same card reads in English', () => {
	const [card] = prepaidCards([running], { tr: en, locale: 'en', now: NOW })
	assert.equal(card.figure, '14.5 hours left of 40')
	assert.equal(card.badge.text, 'Valid')
	assert.equal(
		card.term,
		'Bought on 1 September 2026. Valid until 1 September 2027.',
	)
})

test('a card with no hour left is used up, one past its term has ended', () => {
	assert.equal(poolState({ left: 0, end: '2027-01-01', now: NOW }), 'usedUp')
	assert.equal(poolState({ left: 3, end: '2026-12-22', now: NOW }), 'ended')
	assert.equal(
		poolState({ left: 3, end: '2026-12-23', now: NOW }),
		'running',
		'the last day still counts',
	)
	assert.equal(poolState({ left: 3, end: '', now: NOW }), 'running')
})

test('running cards come first, then the soonest end; a card without hours bought is left out', () => {
	const cards = prepaidCards(
		[
			{ ...running, id: 'late', periodEnd: '2028-01-01' },
			{ ...running, id: 'used', remainingHours: 0 },
			{ ...running, id: 'soon', periodEnd: '2027-02-01' },
			{ ...running, id: 'none', purchasedHours: null },
			null,
		],
		{ tr: nl, locale: 'nl', now: NOW },
	)
	assert.deepEqual(
		cards.map((card) => card.key),
		['soon', 'late', 'used'],
	)
	assert.equal(cards[2].badge.text, 'Op')
	assert.equal(cards[2].usedShare, 1)
})

test('a placement may name other fields, and hours left never exceed hours bought', () => {
	const [card] = prepaidCards([{ code: 'X1', bought: 10, left: 12 }], {
		tr: en,
		locale: 'en',
		now: NOW,
		fields: { numberField: 'code', boughtField: 'bought', leftField: 'left' },
	})
	assert.equal(card.figure, '10 hours left of 10')
	assert.equal(card.title, 'X1')
	assert.equal(card.term, '')
	assert.equal(prepaidCards(null, { tr: en }).length, 0)
	assert.equal(hoursText(2.25, 'nl'), '2,25')
})

test('hours left are the live balance; without it the opening balance is read', () => {
	const [live] = prepaidCards([{ ...running, openingBalanceHours: 30 }], {
		tr: en,
		locale: 'en',
		now: NOW,
	})
	assert.equal(live.figure, '14.5 hours left of 40')
	const { remainingHours, ...older } = running
	assert.equal(remainingHours, 14.5)
	const [fallback] = prepaidCards([{ ...older, openingBalanceHours: 30 }], {
		tr: en,
		locale: 'en',
		now: NOW,
	})
	assert.equal(fallback.figure, '30 hours left of 40')
})

test('a limit keeps the first cards after the order, so a limit of 1 shows the running card', () => {
	const ended = { ...running, id: 'p0', periodEnd: '2026-01-01' }
	const cards = prepaidCards([ended, running], {
		tr: nl,
		locale: 'nl',
		now: NOW,
		limit: 1,
	})
	assert.equal(cards.length, 1)
	assert.equal(cards[0].key, 'p1')
	assert.equal(
		prepaidCards([ended, running], { tr: nl, locale: 'nl', now: NOW }).length,
		2,
	)
})

test('every word the block says is in all four languages', () => {
	const source = readFileSync(
		join(ROOT, 'src', 'site', 'widgets', 'nlOwnPrepaidHours', 'prepaidHours.js'),
		'utf8',
	)
	const keys = [
		'Valid',
		'Used up',
		'Ended',
		'Strip card',
		'Bought on {date}.',
		'Valid until {date}.',
		'{left} hours left of {bought}',
		'{used} hours used',
	]
	for (const key of keys) {
		assert.ok(source.includes(`'${key}'`), `prepaidHours.js says ${key}`)
		for (const language of ['nl', 'en', 'fr', 'de']) {
			assert.ok(key in strings[language], `strings.js ${language} has ${key}`)
		}
	}
})

test('the mijn-conduction overview shows the strip card under Volgende stap (PtHome)', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const aside = site.portal.overview.filter(
		(block) => block.place === 'aside' && block.type === 'widget',
	)
	const keys = aside.map((block) => block.widget.widgetKey)
	const at = keys.indexOf('nlOwnPrepaidHours')
	assert.ok(at > keys.indexOf('nlOwnMaintenance'))
	const props = aside[at].widget.props
	assert.equal(props.app, 'shillinq')
	assert.equal(props.collection, 'myStripCards')
	assert.equal(props.limit, 1)
})
