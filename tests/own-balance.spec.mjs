// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// One balance of the visitor's own record as a card (board conduction/PtHome
// "Strippenkaart": "14,5 / 40 uur", "25,5 uur gebruikt", "geldig tot 1 sep 2027").
//
// @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const {
	balanceCard,
	balanceFigures,
	balanceRow,
	dayAfter,
	dayMonthText,
	figureText,
	inLanguage,
	pageLanguage,
	untilText,
} = await import('../src/site/widgets/nlOwnBalance/balance.js')
const { default: strings } = await import('../src/site/components/mijn/strings.js')

/**
 * A translator over the mijn strings, as mijnTranslator does without a site catalogue.
 *
 * @param {string} lang The language.
 * @return {(key: string, vars?: object) => string} The translator.
 */
function trIn(lang) {
	return (key, vars) => {
		let text = strings[lang][key] ?? key
		for (const [name, value] of Object.entries(vars || {})) {
			text = text.split(`{${name}}`).join(String(value))
		}
		return text
	}
}

/**
 * The card for rows under a placement, in a language.
 *
 * @param {Array<object>|null} rows The rows.
 * @param {object} config The placement.
 * @param {Function} tr The translator.
 * @param {string} locale The page language.
 * @return {object|null} The card.
 */
function cardOf(rows, config, tr, locale) {
	return balanceCard(rows, { ...config, tr, locale })
}

/**
 * A text in a language from its plain value and per-language map.
 *
 * @param {string} plain The fallback.
 * @param {object|null} all The texts per language.
 * @param {string} language The language.
 * @return {string} The text.
 */
function langOf(plain, all, language) {
	return inLanguage({ plain, all }, language)
}

const config = {
	valueField: 'remainingHours',
	totalField: 'purchasedHours',
	untilField: 'periodEnd',
}
const pool = {
	poolId: 'SK-2026-B',
	purchasedHours: 40,
	remainingHours: 14.5,
	periodEnd: '2027-09-01',
}

test('the card reads as the board in Dutch', () => {
	const card = cardOf([pool], { ...config, unit: 'uur' }, trIn('nl'), 'nl')
	assert.equal(card.figure, '14,5 / 40 uur')
	assert.equal(card.used, '25,5 uur gebruikt')
	assert.equal(card.until, 'geldig tot 1 sep 2027')
	assert.equal(card.share, 14.5 / 40)
})

test('the card reads English with the English unit', () => {
	const card = cardOf([pool], { ...config, unit: 'hours' }, trIn('en'), 'en')
	assert.equal(card.figure, '14.5 / 40 hours')
	assert.equal(card.used, '25.5 hours used')
	// en-GB writes September as "Sep" or "Sept" depending on the ICU version.
	assert.match(card.until, /^valid until 1 Sept? 2027$/)
	assert.equal(untilText('', 'en'), '')
})

test('no balance draws no card', () => {
	assert.equal(cardOf([], config, trIn('nl'), 'nl'), null)
	assert.equal(cardOf(null, config, trIn('nl'), 'nl'), null)
	assert.equal(
		cardOf([{ purchasedHours: 0, remainingHours: 0 }], config, trIn('nl'), 'nl'),
		null,
	)
	assert.equal(cardOf([{ purchasedHours: 'x' }], config, trIn('nl'), 'nl'), null)
})

test('the first row with a positive total is the one shown', () => {
	const empty = { purchasedHours: null }
	assert.equal(balanceRow([empty, pool], 'purchasedHours'), pool)
})

test('a missing value counts as untouched, and the share stays between 0 and 1', () => {
	const fresh = cardOf([{ purchasedHours: 40 }], config, trIn('nl'), 'nl')
	assert.equal(fresh.figure, '40 / 40')
	assert.equal(fresh.used, '0 gebruikt')
	assert.equal(fresh.share, 1)
	assert.equal(fresh.until, '')
	const over = cardOf(
		[{ purchasedHours: 10, remainingHours: -3 }],
		config,
		trIn('nl'),
		'nl',
	)
	assert.equal(over.share, 0)
	assert.equal(over.figure, '0 / 10')
	const above = cardOf(
		[{ purchasedHours: 10, remainingHours: 12 }],
		config,
		trIn('nl'),
		'nl',
	)
	assert.equal(above.share, 1)
})

test('a dotted path reads a nested field', () => {
	const card = cardOf(
		[
			{
				purchasedHours: 8,
				remainingHours: 2,
				bundles: [{ validUntil: '2027-01-31' }],
			},
		],
		{ ...config, untilField: 'bundles.0.validUntil' },
		trIn('nl'),
		'nl',
	)
	assert.equal(card.until, 'geldig tot 31 jan 2027')
})

test('figures carry at most one decimal', () => {
	assert.equal(figureText(2.25, 'nl'), '2,3')
	assert.equal(figureText(3, 'en'), '3')
})

test('text in the page language falls back to the plain value', () => {
	assert.equal(langOf('uur', { en: 'hours' }, 'en'), 'hours')
	assert.equal(langOf('uur', { en: 'hours' }, 'en-GB'), 'hours')
	assert.equal(langOf('uur', { en: ' ' }, 'en'), 'uur')
	assert.equal(langOf('uur', null, 'de'), 'uur')
})

test('mijn-conduction places the strip card between Volgende stap and Berichten', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		),
	)
	const aside = site.portal.overview.filter((block) => block.place === 'aside')
	const keys = aside.map((block) => block.widget?.widgetKey || block.type)
	const at = keys.indexOf('nlOwnBalance')
	assert.equal(keys[at - 1], 'nlOwnMaintenance')
	assert.equal(keys[at + 1], 'nlOwnBalance')
	assert.equal(keys[at + 2], 'inbox')
	const props = aside[at].widget.props
	assert.equal(props.app, 'shillinq')
	assert.equal(props.collection, 'myStripCards')
	assert.equal(props.units.en, 'hours')
	assert.equal(props.untilField, 'bundles.0.validUntil')
})

test('mijn-conduction places the support hours of this month under the strip card', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		),
	)
	const aside = site.portal.overview.filter((block) => block.place === 'aside')
	const card = aside.find(
		(block) => block.widget?.props?.collection === 'mySupportHours',
	)
	assert.ok(card, 'the overview has a support-hours card')
	const props = card.widget.props
	assert.equal(card.widget.widgetKey, 'nlOwnBalance')
	assert.equal(props.app, 'shillinq')
	assert.equal(props.valueField, 'hoursLeft')
	assert.equal(props.totalField, 'includedHours')
	assert.equal(props.lapseField, 'periodEnd')
	assert.equal(props.display, 'used')
	assert.equal(props.link.href, '/bericht')
	assert.match(props.link.label, /Support plus/)
	assert.match(props.link.labels.en, /Support plus/)
})

test('the figures hold what is left between nothing and the total', () => {
	const fields = { valueField: 'left', totalField: 'total' }
	assert.deepEqual(balanceFigures({ left: 3, total: 8 }, fields), {
		left: 3,
		total: 8,
	})
	assert.deepEqual(balanceFigures({ total: 8 }, fields), { left: 8, total: 8 })
	assert.deepEqual(balanceFigures({ left: -1, total: 8 }, fields), {
		left: 0,
		total: 8,
	})
	assert.deepEqual(balanceFigures({ left: 9, total: 8 }, fields), {
		left: 8,
		total: 8,
	})
})

test("the widget reads in the shell's language, else the page's", () => {
	assert.equal(pageLanguage({ locale: 'en' }, 'nl'), 'en')
	assert.equal(pageLanguage(null, 'de'), 'de')
})

// client-support-contract REQ-CSP-009, board conduction/PtHomeMkb:
// "Supporturen in december 3 van 8 gebruikt", unused hours lapse on 1 January.
const bundle = {
	poolId: 'SU-2026-12',
	purchasedHours: 8,
	remainingHours: 5,
	periodStart: '2026-12-01',
	periodEnd: '2026-12-31',
}
const bundleConfig = {
	valueField: 'remainingHours',
	totalField: 'purchasedHours',
	lapseField: 'periodEnd',
	display: 'used',
}

test('a support bundle reads what was used of it and when the rest lapses, in Dutch', () => {
	const card = cardOf([bundle], { ...bundleConfig, unit: 'uur' }, trIn('nl'), 'nl')
	assert.equal(card.figure, '3 van 8 uur gebruikt')
	assert.equal(card.used, '', 'the used figure is not repeated under the bar')
	assert.equal(card.until, 'Wat je niet gebruikt, vervalt op 1 jan 2027')
	assert.equal(card.share, 5 / 8)
})

test('a support bundle reads in English', () => {
	const card = cardOf(
		[bundle],
		{ ...bundleConfig, unit: 'hours' },
		trIn('en'),
		'en',
	)
	assert.equal(card.figure, '3 of 8 hours used')
	assert.equal(card.until, 'What you do not use lapses on 1 Jan 2027')
})

test('the lapse date replaces the until date, and a bundle without a last day names none', () => {
	const both = cardOf(
		[{ ...bundle, validUntil: '2027-06-30' }],
		{ ...bundleConfig, untilField: 'validUntil' },
		trIn('nl'),
		'nl',
	)
	assert.equal(both.until, 'Wat je niet gebruikt, vervalt op 1 jan 2027')
	const open = cardOf(
		[{ purchasedHours: 8, remainingHours: 8 }],
		bundleConfig,
		trIn('nl'),
		'nl',
	)
	assert.equal(open.figure, '0 van 8 gebruikt')
	assert.equal(open.until, '')
})

test('the day after a last day crosses month and year ends', () => {
	assert.equal(
		dayAfter('2026-12-31').toDateString(),
		new Date(2027, 0, 1).toDateString(),
	)
	assert.equal(
		dayAfter('2027-02-28').toDateString(),
		new Date(2027, 2, 1).toDateString(),
	)
	assert.equal(dayAfter(''), null)
	assert.equal(dayAfter('not a date'), null)
})

test('every new card text is in the mijn strings of all four languages', () => {
	for (const lang of ['nl', 'en', 'fr', 'de']) {
		for (const key of [
			'{used} of {total} used',
			'What you do not use lapses on {date}',
			'Last booked: {hours} on {date}, {note}.',
			'Last booked: {hours} on {date}.',
		]) {
			assert.ok(key in strings[lang], `${lang} lacks "${key}"`)
		}
	}
})

const booked = {
	...pool,
	lastHours: 1.5,
	lastDate: '2026-12-12',
	lastNote: 'koppeling zaaksysteem getest na de upgrade',
}
const lastBooking = {
	hoursField: 'lastHours',
	dateField: 'lastDate',
	noteField: 'lastNote',
}

test('the card names itself by the field the placement names, in both languages', () => {
	for (const [lang, unit] of [
		['nl', 'uur'],
		['en', 'hours'],
	]) {
		const card = cardOf(
			[pool],
			{ ...config, unit, referenceField: 'poolId' },
			trIn(lang),
			lang,
		)
		assert.equal(card.reference, 'SK-2026-B')
	}
})

test('a placement without a reference field, or a row without the value, names no card', () => {
	assert.equal(
		cardOf([pool], { ...config, unit: 'uur' }, trIn('nl'), 'nl').reference,
		'',
	)
	const bare = { ...pool, poolId: null }
	assert.equal(
		cardOf(
			[bare],
			{ ...config, unit: 'uur', referenceField: 'poolId' },
			trIn('nl'),
			'nl',
		).reference,
		'',
	)
})

test('the last booking reads as the board in Dutch', () => {
	const card = cardOf(
		[booked],
		{ ...config, unit: 'uur', lastBooking },
		trIn('nl'),
		'nl',
	)
	assert.equal(
		card.lastBooking,
		'Laatst geboekt: 1,5 uur op 12 december, koppeling zaaksysteem getest na de upgrade.',
	)
})

test('the last booking reads English, and drops a missing note', () => {
	const noNote = { ...booked, lastNote: '  ' }
	const card = cardOf(
		[noNote],
		{ ...config, unit: 'hours', lastBooking },
		trIn('en'),
		'en',
	)
	assert.equal(card.lastBooking, 'Last booked: 1.5 hours on 12 December.')
})

test('a card without bookings says nothing about a last booking', () => {
	const fresh = { ...pool, lastHours: null, lastDate: null, lastNote: null }
	const card = cardOf(
		[fresh],
		{ ...config, unit: 'uur', lastBooking },
		trIn('nl'),
		'nl',
	)
	assert.equal(card.lastBooking, '')
	assert.equal(
		cardOf([booked], { ...config, unit: 'uur' }, trIn('nl'), 'nl').lastBooking,
		'',
	)
	assert.equal(dayMonthText('', 'nl'), '')
})

test('mijn-conduction names the card reference on the Strippenkaart placement', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const found = []
	;(function walk(node) {
		if (node && typeof node === 'object') {
			if (
				node.widgetKey === 'nlOwnBalance'
				&& node.props?.collection === 'myStripCards'
			) {
				found.push(node.props)
			}
			Object.values(node).forEach(walk)
		}
	})(site)
	assert.equal(found.length, 1)
	assert.equal(found[0].referenceField, 'poolId')
})
